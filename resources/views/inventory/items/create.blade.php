
@extends('layouts.app')

@section('title', 'Add Catalogue Item')
@section('topbar-title', 'Inventory / Add Item')

@section('content')

<div class="page-content">

    <form method="POST"
          action="{{ route('inventory.items.store') }}"
          enctype="multipart/form-data">
        @csrf

        @include('inventory.items._form')

    </form>

</div>

@endsection
