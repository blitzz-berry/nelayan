@extends('layouts.app')
@section('title', 'Daftar Verifikasi Pelaut')

@section('content')
<div class="page-head">
    <div>
        <h4>Daftar Verifikasi Pelaut</h4>
        <div class="page-sub">Tinjau dan ubah status verifikasi data pelaut</div>
    </div>
</div>

<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Kata Kunci</label>
            <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" class="form-control form-control-sm">
        </div>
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
                @foreach(['pending','valid','ditolak','perlu_perbaikan'] as $s)
                    <option value="{{ $s }}" @selected(($filters['status_verifikasi'] ?? '') === $s)>{{ str_replace('_',' ',$s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-primary w-100">Filter</button>
            <a href="{{ route('verifikasi.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Nama</th><th>NIK</th><th>No. Buku</th><th>Wilayah</th><th>Status</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
                @forelse($pelauts as $p)
                    <tr>
                        <td>{{ $p->nama_lengkap }}</td>
                        <td>{{ $p->nik }}</td>
                        <td>{{ $p->nomor_buku_pelaut }}</td>
                        <td>{{ $p->wilayah->nama_wilayah ?? '-' }}</td>
                        <td>@include('pelaut._badge', ['status' => $p->status_verifikasi])</td>
                        <td class="text-end"><a href="{{ route('verifikasi.show', $p) }}" class="btn btn-sm btn-primary">Verifikasi</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data.</td></tr>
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
            <nav class="table-pagination__nav" aria-label="Pagination verifikasi pelaut">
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
