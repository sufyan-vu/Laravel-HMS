<?php

namespace App\Services;

use App\Models\Department;
use App\Models\MaintenanceAssignment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceAssignmentService
{
    public function __construct(
        protected AuditLogger $auditLogger,
        protected MaintenanceNotificationService $maintenanceNotifications
    ) {
    }

    /**
     * Assign or reassign a maintenance request.
     */
    public function assign(
        MaintenanceRequest $maintenanceRequest,
        User $actor,
        array $data
    ): MaintenanceAssignment {

        $previousTechnicianId = null;
        $wasReassignment = false;

        $assignment = DB::transaction(function () use (
            $maintenanceRequest,
            $actor,
            $data,
            &$previousTechnicianId,
            &$wasReassignment
        ) {

            // Lock the complaint to prevent simultaneous assignments.
            $request = MaintenanceRequest::query()
                ->whereKey($maintenanceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowedStatuses = [
                MaintenanceRequest::STATUS_SUBMITTED,
                MaintenanceRequest::STATUS_ASSIGNED,
                MaintenanceRequest::STATUS_ACKNOWLEDGED,
                MaintenanceRequest::STATUS_IN_PROGRESS,
            ];

            if (!in_array($request->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => 'This complaint cannot be assigned in its current status.',
                ]);
            }

            // Verify the responsible department is active.
            $department = Department::query()
                ->whereKey($data['department_id'])
                ->where('is_active', true)
                ->first();

            if (!$department) {
                throw ValidationException::withMessages([
                    'department_id' => 'The selected maintenance department is inactive or unavailable.',
                ]);
            }

            // Verify the selected technician is active.
            $technician = User::query()
                ->whereKey($data['assigned_to'])
                ->where('is_active', true)
                ->first();

            if (!$technician) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'The selected technician is inactive or unavailable.',
                ]);
            }

            // Technician must have an active technician role
            // globally or within the selected department.
            $isTechnician = $technician->activeUserRoles()
                ->where(function ($query) use ($department) {
                    $query->whereNull('department_id')
                        ->orWhere('department_id', $department->id);
                })
                ->whereHas('role', function ($query) {
                    $query->where('name', 'technician')
                        ->where('is_active', true);
                })
                ->exists();

            if (!$isTechnician) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'The selected user is not an authorized technician for this department.',
                ]);
            }

            // Find the currently active assignment.
            $previousAssignment = $request->assignments()
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($previousAssignment) {

                $previousTechnicianId = (int) $previousAssignment->assigned_to;
                $wasReassignment = true;

                // Avoid unnecessarily assigning the same task again.
                if (
                    $previousAssignment->assigned_to == $technician->id &&
                    $previousAssignment->department_id == $department->id
                ) {
                    throw ValidationException::withMessages([
                        'assigned_to' => 'This complaint is already assigned to the selected technician.',
                    ]);
                }

                $releaseReason = trim($data['release_reason'] ?? '');

                if ($releaseReason === '') {
                    throw ValidationException::withMessages([
                        'release_reason' => 'A reason is required when reassigning a complaint.',
                    ]);
                }

                // Release, never delete, the previous assignment.
                $previousAssignment->update([
                    'released_at' => now(),
                    'release_reason' => $releaseReason,
                ]);

                MaintenanceUpdate::create([
                    'maintenance_request_id' => $request->id,
                    'maintenance_assignment_id' => $previousAssignment->id,
                    'user_id' => $actor->id,
                    'event_type' => 'assignment_released',
                    'old_status' => $request->status,
                    'new_status' => MaintenanceRequest::STATUS_ASSIGNED,
                    'remarks' => $releaseReason,
                ]);
            }

            // Create the new assignment.
            $assignment = $request->assignments()->create([
                'department_id' => $department->id,
                'assigned_to' => $technician->id,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'deadline_at' => $data['deadline_at'],
                'assignment_remarks' => $data['assignment_remarks'] ?? null,
            ]);

            $oldStatus = $request->status;

            // Every new assignment resets the workflow to assigned.
            $request->update([
                'status' => MaintenanceRequest::STATUS_ASSIGNED,
            ]);

            // Record the assignment in the activity history.
            MaintenanceUpdate::create([
                'maintenance_request_id' => $request->id,
                'maintenance_assignment_id' => $assignment->id,
                'user_id' => $actor->id,
                'event_type' => 'assignment_created',
                'old_status' => $oldStatus,
                'new_status' => MaintenanceRequest::STATUS_ASSIGNED,
                'remarks' => $data['assignment_remarks'] ?? 'Maintenance task assigned.',
            ]);

            // Record the action in the central audit log.
            $this->auditLogger->log(
                'maintenance.assignment_created',
                "Maintenance request {$request->reference_number} assigned to {$technician->name}.",
                $assignment,
                [
                    'previous_status' => $oldStatus,
                    'previous_assignment_id' => $previousAssignment?->id,
                ],
                [
                    'maintenance_request_id' => $request->id,
                    'department_id' => $department->id,
                    'assigned_to' => $technician->id,
                    'deadline_at' => $assignment->deadline_at?->toDateTimeString(),
                ]
            );

            return $assignment->load([
                'maintenanceRequest',
                'department',
                'assignedTo',
                'assignedBy',
            ]);
        });

        /*
         * Send notifications only after the assignment transaction
         * has successfully committed.
         */

        $this->maintenanceNotifications->notifyUsers(
            [$assignment->assignedTo],
            $wasReassignment ? 'reassigned' : 'assigned',
            (int) $assignment->maintenance_request_id,
            $assignment->maintenanceRequest?->reference_number,
            $actor,
            [
                'assignment_id' => $assignment->id,
                'department_id' => $assignment->department_id,
                'deadline_at' => $assignment->deadline_at?->toISOString(),
                'status' => MaintenanceRequest::STATUS_ASSIGNED,
            ]
        );

        // Notify the previous technician that their assignment was released.
        if (
            $previousTechnicianId !== null &&
            $previousTechnicianId !== (int) $assignment->assigned_to
        ) {
            $previousTechnician = User::find($previousTechnicianId);

            if ($previousTechnician) {
                $this->maintenanceNotifications->notifyUsers(
                    [$previousTechnician],
                    'assignment_released',
                    (int) $assignment->maintenance_request_id,
                    $assignment->maintenanceRequest?->reference_number,
                    $actor,
                    [
                        'assignment_id' => $assignment->id,
                        'status' => MaintenanceRequest::STATUS_ASSIGNED,
                    ]
                );
            }
        }

        return $assignment;
    }

    /**
     * Allow the assigned technician to acknowledge responsibility.
     */
    public function acknowledge(
        MaintenanceAssignment $assignment,
        User $actor
    ): MaintenanceAssignment {

        $acknowledgedAssignment = DB::transaction(function () use (
            $assignment,
            $actor
        ) {

            $lockedAssignment = MaintenanceAssignment::query()
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedAssignment->assigned_to !== (int) $actor->id) {
                abort(403, 'Only the assigned technician can acknowledge this task.');
            }

            if ($lockedAssignment->released_at !== null) {
                throw ValidationException::withMessages([
                    'assignment' => 'This assignment is no longer active.',
                ]);
            }

            if ($lockedAssignment->acknowledged_at !== null) {
                throw ValidationException::withMessages([
                    'assignment' => 'This assignment has already been acknowledged.',
                ]);
            }

            $request = MaintenanceRequest::query()
                ->whereKey($lockedAssignment->maintenance_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== MaintenanceRequest::STATUS_ASSIGNED) {
                throw ValidationException::withMessages([
                    'status' => 'This complaint is not awaiting acknowledgement.',
                ]);
            }

            $lockedAssignment->update([
                'acknowledged_at' => now(),
            ]);

            $oldStatus = $request->status;

            $request->update([
                'status' => MaintenanceRequest::STATUS_ACKNOWLEDGED,
            ]);

            MaintenanceUpdate::create([
                'maintenance_request_id' => $request->id,
                'maintenance_assignment_id' => $lockedAssignment->id,
                'user_id' => $actor->id,
                'event_type' => 'assignment_acknowledged',
                'old_status' => $oldStatus,
                'new_status' => MaintenanceRequest::STATUS_ACKNOWLEDGED,
                'remarks' => 'Technician acknowledged the assigned maintenance task.',
            ]);

            $this->auditLogger->log(
                'maintenance.assignment_acknowledged',
                "Maintenance request {$request->reference_number} acknowledged by {$actor->name}.",
                $lockedAssignment,
                ['status' => $oldStatus],
                [
                    'status' => MaintenanceRequest::STATUS_ACKNOWLEDGED,
                    'acknowledged_at' => $lockedAssignment->acknowledged_at->toDateTimeString(),
                ]
            );

            return $lockedAssignment->load([
                'maintenanceRequest',
                'department',
                'assignedTo',
                'assignedBy',
            ]);
        });

        // Notify the officer who assigned the task.
        $this->maintenanceNotifications->notifyUsers(
            [$acknowledgedAssignment->assignedBy],
            'acknowledged',
            (int) $acknowledgedAssignment->maintenance_request_id,
            $acknowledgedAssignment->maintenanceRequest?->reference_number,
            $actor,
            [
                'assignment_id' => $acknowledgedAssignment->id,
                'status' => MaintenanceRequest::STATUS_ACKNOWLEDGED,
            ]
        );

        return $acknowledgedAssignment;
    }
}
