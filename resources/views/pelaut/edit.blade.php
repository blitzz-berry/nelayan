@extends('layouts.app')
@section('title', 'Edit Pelaut')

@section('content')
<h4 class="mb-3"><i class="bi bi-pencil-square"></i> Edit Data Pelaut</h4>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('pelaut.update', $pelaut) }}">
            @method('PUT')
            @include('pelaut._form')
        </form>
    </div>
</div>
@endsection
