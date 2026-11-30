
@extends('layouts.app')

@section('title', 'Register User')
@section('topbar-title', 'Register New User')

@section('content')

<div class="page-content">

    <section class="content-section">
        <div class="panel-heading">Register New User</div>

        <div class="panel-body">

            @if ($errors->any())
                <div style="color:#b33a3a; margin-bottom:12px; font-size:12px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('users.store') }}">
                @csrf

                <table class="account-table">
                    <tbody>
                        <tr>
                            <th>Employee ID</th>
                            <td style="padding:0;">
                                <input type="text" name="employee_id"
                                       class="w-100"
                                       value="{{ old('employee_id') }}">
                            </td>
                        </tr>

                        <tr>
                            <th>Full Name *</th>
                            <td style="padding:0;">
                                <input type="text" name="name"
                                       class="w-100"
                                       value="{{ old('name') }}" required>
                            </td>
                        </tr>

                        <tr>
                            <th>Email Address *</th>
                            <td style="padding:0;">
                                <input type="email" name="email"
                                       class="w-100"
                                       value="{{ old('email') }}" required>
                            </td>
                        </tr>

                        <tr>
                            <th>Phone Number</th>
                            <td style="padding:0;">
                                <input type="text" name="phone"
                                       class="w-100"
                                       value="{{ old('phone') }}">
                            </td>
                        </tr>

                        <tr>
                            <th>Designation</th>
                            <td style="padding:0;">
                                <input type="text" name="designation"
                                       class="w-100"
                                       value="{{ old('designation') }}">
                            </td>
                        </tr>

                        <tr>
                            <th>Password *</th>
                            <td style="padding:0;">
                                <input type="password" name="password"
                                       class="w-100"
                                       autocomplete="new-password" required>
                            </td>
                        </tr>

                        <tr>
                            <th>Confirm Password *</th>
                            <td style="padding:0;">
                                <input type="password" name="password_confirmation"
                                       class="w-100"
                                       autocomplete="new-password" required>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="display:flex; justify-content:flex-end; align-items:center; gap:6px; margin-top:12px;">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Register User
                    </button>
                </div>

            </form>
        </div>
    </section>

</div>

@endsection
