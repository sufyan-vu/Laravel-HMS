<?php

namespace App\Services;

use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MaintenanceVerificationService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private MaintenanceNotificationService $maintenanceNotifications
    ) {
    }

    /**
     * Approve completed maintenance work.
     */
    public function verify(
        MaintenanceRequest $maintenanceRequest,
        User $actor,
        ?string $remarks = null
    ): MaintenanceUpdate {
        $result = DB::transaction(function () use (
            $maintenanceRequest,
            $actor,
            $remarks
        ) {
            $lockedRequest = MaintenanceRequest::query()
                ->whereKey($maintenanceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedRequest->status === MaintenanceRequest::STATUS_AWAITING_VERIFICATION,
                422,
                'Only requests awaiting verification can be approved.'
            );

            $activeAssignment = $lockedRequest->activeAssignment;

            abort_unless(
                $activeAssignment !== null,
                422,
                'This request has no active technician assignment.'
            );

            $oldStatus = $lockedRequest->status;

            $update = $lockedRequest->updates()->create([
                'maintenance_assignment_id' => $activeAssignment->id,
                'user_id' => $actor->id,
                'event_type' => 'verification_approved',
                'old_status' => $oldStatus,
                'new_status' => MaintenanceRequest::STATUS_VERIFIED,
                'remarks' => $remarks,
                'action_taken' => null,
            ]);

            $lockedRequest->update([
                'status' => MaintenanceRequest::STATUS_VERIFIED,
                'verified_at' => now(),
                'verified_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                'maintenance.verification_approved',
                'Maintenance work was approved after verification.',
                $update,
                ['status' => $oldStatus],
                [
                    'status' => MaintenanceRequest::STATUS_VERIFIED,
                    'verified_by' => $actor->id,
                ]
            );

            return [
                'update' => $update->load([
                    'user',
                    'maintenanceRequest',
                    'photos.uploader',
                ]),
                'recipient_ids' => $this->getRecipientIds(
                    $lockedRequest,
                    $activeAssignment
                ),
                'reference' => $lockedRequest->reference_number,
            ];
        });

        $this->sendNotification(
            $result,
            'verification_approved',
            $actor
        );

        return $result['update'];
    }

    /**
     * Reject completed work and return the request to the technician.
     */
    public function reject(
        MaintenanceRequest $maintenanceRequest,
        User $actor,
        string $reason
    ): MaintenanceUpdate {
        $result = DB::transaction(function () use (
            $maintenanceRequest,
            $actor,
            $reason
        ) {
            $lockedRequest = MaintenanceRequest::query()
                ->whereKey($maintenanceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedRequest->status === MaintenanceRequest::STATUS_AWAITING_VERIFICATION,
                422,
                'Only requests awaiting verification can be rejected.'
            );

            $activeAssignment = $lockedRequest->activeAssignment;

            abort_unless(
                $activeAssignment !== null,
                422,
                'This request has no active technician assignment.'
            );

            $oldStatus = $lockedRequest->status;

            $update = $lockedRequest->updates()->create([
                'maintenance_assignment_id' => $activeAssignment->id,
                'user_id' => $actor->id,
                'event_type' => 'verification_rejected',
                'old_status' => $oldStatus,
                'new_status' => MaintenanceRequest::STATUS_IN_PROGRESS,
                'remarks' => $reason,
                'action_taken' => null,
            ]);

            $lockedRequest->update([
                'status' => MaintenanceRequest::STATUS_IN_PROGRESS,
                'verified_at' => null,
                'verified_by' => null,
            ]);

            $this->auditLogger->log(
                'maintenance.verification_rejected',
                'Maintenance work was rejected during verification.',
                $update,
                ['status' => $oldStatus],
                [
                    'status' => MaintenanceRequest::STATUS_IN_PROGRESS,
                    'rejection_reason' => $reason,
                    'assignment_id' => $activeAssignment->id,
                ]
            );

            return [
                'update' => $update->load([
                    'user',
                    'maintenanceRequest',
                    'photos.uploader',
                ]),
                'recipient_ids' => $this->getRecipientIds(
                    $lockedRequest,
                    $activeAssignment
                ),
                'reference' => $lockedRequest->reference_number,
            ];
        });

        $this->sendNotification(
            $result,
            'verification_rejected',
            $actor,
            ['rejection_reason' => $reason]
        );

        return $result['update'];
    }

    /**
     * Close an approved maintenance request.
     */
    public function close(
        MaintenanceRequest $maintenanceRequest,
        User $actor,
        string $remarks
    ): MaintenanceUpdate {
        $result = DB::transaction(function () use (
            $maintenanceRequest,
            $actor,
            $remarks
        ) {
            $lockedRequest = MaintenanceRequest::query()
                ->whereKey($maintenanceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedRequest->status === MaintenanceRequest::STATUS_VERIFIED,
                422,
                'Only verified maintenance requests can be closed.'
            );

            $activeAssignment = $lockedRequest->activeAssignment;

            abort_unless(
                $activeAssignment !== null,
                422,
                'This request has no active technician assignment.'
            );

            $oldStatus = $lockedRequest->status;

            $update = $lockedRequest->updates()->create([
                'maintenance_assignment_id' => $activeAssignment->id,
                'user_id' => $actor->id,
                'event_type' => 'request_closed',
                'old_status' => $oldStatus,
                'new_status' => MaintenanceRequest::STATUS_CLOSED,
                'remarks' => $remarks,
                'action_taken' => null,
            ]);

            $lockedRequest->update([
                'status' => MaintenanceRequest::STATUS_CLOSED,
                'closed_at' => now(),
                'closed_by' => $actor->id,
                'closure_remarks' => $remarks,
            ]);

            $this->auditLogger->log(
                'maintenance.request_closed',
                'Verified maintenance request was formally closed.',
                $update,
                ['status' => $oldStatus],
                [
                    'status' => MaintenanceRequest::STATUS_CLOSED,
                    'closed_by' => $actor->id,
                    'closure_remarks' => $remarks,
                ]
            );

            return [
                'update' => $update->load([
                    'user',
                    'maintenanceRequest',
                    'photos.uploader',
                ]),
                'recipient_ids' => $this->getRecipientIds(
                    $lockedRequest,
                    $activeAssignment
                ),
                'reference' => $lockedRequest->reference_number,
            ];
        });

        $this->sendNotification(
            $result,
            'request_closed',
            $actor
        );

        return $result['update'];
    }

    /**
     * Resolve the reporter, assigned technician and assigning officer.
     */
    private function getRecipientIds(
        MaintenanceRequest $request,
        $assignment
    ): array {
        return array_values(array_unique(array_filter([
            (int) $request->reported_by,
            (int) $assignment->assigned_to,
            (int) $assignment->assigned_by,
        ])));
    }

    /**
     * Send notification after the database transaction commits.
     */
    private function sendNotification(
        array $result,
        string $event,
        User $actor,
        array $extraData = []
    ): void {
        $recipients = User::query()
            ->whereIn('id', $result['recipient_ids'])
            ->get();

        $update = $result['update'];

        $this->maintenanceNotifications->notifyUsers(
            recipients: $recipients,
            event: $event,
            requestId: (int) $update->maintenance_request_id,
            requestReference: $result['reference'],
            actor: $actor,
            extraData: array_merge([
                'assignment_id' => (int) $update->maintenance_assignment_id,
                'update_id' => (int) $update->id,
                'status' => $update->new_status,
            ], $extraData)
        );
    }
}
