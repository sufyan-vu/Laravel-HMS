
@extends('layouts.guest')

@section('content')

<div style="width:100%; max-width:420px; margin:35px auto; padding:25px; background:#fff; border:1px solid #d9dee3;">

    <h2 style="font-size:20px; margin:0 0 6px;">Reset Your Password</h2>

    <p style="font-size:13px; color:#666; margin:0 0 20px;">
        Verify your identity to change your account password.
    </p>

    @if(session('success'))
        <div style="padding:10px; margin-bottom:15px; background:#edf7f0; border:1px solid #c8e6d0; color:#25633b; font-size:13px;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="padding:10px; margin-bottom:15px; background:#fff0f0; border:1px solid #e8caca; color:#a12b2b; font-size:13px;">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if(!$verified)

        <form method="POST" action="{{ route('password.change.verify') }}">
            @csrf

            <div style="margin-bottom:15px;">
                <label for="email" style="display:block; margin-bottom:5px; font-size:13px;">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="username"
                    style="width:100%; padding:10px; border:1px solid #ced4da;"
                >
            </div>

            <div style="margin-bottom:20px;">
                <label for="current_password" style="display:block; margin-bottom:5px; font-size:13px;">
                    Current Password
                </label>

                <input
                    type="password"
                    name="current_password"
                    id="current_password"
                    required
                    autocomplete="current-password"
                    style="width:100%; padding:10px; border:1px solid #ced4da;"
                >
            </div>

            <button type="submit"
                    class="btn btn-primary"
                    style="width:100%;">
                Verify Identity
            </button>

        </form>

    @else

        <div style="padding:10px; margin-bottom:18px; background:#edf7f0; border:1px solid #c8e6d0; color:#25633b; font-size:13px;">
            Identity verified. Enter your new password below.
        </div>

        <form method="POST" action="{{ route('password.change.update') }}" id="passwordChangeForm">
            @csrf

            <div style="margin-bottom:15px;">
                <label for="new_password" style="display:block; margin-bottom:5px; font-size:13px;">
                    New Password
                </label>

                <input
                    type="password"
                    name="new_password"
                    id="new_password"
                    required
                    minlength="12"
                    autocomplete="new-password"
                    style="width:100%; padding:10px; border:1px solid #ced4da;"
                >

                <small style="display:block; color:#666; margin-top:5px;">
                    Minimum 12 characters.
                </small>
            </div>

            <div style="margin-bottom:10px;">
                <label for="new_password_confirmation" style="display:block; margin-bottom:5px; font-size:13px;">
                    Confirm New Password
                </label>

                <input
                    type="password"
                    name="new_password_confirmation"
                    id="new_password_confirmation"
                    required
                    minlength="12"
                    autocomplete="new-password"
                    style="width:100%; padding:10px; border:1px solid #ced4da;"
                >
            </div>

            <div id="passwordMatchMessage"
                 style="font-size:12px; margin-bottom:15px; color:#666;">
                Enter and confirm your new password.
            </div>

            <button type="submit"
                    id="changePasswordButton"
                    class="btn btn-primary"
                    style="width:100%;"
                    disabled>
                Change Password
            </button>

        </form>

    @endif

    <div style="text-align:center; margin-top:18px; font-size:13px;">
        <a href="{{ url('/login') }}" style="color:#555; text-decoration:none;">
            Back to Login
        </a>
    </div>

</div>

@if($verified)
<script>
document.addEventListener('DOMContentLoaded', function () {

    const password = document.getElementById('new_password');
    const confirmation = document.getElementById('new_password_confirmation');
    const button = document.getElementById('changePasswordButton');
    const message = document.getElementById('passwordMatchMessage');

    function validatePasswords() {

        const longEnough = password.value.length >= 12;
        const matches = password.value === confirmation.value;
        const hasValues = password.value.length > 0 && confirmation.value.length > 0;

        button.disabled = !(longEnough && matches && hasValues);

        if (!hasValues) {
            message.textContent = 'Enter and confirm your new password.';
            message.style.color = '#666';
        } else if (!longEnough) {
            message.textContent = 'Password must contain at least 12 characters.';
            message.style.color = '#b02a37';
        } else if (!matches) {
            message.textContent = 'Passwords do not match.';
            message.style.color = '#b02a37';
        } else {
            message.textContent = 'Passwords match.';
            message.style.color = '#287a45';
        }
    }

    password.addEventListener('input', validatePasswords);
    confirmation.addEventListener('input', validatePasswords);

});
</script>
@endif

@endsection
