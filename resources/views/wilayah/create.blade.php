@extends('layouts.app')
@section('title', 'Tambah Wilayah')

@section('content')
<h4 class="mb-3"><i class="bi bi-geo-alt"></i> Tambah Wilayah</h4>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('wilayah.store') }}">
        @include('wilayah._form')
    </form>
</div></div>
@endsection
