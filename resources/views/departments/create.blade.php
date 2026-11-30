@extends('layouts.app')

@section('title', 'Register Department')
@section('topbar-title', 'Register Department')

@section('content')

<div class="page-heading">
    <h1>Register Department</h1>
</div>

@if($errors->any())
    <div class="alert alert-error">
        Please correct the errors below before saving.
    </div>
@endif

<div class="content-panel department-form-panel">
    <div class="panel-heading">Department Information</div>

    <form action="{{ route('departments.store') }}" method="POST">
        @csrf

        <div class="form-layout">

            <div class="form-field">
                <label for="code">Department Code <span class="required-mark">*</span></label>
                <input
                    type="text"
                    id="code"
                    name="code"
                    value="{{ old('code') }}"
                    maxlength="50"
                    placeholder="e.g. EMR, OPD, PHARMACY"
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
                    value="{{ old('name') }}"
                    maxlength="255"
                    placeholder="e.g. Emergency Department"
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
                    placeholder="Optional department details"
                >{{ old('description') }}</textarea>
                @error('description')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

        </div>

        <div class="form-footer">
            <button type="submit">Save Department</button>
            <a href="{{ route('departments.index') }}" class="button">
                Cancel
            </a>
        </div>
    </form>
</div>

@endsection