
@extends('layouts.app')

@section('title', 'Manage User Roles')
@section('topbar-title', 'Manage User Roles')

@section('content')

<div class="page-content">

    <section class="content-section">
        <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:10px;">

    <span style="white-space:nowrap;">Manage User Roles</span>

    <div style="display:inline-flex; align-items:center; flex:0 0 auto; white-space:nowrap;">
        <a href="{{ route('users.show', $user) }}"
           class="btn btn-secondary"
           style="display:inline-flex; align-items:center; justify-content:center; width:auto; white-space:nowrap; flex-shrink:0;">
            Back to User
        </a>
    </div>

</div>

        <div class="panel-body">

            @if ($errors->any())
                <div style="color:#b33a3a; margin-bottom:12px; font-size:12px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div style="margin-bottom:12px; font-size:12px;">
                Assign roles and departments to <strong>{{ $user->name }}</strong>.
                Leave the department as Global for hospital-wide access.
            </div>

            <form method="POST" action="{{ route('users.roles.update', $user) }}">
                @csrf
                @method('PUT')

                <table class="table-compact" style="font-size:12px;">
                    <thead>
                        <tr>
                            <th style="width:55px;">Select</th>
                            <th>Role</th>
                            <th style="width:42%;">Department</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($roles as $role)
                            @php
                                $assignment = $assignments->get($role->id);
                                $isSelected = $assignment !== null
                                    || old("roles.{$role->id}.selected") == '1';
                            @endphp

                            <tr>
                                <td style="padding:0; text-align:center;">
                                    <input
                                        type="checkbox"
                                        name="roles[{{ $role->id }}][selected]"
                                        value="1"
                                        {{ $isSelected ? 'checked' : '' }}
                                    >
                                </td>

                                <td>
                                    {{ $role->display_name }}
                                    <span style="color:#777;">
                                        [{{ $role->name }}]
                                    </span>
                                </td>

                                <td style="padding:0;">
                                    <select
                                        name="roles[{{ $role->id }}][department_id]"
                                        class="w-100"
                                    >
                                        <option value="">Global — All Departments</option>

                                        @foreach ($departments as $department)
                                            <option
                                                value="{{ $department->id }}"
                                                {{ (string) old("roles.{$role->id}.department_id", $assignment?->department_id) === (string) $department->id ? 'selected' : '' }}
                                            >
                                                {{ $department->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div style="display:flex; justify-content:flex-end; align-items:center; gap:6px; margin-top:12px;">
                    <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Save Role Assignments
                    </button>
                </div>

            </form>
        </div>
    </section>

</div>

@endsection
