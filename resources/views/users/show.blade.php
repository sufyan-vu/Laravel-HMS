
@extends('layouts.app')

@section('title', 'User Details')
@section('topbar-title', 'User Details')

@section('content')

<div class="page-content">

    <section class="content-section">

        <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:nowrap;">
            <span>Account Information</span>

            <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px; flex-wrap:nowrap;">

                @if(auth()->user()->hasPermission('users.update'))
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-primary">
                        Edit User
                    </a>
                @endif

                @if(auth()->user()->hasPermission('users.deactivate') && auth()->id() !== $user->id)
                    <form action="{{ route('users.toggle-status', $user) }}"
                          method="POST"
                          style="margin:0; padding:0; display:inline-flex;"
                          onsubmit="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} this account?');">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="btn btn-secondary">
                            {{ $user->is_active ? 'Deactivate Account' : 'Activate Account' }}
                        </button>
                    </form>
                @endif

                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                    Back to Users
                </a>

            </div>
        </div>

        <div class="panel-body">

            <table class="account-table">
                <tbody>
                    <tr>
                        <th>Employee ID</th>
                        <td>{{ $user->employee_id ?: 'Not provided' }}</td>
                    </tr>

                    <tr>
                        <th>Full Name</th>
                        <td>{{ $user->name }}</td>
                    </tr>

                    <tr>
                        <th>Email Address</th>
                        <td>{{ $user->email }}</td>
                    </tr>

                    <tr>
                        <th>Phone Number</th>
                        <td>{{ $user->phone ?: 'Not provided' }}</td>
                    </tr>

                    <tr>
                        <th>Designation</th>
                        <td>{{ $user->designation ?: 'Not provided' }}</td>
                    </tr>

                    <tr>
                        <th>Account Status</th>
                        <td>
                            @if($user->is_active)
                                <span style="color:#287a48;">Active</span>
                            @else
                                <span style="color:#b33a3a;">Inactive</span>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <th>Last Login</th>
                        <td>{{ $user->last_login_at?->format('d M Y, h:i A') ?? 'Never logged in' }}</td>
                    </tr>

                    <tr>
                        <th>Account Created</th>
                        <td>{{ $user->created_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>

        </div>
    </section>

    <section class="content-section">

        <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:nowrap;">
            <span>Assigned Roles</span>

            @if(auth()->user()->hasPermission('roles.assign'))
                <a href="{{ route('users.roles.edit', $user) }}" class="btn btn-primary">
                    Manage Roles
                </a>
            @endif
        </div>

        <div class="panel-body">

            @php
                $activeAssignments = $user->userRoles->whereNull('revoked_at');
            @endphp

            @if($activeAssignments->isEmpty())

                <div class="empty-table">
                    No roles have been assigned to this user.
                </div>

            @else

                <table class="table-compact" style="font-size:12px;">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Department</th>
                            <th>Granted By</th>
                            <th>Granted At</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($activeAssignments as $assignment)
                            <tr>
                                <td>{{ $assignment->role?->display_name ?? 'Unknown Role' }}</td>
                                <td>{{ $assignment->department?->name ?? 'All Departments (Global)' }}</td>
                                <td>{{ $assignment->grantedBy?->name ?? 'System' }}</td>
                                <td>{{ $assignment->granted_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @endif

        </div>
    </section>

</div>

@endsection
