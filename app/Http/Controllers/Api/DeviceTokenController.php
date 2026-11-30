<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeviceTokenController extends Controller
{
    /**
     * Register or update the current app installation.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'installation_id' => ['required', 'uuid'],
            'token' => ['required', 'string', 'max:4096'],
            'platform' => ['required', Rule::in(['android', 'web'])],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();

        $tokenHash = hash('sha256', $validated['token']);

        $device = DB::transaction(function () use (
            $validated,
            $user,
            $tokenHash
        ) {
            $installationDevice = DeviceToken::where(
                'installation_id',
                $validated['installation_id']
            )->lockForUpdate()->first();

            $tokenDevice = DeviceToken::where(
                'token_hash',
                $tokenHash
            )->lockForUpdate()->first();

            // The same FCM token must not remain attached to
            // two different installation records.
            if (
                $installationDevice &&
                $tokenDevice &&
                $installationDevice->id !== $tokenDevice->id
            ) {
                $tokenDevice->delete();
                $tokenDevice = null;
            }

            $device = $installationDevice
                ?? $tokenDevice
                ?? new DeviceToken();

            // Associate this installation with the currently
            // authenticated user. This also handles account switching.
            $device->fill([
                'user_id' => $user->id,
                'installation_id' => $validated['installation_id'],
                'token' => $validated['token'],
                'token_hash' => $tokenHash,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name']
                    ?? 'Unknown device',
                'last_used_at' => now(),
                'revoked_at' => null,
            ]);

            $device->save();

            return $device;
        });

        return response()->json([
            'message' => 'Device registered successfully.',
            'data' => [
                'id' => $device->id,
                'installation_id' => $device->installation_id,
                'platform' => $device->platform,
                'device_name' => $device->device_name,
                'last_used_at' => $device->last_used_at,
            ],
        ]);
    }

    /**
     * List the authenticated user's active devices.
     */
    public function index(Request $request)
    {
        $devices = $request->user()
            ->deviceTokens()
            ->whereNull('revoked_at')
            ->latest()
            ->get([
                'id',
                'installation_id',
                'platform',
                'device_name',
                'last_used_at',
                'created_at',
            ]);

        return response()->json([
            'message' => 'Registered devices retrieved successfully.',
            'data' => $devices,
        ]);
    }

    /**
     * Revoke a device belonging to the authenticated user.
     */
    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'installation_id' => [
                'required_without:token',
                'nullable',
                'uuid',
            ],
            'token' => [
                'required_without:installation_id',
                'nullable',
                'string',
                'max:4096',
            ],
        ]);

        $query = $request->user()
            ->deviceTokens()
            ->whereNull('revoked_at');

        if (!empty($validated['installation_id'])) {
            $query->where(
                'installation_id',
                $validated['installation_id']
            );
        } else {
            $tokenHash = hash('sha256', $validated['token']);

            $query->where('token_hash', $tokenHash);
        }

        $device = $query->first();

        if (!$device) {
            return response()->json([
                'message' => 'Registered device not found.',
            ], 404);
        }

        $device->update([
            'revoked_at' => now(),
        ]);

        return response()->json([
            'message' => 'Device revoked successfully.',
        ]);
    }
}
