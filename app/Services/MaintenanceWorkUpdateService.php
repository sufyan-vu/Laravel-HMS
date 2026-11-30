<?php

namespace App\Services;

use App\Models\MaintenanceAssignment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MaintenanceWorkUpdateService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private MaintenanceNotificationService $maintenanceNotifications
    ) {
    }

    /**
     * Technician starts the assigned work.
     */
    public function startWork(
        MaintenanceAssignment $assignment,
        User $actor,
        ?string $remarks = null
    ): MaintenanceUpdate {
        return $this->record(
            $assignment,
            $actor,
            'work_started',
            'acknowledged',
            'in_progress',
            $remarks,
            null,
            []
        );
    }

    /**
     * Record inspection findings and optional inspection photos.
     */
    public function recordInspection(
        MaintenanceAssignment $assignment,
        User $actor,
        string $remarks,
        ?string $actionTaken = null,
        array $photos = []
    ): MaintenanceUpdate {
        return $this->record(
            $assignment,
            $actor,
            'inspection_recorded',
            'in_progress',
            null,
            $remarks,
            $actionTaken,
            $photos,
            'inspection'
        );
    }

    /**
     * Record progress and optional supporting photos.
     */
    public function recordProgress(
        MaintenanceAssignment $assignment,
        User $actor,
        string $remarks,
        ?string $actionTaken = null,
        array $photos = []
    ): MaintenanceUpdate {
        return $this->record(
            $assignment,
            $actor,
            'progress_updated',
            'in_progress',
            null,
            $remarks,
            $actionTaken,
            $photos,
            'inspection'
        );
    }

    /**
     * Technician submits completed work for verification.
     */
    public function submitForVerification(
        MaintenanceAssignment $assignment,
        User $actor,
        string $actionTaken,
        ?string $remarks = null,
        array $photos = []
    ): MaintenanceUpdate {
        return $this->record(
            $assignment,
            $actor,
            'completion_submitted',
            'in_progress',
            'awaiting_verification',
            $remarks,
            $actionTaken,
            $photos,
            'completion'
        );
    }

    /**
     * Common transaction and authorization logic for work updates.
     */
    private function record(
        MaintenanceAssignment $assignment,
        User $actor,
        string $eventType,
        string $requiredStatus,
        ?string $newStatus,
        ?string $remarks,
        ?string $actionTaken,
        array $photos = [],
        ?string $photoType = null
    ): MaintenanceUpdate {
        $storedPaths = [];
        $notificationRecipientIds = [];
        $requestReference = null;

        try {
            $update = DB::transaction(function () use (
                $assignment,
                $actor,
                $eventType,
                $requiredStatus,
                $newStatus,
                $remarks,
                $actionTaken,
                $photos,
                $photoType,
                &$storedPaths,
                &$notificationRecipientIds,
                &$requestReference
            ) {
                // Lock the request first, followed by its assignment.
                $lockedRequest = MaintenanceRequest::query()
                    ->whereKey($assignment->maintenance_request_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedAssignment = MaintenanceAssignment::query()
                    ->whereKey($assignment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Only the technician currently holding this assignment
                // may submit work updates.
                abort_unless(
                    (int) $lockedAssignment->assigned_to === (int) $actor->id,
                    403,
                    'Only the assigned technician can update this task.'
                );

                abort_if(
                    $lockedAssignment->released_at !== null,
                    422,
                    'This assignment is no longer active.'
                );

                // Ensure this is the active assignment for the request.
                $isActiveAssignment = MaintenanceAssignment::query()
                    ->whereKey($lockedAssignment->id)
                    ->where('maintenance_request_id', $lockedRequest->id)
                    ->whereNull('released_at')
                    ->exists();

                abort_unless(
                    $isActiveAssignment,
                    422,
                    'This is not the active assignment for this request.'
                );

                // A technician must acknowledge the task before starting.
                abort_if(
                    $lockedAssignment->acknowledged_at === null,
                    422,
                    'You must acknowledge the assignment before updating its work.'
                );

                abort_unless(
                    $lockedRequest->status === $requiredStatus,
                    422,
                    "This action is not allowed while the request is {$lockedRequest->status}."
                );

                $oldStatus = $lockedRequest->status;

                // Create the chronological work-update record.
                $update = $lockedRequest->updates()->create([
                    'maintenance_assignment_id' => $lockedAssignment->id,
                    'user_id' => $actor->id,
                    'event_type' => $eventType,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'remarks' => $remarks,
                    'action_taken' => $actionTaken,
                ]);

                // Store photographs privately and link them to this update.
                foreach ($photos as $photo) {
                    if (!$photo instanceof UploadedFile) {
                        throw new RuntimeException(
                            'An invalid photograph was supplied.'
                        );
                    }

                    $directory = "maintenance/requests/{$lockedRequest->id}";
                    $filename = Str::uuid() . '.' . $photo->extension();

                    $path = $photo->storeAs(
                        $directory,
                        $filename,
                        'local'
                    );

                    if (!$path) {
                        throw new RuntimeException(
                            'Unable to store a maintenance photograph.'
                        );
                    }

                    $storedPaths[] = $path;

                    $lockedRequest->photos()->create([
                        'maintenance_update_id' => $update->id,
                        'uploaded_by' => $actor->id,
                        'photo_type' => $photoType,
                        'file_path' => $path,
                        'original_filename' => $photo->getClientOriginalName(),
                        'mime_type' => $photo->getMimeType(),
                        'file_size' => $photo->getSize(),
                        'uploaded_at' => now(),
                    ]);
                }

                // Change request status only when the workflow requires it.
                if ($newStatus !== null) {
                    $lockedRequest->update([
                        'status' => $newStatus,
                    ]);
                }

                // Record the action in the central audit log.
                $this->auditLogger->log(
                    "maintenance.{$eventType}",
                    "Maintenance work update recorded: {$eventType}.",
                    $update,
                    [
                        'status' => $oldStatus,
                    ],
                    [
                        'status' => $newStatus ?? $oldStatus,
                        'assignment_id' => $lockedAssignment->id,
                        'event_type' => $eventType,
                        'photos_count' => count($photos),
                    ]
                );

                /*
                 * Prepare notification recipients.
                 *
                 * The reporter and the officer who assigned the task
                 * should be informed about work activity.
                 *
                 * Actual notifications are sent after this transaction
                 * commits successfully.
                 */
                $notificationRecipientIds = array_values(array_unique(
                    array_filter([
                        (int) $lockedRequest->reported_by,
                        (int) $lockedAssignment->assigned_by,
                    ])
                ));

                $requestReference = $lockedRequest->reference_number;

                return $update->load([
                    'user',
                    'maintenanceRequest',
                    'photos.uploader',
                ]);
            });
        } catch (Throwable $exception) {
            // Database rollback does not remove uploaded files.
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        /*
         * Send notifications only after the database transaction
         * has completed successfully.
         */
        if (!empty($notificationRecipientIds)) {
            $recipients = User::query()
                ->whereIn('id', $notificationRecipientIds)
                ->get();

            $this->maintenanceNotifications->notifyUsers(
                recipients: $recipients,
                event: $eventType,
                requestId: (int) $update->maintenance_request_id,
                requestReference: $requestReference,
                actor: $actor,
                extraData: [
                    'assignment_id' => (int) $assignment->id,
                    'update_id' => (int) $update->id,
                    'event_type' => $eventType,
                    'status' => $newStatus ?? $update->old_status,
                ]
            );
        }

        return $update;
    }
}
