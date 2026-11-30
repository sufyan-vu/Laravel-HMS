<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordChangeController extends Controller
{
    public function create(Request $request)
    {
        $user = $this->verifiedUser($request);

        return view('auth.forgot-password', [
            'verified' => $user !== null,
        ]);
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'current_password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['current_password'], $user->password)) {
            $request->session()->forget([
                'password_change_user_id',
                'password_change_verified_at',
            ]);

            return back()
                ->withErrors([
                    'credentials' => 'The email address or current password is incorrect.',
                ])
                ->withInput(['email' => $validated['email']]);
        }

        // Regenerate the session ID after successful verification.
        $request->session()->regenerate();

        $request->session()->put([
            'password_change_user_id' => $user->id,
            'password_change_verified_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('password.change')
            ->with('success', 'Identity verified. You can now choose a new password.');
    }

    public function update(Request $request)
    {
        $user = $this->verifiedUser($request);

        if (!$user) {
            $request->session()->forget([
                'password_change_user_id',
                'password_change_verified_at',
            ]);

            return redirect()
                ->route('password.change')
                ->withErrors([
                    'credentials' => 'Your verification session has expired. Please verify your identity again.',
                ]);
        }

        $validated = $request->validate([
            'new_password' => [
                'required',
                'string',
                Password::min(8),
                'confirmed',
            ],
        ]);

        if (Hash::check($validated['new_password'], $user->password)) {
            return back()->withErrors([
                'new_password' => 'Your new password must be different from your current password.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Remove verification state and regenerate the session.
        $request->session()->forget([
            'password_change_user_id',
            'password_change_verified_at',
        ]);

        $request->session()->regenerate();

        return redirect('/login')
            ->with('success', 'Your password has been changed successfully. Please log in.');
    }

    private function verifiedUser(Request $request): ?User
    {
        $userId = $request->session()->get('password_change_user_id');
        $verifiedAt = $request->session()->get('password_change_verified_at');

        if (
            !$userId ||
            !$verifiedAt ||
            now()->timestamp - $verifiedAt > 300
        ) {
            $request->session()->forget([
                'password_change_user_id',
                'password_change_verified_at',
            ]);

            return null;
        }

        return User::find($userId);
    }
}
