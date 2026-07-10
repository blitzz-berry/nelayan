@extends('layouts.app')
@section('title', 'Tambah User')

@section('content')
<h4 class="mb-3"><i class="bi bi-person-plus"></i> Tambah User</h4>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('admin.users.store') }}">
        @include('admin.users._form')
    </form>
</div></div>
@endsection
