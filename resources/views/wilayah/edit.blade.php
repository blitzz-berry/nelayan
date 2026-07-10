@extends('layouts.app')
@section('title', 'Edit Wilayah')

@section('content')
<h4 class="mb-3"><i class="bi bi-pencil-square"></i> Edit Wilayah</h4>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('wilayah.update', $wilayah) }}">
        @method('PUT')
        @include('wilayah._form')
    </form>
</div></div>
@endsection
