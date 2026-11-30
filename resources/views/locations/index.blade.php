
@extends('layouts.app')

@section('title', 'Locations')
@section('topbar-title', 'Locations')

@section('content')


{{-- Search Locations --}}
<section class="content-section">

    <div class="panel-heading">
        Search Locations
    </div>

    <div class="panel-body">

        <div class="table-wrapper">
            <table class="location-search-table">
                <tbody>
                    <tr>
                        <th>
                            <label for="locationSearch">Name or Code</label>
                        </th>
                        <td style="padding:0; margin:0;">
                            <input
                                style="width:100%"
                                type="text"
                                id="locationSearch"
                                placeholder="Search name or code..."
                            >
                        </td>

                        <th>
                            <label for="typeFilter">Location Type</label>
                        </th>
                        <td style="padding:0;margin:0;">
                            <select id="typeFilter" style="width:100%">
                                <option value="">All Types</option>
                                @foreach(['building','floor','ward','room','hall','section'] as $type)
                                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </td>

                        <th>
                            <label for="statusFilter">Status</label>
                        </th>
                        <td style="padding:0;margin:0;">
                            <select id="statusFilter" style="width:100%">
                                <option value="">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </td>

                        <td class="location-search-button" style="margin:0; padding:0;">
                            <button type="button" class="btn btn-secondary" id="resetFilters" style="width:100%; height:100%;">
                                Clear
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</section>



{{-- Location Hierarchy --}}
<section class="content-section">

    <div class="panel-heading panel-heading-actions">
        <span>Location Hierarchy</span>

        @if(auth()->user()->hasPermission('locations.create'))
            <a href="{{ route('locations.create') }}" class="btn btn-primary">
                Add Location
            </a>
        @endif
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

        <div class="location-tree" id="locationTree">

            @forelse($locations as $location)
                @include('locations._tree-node', [
                    'location' => $location
                ])
            @empty
                <div class="empty-table">
                    No locations have been registered.
                </div>
            @endforelse

        </div>

        <div id="noSearchResults" class="empty-table" hidden>
            No matching locations found.
        </div>

    </div>
</section>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const search = document.getElementById('locationSearch');
    const typeFilter = document.getElementById('typeFilter');
    const statusFilter = document.getElementById('statusFilter');
    const reset = document.getElementById('resetFilters');
    const tree = document.getElementById('locationTree');
    const noResults = document.getElementById('noSearchResults');

    function filterNode(node, term, type, status) {

        const name = node.dataset.name || '';
        const code = node.dataset.code || '';

        const ownMatch =
            (name.includes(term) || code.includes(term)) &&
            (!type || node.dataset.type === type) &&
            (!status || node.dataset.status === status);

        const childrenContainer = node.querySelector(
            ':scope > .location-entry .location-children'
        );

        const children = childrenContainer
            ? Array.from(childrenContainer.querySelectorAll(':scope > .location-node'))
            : [];

        let childMatch = false;

        children.forEach(child => {
            if (filterNode(child, term, type, status)) {
                childMatch = true;
            }
        });

        const visible = ownMatch || childMatch;

        node.hidden = !visible;

        const details = node.querySelector(
            ':scope > .location-entry .location-details'
        );

        if (details && childMatch) {
            details.open = true;
        }

        return visible;
    }

    function applyFilters() {

        const term = search.value.trim().toLowerCase();
        const type = typeFilter.value;
        const status = statusFilter.value;

        const roots = Array.from(
            tree.querySelectorAll(':scope > .location-node')
        );

        let visibleCount = 0;

        roots.forEach(root => {
            if (filterNode(root, term, type, status)) {
                visibleCount++;
            }
        });

        noResults.hidden = visibleCount !== 0;
    }

    search.addEventListener('input', applyFilters);
    typeFilter.addEventListener('change', applyFilters);
    statusFilter.addEventListener('change', applyFilters);

    reset.addEventListener('click', function () {
        search.value = '';
        typeFilter.value = '';
        statusFilter.value = '';
        applyFilters();
    });

});
</script>

@endsection
