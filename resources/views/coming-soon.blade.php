@extends('layouts.app')
@section('title', 'Modul Belum Tersedia')

@section('content')
<div class="text-center py-5">
    <i class="bi bi-cone-striped display-1 text-warning"></i>
    <h4 class="mt-3">Modul untuk role <span class="badge bg-primary">{{ auth()->user()->role }}</span> belum tersedia</h4>
    <p class="text-muted">Pada tahap ini baru modul <strong>Pelaut</strong> yang diimplementasikan.</p>
    @if(auth()->user()->hasRole(['super_admin', 'operator_pelaut']))
        <a href="{{ route('pelaut.dashboard') }}" class="btn btn-primary">Ke Dashboard Pelaut</a>
    @endif
    <form method="POST" action="{{ route('logout') }}" class="d-inline">
        @csrf
        <button class="btn btn-outline-secondary">Logout</button>
    </form>
</div>
@endsection
