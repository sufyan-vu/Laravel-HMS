
@extends('layouts.app')

@section('title', 'Register Asset')
@section('topbar-title', 'Inventory / Register Asset')

@section('content')

<div class="page-content">

    <section class="content-section">
        <div class="panel-heading">Register Individual Asset</div>

        <div class="panel-body">

            <form method="POST" action="{{ route('inventory.assets.store') }}">
                @csrf

                @include('inventory.assets._form')

            </form>

        </div>
    </section>

</div>

@endsection
