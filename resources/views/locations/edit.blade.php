
@extends('layouts.app')

@section('title', 'Edit Location')
@section('topbar-title', 'Edit Location')

@section('content')

<div class="page-content">

    @if($errors->any())
        <section class="content-section">
            <div class="panel-body">
                <strong>Please correct the following errors:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="content-section">

        <div class="panel-heading">Location Information</div>

        <div class="panel-body">

            <form method="POST"
                  action="{{ route('locations.update', $location) }}">
                @csrf
                @method('PUT')

                <table class="info-table">
                    <tbody>

                        <tr>
                            <th>Location Code *</th>
                            <td style="padding:0;">
                                <input type="text" name="code" id="code"
                                       value="{{ old('code', $location->code) }}"
                                       class="w-100" required>
                                @error('code')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </td>
                        </tr>

                        <tr>
                            <th>Location Name *</th>
                            <td style="padding:0;">
                                <input type="text" name="name" id="name"
                                       value="{{ old('name', $location->name) }}"
                                       class="w-100" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </td>
                        </tr>

                        <tr>
                            <th>Location Type *</th>
                            <td style="padding:0;">
                                <select name="type" id="type" class="w-100" required>
                                    @foreach(['building','floor','ward','room','hall','section'] as $type)
                                        <option value="{{ $type }}"
                                            @selected(old('type', $location->type) === $type)>
                                            {{ ucfirst($type) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('type')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </td>
                        </tr>

                        <tr>
                            <th>Parent Location</th>
                            <td style="padding:0;">
                                <select name="parent_id" id="parent_id" class="w-100">
                                    <option value="">None (Top-Level Location)</option>
                                    @foreach($parents as $parent)
                                        <option value="{{ $parent->id }}"
                                            @selected(old('parent_id', $location->parent_id) == $parent->id)>
                                            {{ $parent->name }} ({{ ucfirst($parent->type) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('parent_id')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </td>
                        </tr>

                        <tr>
                            <th>Description</th>
                            <td style="padding:0;">
                                <textarea name="description" id="description"
                                          class="w-100" rows="3">{{ old('description', $location->description) }}</textarea>
                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </td>
                        </tr>

                    </tbody>
                </table>

                <div style="margin-top:12px;">
                    <button type="submit" class="btn btn-primary">Update Location</button>
                    <a href="{{ route('locations.index') }}" class="btn btn-secondary">Cancel</a>
                </div>

            </form>

        </div>
    </section>

</div>

@endsection
