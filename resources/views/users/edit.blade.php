
@extends('layouts.app')

@section('title', 'Edit User')
@section('topbar-title', 'Edit User')

@section('content')

<div class="page-content">

    <section class="content-section">
        <div class="panel-heading">Edit User</div>

        <div class="panel-body">

            @if ($errors->any())
                <div style="color:#b33a3a; margin-bottom:12px; font-size:12px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')

                <table class="account-table">
                    <tbody>
                        <tr>
                            <th>Employee ID</th>
                            <td style="padding:0;">
                                <input type="text" name="employee_id"
                                       class="w-100"
                                       value="{{ old('employee_id', $user->employee_id) }}">
                            </td>
                        </tr>

                        <tr>
                            <th>Full Name *</th>
                            <td style="padding:0;">
                                <input type="text" name="name"
                                       class="w-100"
                                       value="{{ old('name', $user->name) }}" required>
                            </td>
                        </tr>

                        <tr>
                            <th>Email Address *</th>
                            <td style="padding:0;">
                                <input type="email" name="email"
                                       class="w-100"
                                       value="{{ old('email', $user->email) }}" required>
                            </td>
                        </tr>

                        <tr>
                            <th>Phone Number</th>
                            <td style="padding:0;">
                                <input type="text" name="phone"
                                       class="w-100"
                                       value="{{ old('phone', $user->phone) }}">
                            </td>
                        </tr>

                        <tr>
                            <th>Designation</th>
                            <td style="padding:0;">
                                <input type="text" name="designation"
                                       class="w-100"
                                       value="{{ old('designation', $user->designation) }}">
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="display:flex; justify-content:flex-end; align-items:center; gap:6px; margin-top:12px;">
                    <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Save Changes
                    </button>
                </div>

            </form>
        </div>
    </section>

</div>

@endsection
