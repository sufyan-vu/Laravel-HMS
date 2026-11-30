
@extends('layouts.app')

@section('title', 'Departments')
@section('topbar-title', 'Departments')

@section('content')

{{-- Search Departments --}}
<section class="content-section">

    <div class="panel-heading">
        Search Departments
    </div>

    <div class="panel-body">

        <form method="GET" action="{{ route('departments.index') }}">

            <table class="form-table">
                <tbody>
                    <tr>
                        <th>
                            <label for="department-search">Department Name or Code</label>
                        </th>
                        <td class="field-cell">
                            <input
                                type="text"
                                id="department-search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Enter department name or code"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th>
                            <label for="department-status">Status</label>
                        </th>
                        <td class="field-cell">
                            <select id="department-status" name="status">
                                <option value="">All Departments</option>
                                <option value="active" @selected(request('status') === 'active')>
                                    Active
                                </option>
                                <option value="inactive" @selected(request('status') === 'inactive')>
                                    Inactive
                                </option>
                            </select>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Search
                </button>

                <a href="{{ route('departments.index') }}" class="btn btn-secondary">
                    Clear
                </a>

                @if(auth()->user()->hasPermission('departments.create'))
                    <a href="{{ route('departments.create') }}" class="btn btn-primary">
                        Add Department
                    </a>
                @endif
            </div>

        </form>

    </div>
</section>


{{-- Department Records --}}
<section class="content-section">

    <div class="panel-heading">
        Department Records
    </div>

    <div class="panel-body">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <div class="record-summary">
            Total matching departments:
            <strong>{{ $departments->total() }}</strong>
        </div>

        <div class="table-responsive">
            <table class="data-table department-table">
                <thead>
                    <tr>
                        <th class="col-sno">S.No.</th>
                        <th class="col-code">Code</th>
                        <th class="col-name">Department Name</th>
                        <th class="col-description">Description</th>
                        <th class="col-status">Status</th>
                        <th class="col-created">Created</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($departments as $department)
                        <tr>
                            <td>
                                {{ $departments->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <strong>{{ $department->code }}</strong>
                            </td>

                            <td class="truncate-cell"
                                title="{{ $department->name }}">
                                {{ $department->name }}
                            </td>

                            <td class="truncate-cell"
                                title="{{ $department->description ?: '—' }}">
                                {{ $department->description ?: '—' }}
                            </td>

                            <td>
                                <span class="status-text {{ $department->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $department->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td>
                                {{ $department->created_at?->format('d M Y') ?? '—' }}
                            </td>

                            <td>
                                <div class="department-actions">

                                    @if(auth()->user()->hasPermission('departments.update'))
                                        <a
                                            href="{{ route('departments.edit', $department) }}"
                                            class="icon-action"
                                            title="Edit Department"
                                            aria-label="Edit Department"
                                        >
                                            <span aria-hidden="true">✎</span>
                                        </a>

                                        <a
                                            href="{{ route('departments.locations.edit', $department) }}"
                                            class="icon-action"
                                            title="Manage Locations"
                                            aria-label="Manage Locations"
                                        >
                                            <span aria-hidden="true">⌖</span>
                                        </a>

                                        <form
                                            action="{{ route('departments.toggle-status', $department) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to {{ $department->is_active ? 'deactivate' : 'activate' }} this department?');"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="icon-action {{ $department->is_active ? 'action-deactivate' : 'action-activate' }}"
                                                title="{{ $department->is_active ? 'Deactivate Department' : 'Activate Department' }}"
                                                aria-label="{{ $department->is_active ? 'Deactivate Department' : 'Activate Department' }}"
                                            >
                                                <span aria-hidden="true">⏻</span>
                                            </button>
                                        </form>
                                    @else
                                        —
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-table">
                                No departments found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($departments->hasPages())
            <div class="pagination-container">
                {{ $departments->links() }}
            </div>
        @endif

    </div>
</section>

@endsection
