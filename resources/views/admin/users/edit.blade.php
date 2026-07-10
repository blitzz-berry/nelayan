@extends('layouts.app')
@section('title', 'Edit User')

@section('content')
<h4 class="mb-3"><i class="bi bi-pencil-square"></i> Edit User</h4>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('admin.users.update', $user) }}">
        @method('PUT')
        @include('admin.users._form')
    </form>
</div></div>
@endsection
