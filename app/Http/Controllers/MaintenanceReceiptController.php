<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceRequest;
use App\Models\MaintenancePhoto;
use App\Models\MaintenanceAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MaintenanceReceiptController extends Controller
{
    /**
     * Display a printable maintenance complaint receipt.
     */
    public function show(
        Request $request,
        MaintenanceRequest $maintenanceRequest
    ): View {
        $this->authorizeRequest($request->user(), $maintenanceRequest);

        $maintenanceRequest->load([
            'location',
            'department',
            'reporter',
            'asset.inventoryItem',

            'activeAssignment.department',
            'activeAssignment.assignedTo',
            'activeAssignment.assignedBy',

            'photos' => function ($query) {
                $query->where(
                    'photo_type',
                    MaintenancePhoto::TYPE_BEFORE
                )->with('uploader');
            },
        ]);

        // Build the complete location hierarchy.
        $locationPath = [];

        $location = $maintenanceRequest->location;

        while ($location) {
            array_unshift($locationPath, $location);
            $location = $location->parent;
        }

        return view('maintenance.receipt', [
            'maintenanceRequest' => $maintenanceRequest,
            'locationPath' => $locationPath,
        ]);
    }


    /**
     * Display a private maintenance photograph.
     */
    public function photo(
        Request $request,
        MaintenanceRequest $maintenanceRequest,
        MaintenancePhoto $photo
    ) {
        $this->authorizeRequest($request->user(), $maintenanceRequest);

        abort_unless(
            (int) $photo->maintenance_request_id ===
            (int) $maintenanceRequest->id,
            404
        );

        abort_unless(
            $photo->file_path &&
            Storage::disk('local')->exists($photo->file_path),
            404,
            'Photograph not found.'
        );

        return Storage::disk('local')->response(
            $photo->file_path,
            $photo->original_filename ?? 'maintenance-photo',
            [
                'Content-Type' => $photo->mime_type ?? 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }


    /**
     * Apply the same visibility rules used by the maintenance API.
     */
    private function authorizeRequest(
        User $user,
        MaintenanceRequest $maintenanceRequest
    ): void {
        abort_unless(
            $this->visibleRequests($user)
                ->whereKey($maintenanceRequest->getKey())
                ->exists(),
            404,
            'Maintenance request not found.'
        );
    }


    /**
     * Requests visible to this authenticated user.
     */
    private function visibleRequests(User $user): Builder
    {
        $roleAssignments = $user->activeUserRoles()
            ->with('role:id,name')
            ->get();

        $globalAccessRoles = [
            'super_admin',
            'hospital_admin',
            'management',
        ];

        $hasGlobalAccess = $roleAssignments->contains(
            function ($assignment) use ($globalAccessRoles) {
                return $assignment->department_id === null
                    && in_array(
                        $assignment->role?->name,
                        $globalAccessRoles,
                        true
                    );
            }
        );

        $departmentRoles = [
            'department_head',
            'maintenance_supervisor',
        ];

        $departmentIds = $roleAssignments
            ->filter(function ($assignment) use ($departmentRoles) {
                return $assignment->department_id !== null
                    && in_array(
                        $assignment->role?->name,
                        $departmentRoles,
                        true
                    );
            })
            ->pluck('department_id')
            ->unique()
            ->values()
            ->all();

        $query = MaintenanceRequest::query();

        if ($hasGlobalAccess) {
            return $query;
        }

        return $query->where(function ($q) use ($user, $departmentIds) {

            // Complaints submitted by this user.
            $q->where('reported_by', $user->id);

            // Complaints belonging to the user's department.
            if (!empty($departmentIds)) {
                $q->orWhereIn('department_id', $departmentIds);
            }

            // Complaints currently assigned to this user.
            $q->orWhereHas('assignments', function ($assignmentQuery) use ($user) {
                $assignmentQuery
                    ->where('assigned_to', $user->id)
                    ->whereNull('released_at');
            });
        });
    }
}
