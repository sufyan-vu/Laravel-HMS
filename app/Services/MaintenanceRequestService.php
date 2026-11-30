<?php

namespace App\Services;

use App\Models\Department;
use App\Models\IndividualAsset;
use App\Models\Location;
use App\Models\MaintenancePhoto;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class MaintenanceRequestService
{
    public function submit(Request $request, int $userId): MaintenanceRequest
    {
        $validated = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],

            'issue_type' => ['required', 'string', 'max:50'],

            'priority' => [
                'required',
                'in:low,normal,high,urgent',
            ],

            'location_id' => [
                'required',
                'integer',
                'exists:locations,id',
            ],

            'department_id' => [
                'required',
                'integer',
                'exists:departments,id',
            ],

            'individual_asset_id' => [
                'nullable',
                'integer',
                'exists:individual_assets,id',
            ],

            'photos' => ['nullable', 'array', 'max:5'],

            'photos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ])->validate();

        $location = Location::whereKey($validated['location_id'])
            ->where('is_active', true)
            ->first();

        $department = Department::whereKey($validated['department_id'])
            ->where('is_active', true)
            ->first();

        if (!$location || !$department) {
            throw ValidationException::withMessages([
                'location_id' => 'The selected location or department is inactive or unavailable.',
            ]);
        }

        /*
         * Ensure this department is assigned to the selected location
         * or the nearest ancestor with a department assignment.
         */
        $departmentHasLocation = false;
        $currentLocationId = $location->id;

        while ($currentLocationId) {
            $assignments = DB::table('department_location')
                ->where('location_id', $currentLocationId);

            if ((clone $assignments)->exists()) {
                $departmentHasLocation = $assignments
                    ->where('department_id', $department->id)
                    ->exists();

                break;
            }

            $currentLocationId = DB::table('locations')
                ->where('id', $currentLocationId)
                ->value('parent_id');
        }

        if (!$departmentHasLocation) {
            throw ValidationException::withMessages([
                'department_id' => 'This department is not assigned to the selected location or its parent locations.',
            ]);
        }

        /*
         * If a registered asset is selected, verify its actual assignment.
         */
        if (!empty($validated['individual_asset_id'])) {
            $asset = IndividualAsset::whereKey(
                $validated['individual_asset_id']
            )->first();

            if (
                !$asset ||
                (int) $asset->location_id !== (int) $location->id ||
                (int) $asset->department_id !== (int) $department->id
            ) {
                throw ValidationException::withMessages([
                    'individual_asset_id' => 'The selected asset does not belong to the selected location and department.',
                ]);
            }
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use (
                $validated,
                $request,
                $userId,
                &$storedPaths
            ) {
                /*
                 * Generate the database ID first using PostgreSQL's
                 * existing sequence.
                 *
                 * This allows us to generate the permanent reference
                 * before inserting the maintenance request.
                 */
                $id = (int) DB::selectOne(
                    "SELECT nextval('public.maintenance_requests_id_seq') AS id"
                )->id;

                $reference = 'MNT-' . now()->format('Y') . '-'
                    . str_pad($id, 6, '0', STR_PAD_LEFT);

                /*
                 * Create maintenance request with its permanent
                 * reference number from the beginning.
                 */
                $maintenanceRequest = MaintenanceRequest::create([
                    'id' => $id,
                    'reference_number' => $reference,
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'issue_type' => $validated['issue_type'],
                    'priority' => $validated['priority'],
                    'status' => MaintenanceRequest::STATUS_SUBMITTED,
                    'individual_asset_id' => $validated['individual_asset_id'] ?? null,
                    'location_id' => $validated['location_id'],
                    'department_id' => $validated['department_id'],
                    'reported_by' => $userId,
                    'submitted_at' => now(),
                ]);

                // Record the initial complaint activity.
                $update = MaintenanceUpdate::create([
                    'maintenance_request_id' => $maintenanceRequest->id,
                    'user_id' => $userId,
                    'event_type' => 'complaint_submitted',
                    'new_status' => MaintenanceRequest::STATUS_SUBMITTED,
                    'remarks' => 'Maintenance complaint submitted.',
                ]);

                // Store original photographs privately.
                foreach ($request->file('photos', []) as $photo) {
                    $path = $photo->store(
                        'maintenance/requests/' . $maintenanceRequest->id,
                        'local'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Unable to store a maintenance photograph.'
                        );
                    }

                    $storedPaths[] = $path;

                    MaintenancePhoto::create([
                        'maintenance_request_id' => $maintenanceRequest->id,
                        'maintenance_update_id' => $update->id,
                        'uploaded_by' => $userId,
                        'photo_type' => MaintenancePhoto::TYPE_BEFORE,
                        'file_path' => $path,
                        'original_filename' => $photo->getClientOriginalName(),
                        'mime_type' => $photo->getMimeType(),
                        'file_size' => $photo->getSize(),
                        'uploaded_at' => now(),
                    ]);
                }

                // Record the audit log.
                app(AuditLogger::class)->log(
                    'maintenance.request_submitted',
                    'A new maintenance complaint was submitted. Reference: ' . $reference,
                    $maintenanceRequest,
                    null,
                    [
                        'reference_number' => $reference,
                        'title' => $maintenanceRequest->title,
                        'priority' => $maintenanceRequest->priority,
                        'location_id' => $maintenanceRequest->location_id,
                        'department_id' => $maintenanceRequest->department_id,
                        'individual_asset_id' => $maintenanceRequest->individual_asset_id,
                        'photos_count' => count($storedPaths),
                    ]
                );

                return $maintenanceRequest->load([
                    'location',
                    'department',
                    'asset.inventoryItem',
                    'reporter',
                    'photos',
                    'updates',
                ]);
            });
        } catch (Throwable $exception) {
            // A database rollback does not remove uploaded files.
            if (!empty($storedPaths)) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }
}
