@extends('layouts.app')
@section('title', 'Dashboard Verifikator')

@section('content')
<div class="page-head">
    <div>
        <h4>Dashboard Verifikator</h4>
        <div class="page-sub">Data pelaut yang menunggu pengecekan</div>
    </div>
    <a href="{{ route('verifikasi.index') }}" class="btn btn-primary"><i class="bi bi-list-check"></i> Buka Daftar Verifikasi</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100"><div class="card-body stat">
            <span class="stat__icon tint-warning"><i class="bi bi-hourglass-split"></i></span>
            <div>
                <div class="stat__num">{{ $stats['pending_pelaut'] }}</div>
                <div class="stat__label">Pelaut Menunggu Verifikasi</div>
            </div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><i class="bi bi-hourglass-split"></i> Data Pelaut Terbaru yang Perlu Diverifikasi</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nama</th><th>NIK</th><th>Wilayah</th><th></th></tr></thead>
            <tbody>
                @forelse($pelautPending as $p)
                    <tr>
                        <td>{{ $p->nama_lengkap }}</td>
                        <td>{{ $p->nik }}</td>
                        <td>{{ $p->wilayah->nama_wilayah ?? '-' }}</td>
                        <td><a href="{{ route('verifikasi.show', $p) }}" class="btn btn-sm btn-outline-primary">Verifikasi</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data pending.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
