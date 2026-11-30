
@extends('layouts.app')

@section('title', 'Item Categories')
@section('topbar-title', 'Item Categories')

@section('content')

<div class="page-content">

    {{-- NOTIFICATIONS --}}
    @if(session('success'))
        <section class="content-section">
            <div class="panel-body">
                {{ session('success') }}
            </div>
        </section>
    @endif

    @if(session('error'))
        <section class="content-section">
            <div class="panel-body">
                {{ session('error') }}
            </div>
        </section>
    @endif


    {{-- CATEGORY SEARCH --}}
    <section class="content-section">

        <div class="panel-heading">
            Search Categories
        </div>

        <div class="panel-body">

            <table class="data-table account-table">
                <tbody>
                    <tr>
                        <th>Search</th>
                        <td style="padding:0;">
                            <input
                                type="text"
                                id="categorySearch"
                                class="w-100"
                                placeholder="Search by category name or code"
                            >
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>
    </section>


    {{-- CATEGORY HIERARCHY --}}
    <section class="content-section">

        <div class="panel-heading panel-heading-actions">

            <span>Category Hierarchy</span>

            @if(auth()->user()->hasPermission('inventory.categories.create'))
                <a
                    href="{{ route('inventory.categories.create') }}"
                    class="btn btn-primary"
                >
                    Add Category
                </a>
            @endif

        </div>

        <div class="panel-body">

            @forelse($categories as $category)

                @include('inventory.categories._tree-node', [
                    'category' => $category,
                    'level' => 0
                ])

            @empty

                <div class="empty-table">
                    No categories have been registered yet.
                </div>

            @endforelse

            <div
                id="noCategoryResults"
                class="empty-table"
                style="display:none;"
            >
                No matching categories found.
            </div>

        </div>

    </section>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const search = document.getElementById('categorySearch');
    const nodes = Array.from(document.querySelectorAll('.category-node'));
    const noResults = document.getElementById('noCategoryResults');

    search.addEventListener('input', function () {

        const term = this.value.toLowerCase().trim();

        nodes.forEach(node => {
            node.style.display = 'none';
        });

        let matches = 0;

        nodes.forEach(node => {

            const text = (node.dataset.search || '').toLowerCase();

            if (text.includes(term)) {

                node.style.display = '';

                let parent = node.parentElement.closest('.category-node');

                while (parent) {

                    parent.style.display = '';

                    const details = parent.querySelector(':scope > details');

                    if (details) {
                        details.open = true;
                    }

                    parent = parent.parentElement.closest('.category-node');
                }

                matches++;
            }

        });

        if (term === '') {
            nodes.forEach(node => {
                node.style.display = '';
            });
        }

        noResults.style.display = matches === 0 ? '' : 'none';

    });

});
</script>

@endsection
