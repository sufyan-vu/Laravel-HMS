<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate a user and issue a Sanctum token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account is inactive. Please contact the hospital administrator.',
            ], 403);
        }

        $user->update([
            'last_login_at' => now(),
        ]);

        $token = $user->createToken(
            $validated['device_name'] ?? 'android-app'
        )->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => $this->userData($user),
            // 'user' => [
            //     'id' => $user->id,
            //     'employee_id' => $user->employee_id,
            //     'name' => $user->name,
            //     'email' => $user->email,
            //     'phone' => $user->phone,
            //     'designation' => $user->designation,
            // ],
        ]);
    }

    /**
     * Revoke the current access token.
     */

public function logout(Request $request)
{
    $validated = $request->validate([
        'installation_id' => ['nullable', 'uuid'],
    ]);

    if (!empty($validated['installation_id'])) {
        $request->user()
            ->deviceTokens()
            ->where('installation_id', $validated['installation_id'])
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]);
    }

    $request->user()->currentAccessToken()?->delete();

    return response()->json([
        'message' => 'Logged out successfully.',
    ]);
}

/**
 * Change the authenticated user's password.
 */
public function changePassword(Request $request): JsonResponse
{
    $validated = $request->validate([
        'current_password' => ['required', 'string'],
        'new_password' => [
            'required',
            'string',
            'min:8',
            'different:current_password',
            'confirmed',
        ],
    ]);

    $user = $request->user();

    if (!Hash::check(
        $validated['current_password'],
        $user->password
    )) {
        return response()->json([
            'message' => 'The current password is incorrect.',
            'errors' => [
                'current_password' => [
                    'The current password is incorrect.',
                ],
            ],
        ], 422);
    }

    // The User model's hashed cast handles password hashing.
    $user->password = $validated['new_password'];
    $user->save();

    return response()->json([
        'message' => 'Your password has been changed successfully.',
    ]);
}
/**
 * Return the authenticated user's profile, roles and permissions.
 */
public function me(Request $request): JsonResponse
{
    return response()->json([
        'user' => $this->userData($request->user()),
    ]);
}

/**
 * Build a consistent user response for login and /api/user.
 */
private function userData(User $user): array
{
    $user->load([
    'activeUserRoles' => function ($query) {
        $query->whereHas('role', function ($roleQuery) {
            $roleQuery->where('is_active', true);
        })->with('role.permissions');
    },
]);

    $roles = $user->activeUserRoles->map(function ($assignment) {
        return [
            'id' => $assignment->role->id,
            'name' => $assignment->role->name,
            'department_id' => $assignment->department_id,
            'permissions' => $assignment->role->permissions
                ->pluck('name')
                ->values(),
        ];
    })->values();

    $permissions = $user->activeUserRoles
        ->flatMap(function ($assignment) {
            return $assignment->role->permissions->map(function ($permission) use ($assignment) {
                return [
                    'name' => $permission->name,
                    'department_id' => $assignment->department_id,
                ];
            });
        })
        ->unique(function ($permission) {
            return $permission['name'] . ':' . ($permission['department_id'] ?? 'global');
        })
        ->values();

    return [
        'id' => $user->id,
        'employee_id' => $user->employee_id,
        'name' => $user->name,
        'email' => $user->email,
        'phone' => $user->phone,
        'designation' => $user->designation,
        'roles' => $roles,
        'permissions' => $permissions,
    ];
}
}
