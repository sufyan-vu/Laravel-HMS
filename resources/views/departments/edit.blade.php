@extends('layouts.app')

@section('title', 'Edit Department')
@section('topbar-title', 'Edit Department')

@section('content')

<div class="page-heading">
    <h1>Edit Department</h1>
</div>

@if($errors->any())
    <div class="alert alert-error">
        Please correct the errors below before saving.
    </div>
@endif

<div class="content-panel department-form-panel">
    <div class="panel-heading">Department Information</div>

    <form action="{{ route('departments.update', $department) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-layout">

            <div class="form-field">
                <label for="code">Department Code <span class="required-mark">*</span></label>
                <input
                    type="text"
                    id="code"
                    name="code"
                    value="{{ old('code', $department->code) }}"
                    maxlength="50"
                    required
                >
                @error('code')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-field">
                <label for="name">Department Name <span class="required-mark">*</span></label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $department->name) }}"
                    maxlength="255"
                    required
                >
                @error('name')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-field">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                >{{ old('description', $department->description) }}</textarea>
                @error('description')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

        </div>

        <div class="form-footer">
            <button type="submit">Save Changes</button>
            <a href="{{ route('departments.index') }}" class="button">
                Cancel
            </a>
        </div>
    </form>
</div>

@endsection