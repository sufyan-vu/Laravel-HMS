@extends('layouts.app')

@section('title', 'Department Locations')
@section('topbar-title', 'Department Locations')

@section('content')

<div class="page-heading page-heading-with-action">
    <div>
        <h1>Manage Department Locations</h1>
        <p>
            Department:
            <strong>{{ $department->name }}</strong>
            ({{ $department->code }})
        </p>
    </div>

    <a href="{{ route('departments.index') }}" class="button">
        Back to Departments
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-error">
        Please correct the following errors:
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="content-panel department-locations-panel">
    <div class="panel-heading">Available Hospital Locations</div>

    <div class="panel-description">
        Select the locations occupied by
        <strong>{{ $department->name }}</strong>.
        Selecting a parent location does not automatically select its children.
    </div>

    <form
        method="POST"
        action="{{ route('departments.locations.update', $department) }}"
    >
        @csrf
        @method('PUT')

        <div class="location-checkbox-tree">
            @forelse($locations as $location)
                @include('departments._location-checkbox', [
                    'location' => $location,
                    'selectedLocationIds' => old('locations', $selectedLocationIds),
                    'level' => 0
                ])
            @empty
                <div class="table-empty">
                    No active locations have been registered yet.
                </div>
            @endforelse
        </div>

        <div class="form-footer">
            <button type="submit">Save Location Assignments</button>
            <a href="{{ route('departments.index') }}" class="button">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
    
document.addEventListener('DOMContentLoaded', function () {

    const nodes = document.querySelectorAll('.location-checkbox-node');

    function descendants(node) {
        const container = node.querySelector(':scope > .location-checkbox-children');

        return container
            ? container.querySelectorAll(':scope .location-checkbox')
            : [];
    }

    function updateParents(node) {
        const parentNode = node.parentElement.closest('.location-checkbox-node');

        if (!parentNode) return;

        const parentCheckbox = parentNode.querySelector(
            ':scope > .location-checkbox-label .location-checkbox'
        );

        if (!parentCheckbox) return;

        const children = descendants(parentNode);

        if (children.length) {
            parentCheckbox.checked = Array.from(children).every(
                checkbox => checkbox.checked
            );
        }

        updateParents(parentNode);
    }

    nodes.forEach(function (node) {

        const checkbox = node.querySelector(
            ':scope > .location-checkbox-label .location-checkbox'
        );

        if (!checkbox) return;

        checkbox.addEventListener('change', function () {

            descendants(node).forEach(function (child) {
                child.checked = checkbox.checked;
            });

            updateParents(node);

        });

    });

    // Synchronize parent checkboxes on initial page load.
    nodes.forEach(function (node) {
        const checkbox = node.querySelector(
            ':scope > .location-checkbox-label .location-checkbox'
        );

        if (checkbox) {
            updateParents(node);
        }
    });

});

</script>

@endsection