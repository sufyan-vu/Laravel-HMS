<?php

namespace App\Jobs;

use App\Models\DeviceToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;
use Kreait\Laravel\Firebase\Facades\Firebase;
use Throwable;

class SendFcmNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 180, 300];

    public int $timeout = 30;

    public function __construct(
        public int $deviceTokenId,
        public string $title,
        public string $body,
        public array $data = []
    ) {
    }

    public function handle(): void
    {
        $device = DeviceToken::query()
            ->whereKey($this->deviceTokenId)
            ->whereNull('revoked_at')
            ->first();

        // Ignore deleted or already revoked devices.
        if (!$device) {
            return;
        }

        $message = CloudMessage::withTarget(
            'token',
            $device->token
        )
            ->withNotification(
                FcmNotification::create(
                    $this->title,
                    $this->body
                )
            )
            ->withData($this->data);

        try {
            Firebase::messaging()->send($message);

            $device->update([
                'last_used_at' => now(),
            ]);
        } catch (NotFound $exception) {
            $invalidToken = $exception->token();

            // Only revoke when Firebase identifies this exact token.
            if (
                $invalidToken === null ||
                !hash_equals($device->token, $invalidToken)
            ) {
                throw $exception;
            }

            $device->update([
                'revoked_at' => now(),
            ]);

            Log::warning('An unregistered FCM device token was revoked.', [
                'device_token_id' => $device->id,
                'user_id' => $device->user_id,
            ]);
        }
    }

    /**
     * Called when all queue attempts have failed.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('FCM notification job permanently failed.', [
            'device_token_id' => $this->deviceTokenId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
