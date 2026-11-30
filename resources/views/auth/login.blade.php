
@extends('layouts.guest')

@section('title', 'Login')

@section('content')

<div style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background:#f3f5f7;">

    <div style="width:100%; max-width:390px; background:#fff; border:1px solid #d9dee3;">

        <div style="padding:20px 22px; border-bottom:1px solid #d9dee3; text-align:center;">

            <div style="font-size:22px; font-weight:600; color:#263b50;">
                Sandeman Provincial Hospital Quetta
            </div>

            <div style="font-size:12px; color:#6c757d; margin-top:5px;">
                Centralized Portal
            </div>

        </div>

        <div style="padding:22px;">

            <div style="font-size:17px; font-weight:600; color:#263b50; margin-bottom:18px;">
                Sign In
            </div>

            @if ($errors->any())
                <div style="padding:9px 10px; margin-bottom:15px; border:1px solid #dc3545; background:#fff5f5; color:#b02a37; font-size:12px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf

                <div style="margin-bottom:15px;">

                    <label for="email" style="display:block; margin-bottom:5px; font-size:12px; font-weight:600; color:#343a40;">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        autofocus
                        required
                        style="display:block; width:100%; height:35px; padding:6px 9px; border:1px solid #ced4da; font-size:13px; color:#343a40; box-sizing:border-box;"
                    >

                    @error('email')
                        <div style="font-size:11px; color:#dc3545; margin-top:4px;">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div style="margin-bottom:14px;">

                    <label for="password" style="display:block; margin-bottom:5px; font-size:12px; font-weight:600; color:#343a40;">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        style="display:block; width:100%; height:35px; padding:6px 9px; border:1px solid #ced4da; font-size:13px; color:#343a40; box-sizing:border-box;"
                    >

                    @error('password')
                        <div style="font-size:11px; color:#dc3545; margin-top:4px;">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div style="margin-bottom:17px; font-size:12px; color:#495057;">

                    <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="remember" value="1" style="margin:0;">
                        Remember me
                    </label>

                </div>
                <div style="text-align:right; margin-top:5px; margin-bottom:15px;">
    <a href="{{ route('password.change') }}"
       style="font-size:12px; color:#555; text-decoration:none;">
        Forgot Password?
    </a>
</div>

                <button
                    type="submit"
                    style="display:block; width:100%; height:36px; border:1px solid #263b50; background:#263b50; color:#fff; font-size:13px; font-weight:600; cursor:pointer;"
                >
                    Sign In
                </button>

            </form>

        </div>

        <div style="padding:11px 15px; border-top:1px solid #d9dee3; background:#fafbfc; text-align:center; font-size:11px; color:#6c757d;">
            SPHQ &copy; {{ date('Y') }}
            <div style="margin-top:3px;">
                Authorized Access Only
            </div>
        </div>

    </div>

</div>

@endsection
