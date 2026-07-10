@extends('layouts.app')
@section('title', 'Dashboard Operator Pelaut')

@section('content')
<div class="page-head">
    <div>
        <h4>Dashboard Operator Pelaut</h4>
        <div class="page-sub">Data pelaut yang Anda kelola</div>
    </div>
    <a href="{{ route('pelaut.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pelaut</a>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['Total Pelaut Diinput', $stats['total'], 'primary', 'people'],
        ['Pending Verifikasi', $stats['pending'], 'warning', 'hourglass-split'],
        ['Sudah Valid', $stats['valid'], 'success', 'check-circle'],
    ] as [$label, $val, $color, $icon])
        <div class="col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body stat">
                    <span class="stat__icon tint-{{ $color }}"><i class="bi bi-{{ $icon }}"></i></span>
                    <div>
                        <div class="stat__num">{{ $val }}</div>
                        <div class="stat__label">{{ $label }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="card-header"><i class="bi bi-clock-history"></i> 10 Pelaut Terbaru</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>NIK</th><th>Wilayah</th><th>Status Verifikasi</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($terbaru as $p)
                    <tr>
                        <td>{{ $p->nama_lengkap }}</td>
                        <td>{{ $p->nik }}</td>
                        <td>{{ $p->wilayah->nama_wilayah ?? '-' }}</td>
                        <td>@include('pelaut._badge', ['status' => $p->status_verifikasi])</td>
                        <td><a href="{{ route('pelaut.show', $p) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
