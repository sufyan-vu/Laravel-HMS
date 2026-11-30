
@extends('layouts.app')

@section('title', 'Users')
@section('topbar-title', 'Users')

@section('content')

<section class="content-section">

    <div class="panel-heading">
        Search Users
    </div>

    <div class="panel-body">

        <form method="GET" action="{{ route('users.index') }}">

            <table class="data-table account-table">
                <tbody>
                    <tr>
    <th>Search Name, Email or Employee ID</th>
    <td style="padding:0;">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Enter name, email or employee ID..."
            class="w-100"
        >
    </td>
</tr>
<tr>
    <th></th>
    <td style="padding:0;">
        <button type="submit" class="btn btn-primary">
            Search
        </button>

        @if(request('search'))
            <a href="{{ route('users.index') }}" class="btn btn-secondary">
                Clear
            </a>
        @endif
    </td>
</tr>
                </tbody>
            </table>

        </form>

    </div>
</section>

<section class="content-section">

    <div class="panel-heading panel-heading-actions">
        <span>User Records</span>

        @if(auth()->user()->hasPermission('users.create'))
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                Register New User
            </a>
        @endif
    </div>

    <div class="panel-body">

        <div class="table-wrapper">

            <!-- <table class="table-compact"> -->
                <table class="table-compact" style="font-size:12px;">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Designation</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>{{ $users->firstItem() + $loop->index }}</td>

                            <td>{{ $user->employee_id ?? '—' }}</td>

                            <td title="{{ $user->name }}">
    <strong>{{ \Illuminate\Support\Str::limit($user->name, 35) }}</strong>
<td title="{{ $user->email }}">
    {{ \Illuminate\Support\Str::limit($user->email, 35) }}
</td>

<td title="{{ $user->designation }}">
    {{ \Illuminate\Support\Str::limit($user->designation ?? '—', 25) }}
</td>

                            <td>
                                @if($user->is_active)
                                    <span class="status-active">Active</span>
                                @else
                                    <span class="status-inactive">Inactive</span>
                                @endif
                            </td>

                            <td>
                                {{ $user->last_login_at?->format('d M Y, h:i A') ?? 'Never' }}
                            </td>

                            <td style="padding:0;">
                                <a href="{{ route('users.show', $user->id) }}" class="btn" style="width:100%">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-table">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>

        {{ $users->links() }}

    </div>
</section>

@endsection
