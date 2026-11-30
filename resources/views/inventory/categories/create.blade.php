
@extends('layouts.app')

@section('title', 'Add Item Category')
@section('topbar-title', 'Add Item Category')

@section('content')

<div class="page-content">

    {{-- VALIDATION ERRORS --}}
    @if($errors->any())
        <section class="content-section">

            <div class="panel-heading">
                Please Correct the Following Errors
            </div>

            <div class="panel-body">
                <ul style="margin:0; padding-left:20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>

        </section>
    @endif


    {{-- CATEGORY INFORMATION --}}
    <section class="content-section">

        <div class="panel-heading">
            Category Information
        </div>

        <div class="panel-body">

            <form method="POST" action="{{ route('inventory.categories.store') }}">
                @csrf

                <table class="data-table account-table">
                    <tbody>

                        <tr>
                            <th>Parent Category</th>
                            <td style="padding:0;">

                                <select name="parent_id" class="w-100">
                                    <option value="">None — Main Category</option>

                                    @foreach($parentCategories as $parent)
                                        <option
                                            value="{{ $parent->id }}"
                                            @selected(old('parent_id', request('parent_id')) == $parent->id)
                                        >
                                            {{ $parent->name }} ({{ $parent->code }})
                                        </option>
                                    @endforeach

                                </select>

                            </td>
                        </tr>

                        <tr>
                            <th>Category Code</th>
                            <td style="padding:0;">
                                <input
                                    type="text"
                                    name="code"
                                    value="{{ old('code') }}"
                                    maxlength="50"
                                    class="w-100"
                                    required
                                >
                            </td>
                        </tr>

                        <tr>
                            <th>Category Name</th>
                            <td style="padding:0;">
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    maxlength="255"
                                    class="w-100"
                                    required
                                >
                            </td>
                        </tr>

                        <tr>
                            <th>Description</th>
                            <td style="padding:0;">
                                <textarea
                                    name="description"
                                    rows="4"
                                    maxlength="2000"
                                    class="w-100"
                                >{{ old('description') }}</textarea>
                            </td>
                        </tr>

                        <tr>
                            <th></th>
                            <td style="padding:0;">

                                <button type="submit" class="btn btn-primary">
                                    Save Category
                                </button>

                                <a
                                    href="{{ route('inventory.categories.index') }}"
                                    class="btn btn-secondary"
                                >
                                    Cancel
                                </a>

                            </td>
                        </tr>

                    </tbody>
                </table>

            </form>

        </div>
    </section>

</div>

@endsection
