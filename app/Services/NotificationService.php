<?php

namespace App\Services;

use App\Jobs\SendFcmNotification;
use App\Models\User;
use App\Notifications\HospitalNotification;

class NotificationService
{
    /**
     * Store an in-app notification and queue push notifications
     * for all active devices belonging to the user.
     */
    public function sendToUser(
        User $user,
        array $data
    ): void {
        $title = $data['title'] ?? 'Hospital Operations System';
        $body = $data['body'] ?? 'You have a new notification.';

        // 1. Save the in-app notification immediately.
        $user->notify(new HospitalNotification($data));

        // 2. Prepare Firebase-compatible data.
        $messageData = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['from', 'message_type'], true)) {
                continue;
            }

            if ($value === null) {
                continue;
            }

            if (is_array($value) || is_object($value)) {
                $messageData[$key] = json_encode(
                    $value,
                    JSON_THROW_ON_ERROR
                );
            } elseif (is_bool($value)) {
                $messageData[$key] = $value ? 'true' : 'false';
            } else {
                $messageData[$key] = (string) $value;
            }
        }

        // 3. Dispatch one background job per active device.
        $devices = $user->deviceTokens()
            ->whereNull('revoked_at')
            ->get(['id']);

        foreach ($devices as $device) {
            SendFcmNotification::dispatch(
                (int) $device->id,
                (string) $title,
                (string) $body,
                $messageData
            );
        }
    }
}
