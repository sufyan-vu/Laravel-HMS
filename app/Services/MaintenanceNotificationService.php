<?php

namespace App\Services;

use App\Models\User;
use InvalidArgumentException;

class MaintenanceNotificationService
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {
    }

    /**
     * Send a maintenance event notification to one or more users.
     *
     * The calling service is responsible for resolving recipients.
     * The user performing the action is automatically excluded.
     */
    public function notifyUsers(
        iterable $recipients,
        string $event,
        int $requestId,
        ?string $requestReference = null,
        ?User $actor = null,
        array $extraData = []
    ): int {
        $eventDetails = $this->eventDetails($event);

        $reference = $requestReference ?: "#{$requestId}";
        $actorName = $actor?->name ?? 'Hospital staff';

        $body = str_replace(
            [':reference', ':actor'],
            [$reference, $actorName],
            $eventDetails['body']
        );

        $notificationData = array_merge($extraData, [
            'title' => $eventDetails['title'],
            'body' => $body,
            'type' => 'maintenance',
            'event' => $event,
            'maintenance_request_id' => $requestId,
            'maintenance_reference' => $reference,
            'actor_id' => $actor?->id,
            'actor_name' => $actorName,
        ]);

        $sentTo = [];

        foreach ($recipients as $recipient) {
            if (!$recipient instanceof User) {
                continue;
            }

            // Do not notify the user who performed the action.
            if ($actor && (int) $recipient->id === (int) $actor->id) {
                continue;
            }

            // Prevent duplicate notifications to the same user.
            if (isset($sentTo[$recipient->id])) {
                continue;
            }

            $sentTo[$recipient->id] = true;

            $this->notifications->sendToUser(
                $recipient,
                $notificationData
            );
        }

        return count($sentTo);
    }

    /**
     * Central notification wording for maintenance events.
     */
    private function eventDetails(string $event): array
    {
        return match ($event) {
            'complaint_submitted' => [
                'title' => 'New Maintenance Complaint',
                'body' => 'A new complaint :reference has been submitted by :actor.',
            ],

            'assigned' => [
                'title' => 'Maintenance Task Assigned',
                'body' => 'Maintenance request :reference has been assigned to you by :actor.',
            ],

            'reassigned' => [
                'title' => 'Maintenance Task Reassigned',
                'body' => 'Maintenance request :reference has been reassigned by :actor.',
            ],

            'assignment_released' => [
                'title' => 'Maintenance Assignment Released',
                'body' => 'You are no longer assigned to maintenance request :reference. Updated by :actor.',
            ],

            'acknowledged' => [
                'title' => 'Assignment Acknowledged',
                'body' => 'The assignment for :reference has been acknowledged by :actor.',
            ],

            'work_started' => [
                'title' => 'Maintenance Work Started',
                'body' => 'Work on request :reference has been started by :actor.',
            ],

            'inspection_recorded' => [
                'title' => 'Inspection Recorded',
                'body' => 'An inspection has been recorded for :reference by :actor.',
            ],

            'progress_updated' => [
                'title' => 'Maintenance Progress Updated',
                'body' => 'Progress on request :reference has been updated by :actor.',
            ],

            'completion_submitted' => [
                'title' => 'Work Completion Submitted',
                'body' => 'Completion for request :reference has been submitted by :actor.',
            ],

            'verification_approved' => [
                'title' => 'Work Completion Approved',
                'body' => 'Completion for request :reference has been approved by :actor.',
            ],

            'verification_rejected' => [
                'title' => 'Work Completion Rejected',
                'body' => 'Completion for request :reference has been rejected by :actor.',
            ],

            'request_closed' => [
                'title' => 'Maintenance Request Closed',
                'body' => 'Maintenance request :reference has been closed by :actor.',
            ],

            default => throw new InvalidArgumentException(
                "Unsupported maintenance notification event: {$event}"
            ),
        };
    }
}
