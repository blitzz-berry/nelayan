@extends('layouts.app')
@section('title', 'Tambah Pelaut')

@section('content')
<h4 class="mb-3"><i class="bi bi-person-plus"></i> Tambah Data Pelaut</h4>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('pelaut.store') }}">
            @include('pelaut._form')
        </form>
    </div>
</div>
@endsection
