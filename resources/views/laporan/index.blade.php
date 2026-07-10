@extends('layouts.app')
@section('title', 'Laporan Pelaut')

@section('content')
<div class="page-head">
    <div>
        <h4>Laporan Data Pelaut</h4>
        <div class="page-sub">Filter berdasarkan wilayah, status, dan periode</div>
    </div>
</div>

<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Wilayah</label>
            <select name="wilayah_id" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach($wilayahs as $w)
                    <option value="{{ $w->id }}" @selected(($filters['wilayah_id'] ?? '') == $w->id)>{{ $w->nama_wilayah }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status Verifikasi</label>
            <select name="status_verifikasi" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach(['pending','valid','ditolak','perlu_perbaikan'] as $s)
                    <option value="{{ $s }}" @selected(($filters['status_verifikasi'] ?? '') === $s)>{{ str_replace('_',' ',$s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Tanggal Awal</label>
            <input type="date" name="tanggal_awal" value="{{ $filters['tanggal_awal'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-sm btn-primary w-100">Filter</button>
            <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

<div class="alert alert-info py-2"><strong>Total hasil:</strong> {{ $total }} pelaut</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Nama</th><th>NIK</th><th>Wilayah</th><th>Status Kerja</th><th>Verifikasi</th><th>Terdaftar</th>
            </tr></thead>
            <tbody>
                @forelse($pelauts as $p)
                    <tr>
                        <td>{{ $p->nama_lengkap }}</td>
                        <td>{{ $p->nik }}</td>
                        <td>{{ $p->wilayah->nama_wilayah ?? '-' }}</td>
                        <td>{{ str_replace('_',' ', $p->status_kerja) }}</td>
                        <td>@include('pelaut._badge', ['status' => $p->status_verifikasi])</td>
                        <td>{{ $p->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer table-pagination">
        <div class="table-pagination__meta">
            Menampilkan {{ $pelauts->firstItem() ?? 0 }}-{{ $pelauts->lastItem() ?? 0 }}
            dari {{ $pelauts->total() }} data
        </div>
        @if ($pelauts->hasPages())
            <nav class="table-pagination__nav" aria-label="Pagination laporan pelaut">
                <ul class="pagination">
                    @foreach ($pelauts->getUrlRange(1, $pelauts->lastPage()) as $page => $url)
                        <li class="page-item @if($page === $pelauts->currentPage()) active @endif">
                            <a class="page-link" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</div>
@endsection
