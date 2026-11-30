
@extends('layouts.app')

@section('title', 'Edit Asset')
@section('topbar-title', 'Inventory / Edit Asset')

@section('content')

<div class="page-content">

    <section class="content-section">
        <div class="panel-heading">Edit Individual Asset</div>

        <div class="panel-body">

            <table class="account-table" style="margin-bottom:12px;">
                <tr>
                    <th style="width:20%;">Asset Barcode</th>
                    <td>
                        <strong>{{ $asset->barcode }}</strong>
                    </td>
                </tr>
            </table>

            <form method="POST" action="{{ route('inventory.assets.update', $asset) }}">
                @csrf
                @method('PUT')

                @include('inventory.assets._form')

            </form>

        </div>
    </section>

</div>

@endsection
