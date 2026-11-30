
@extends('layouts.app')

@section('title', 'Edit Catalogue Item')
@section('topbar-title', 'Inventory / Edit Item')

@section('content')

<div class="page-content">

    <form method="POST"
          action="{{ route('inventory.items.update', $item) }}"
          enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @include('inventory.items._form')

    </form>

</div>

@endsection
