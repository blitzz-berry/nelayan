@extends('layouts.app')
@section('title', 'Data Pelaut')

@section('content')
<div class="page-head">
    <div>
        <h4>Data Pelaut</h4>
        <div class="page-sub">Kelola, filter, ekspor, dan impor data pelaut</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('pelaut.export', request()->query()) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Export
        </a>
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="bi bi-upload"></i> Import
        </button>
        <a href="{{ route('pelaut.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Tambah Pelaut
        </a>
    </div>
</div>

<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('pelaut.import') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Import Pelaut dari Excel/CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Kolom (baris pertama sebagai judul): <code>nama_lengkap, nik, nomor_buku_pelaut, tanggal_lahir,
                    jenis_kelamin, alamat, kode_wilayah, keahlian, status_kerja</code>.
                </p>
                <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-upload"></i> Import</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Kata Kunci (nama/NIK/no. buku)</label>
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
            <div class="col-md-2">
                <label class="form-label small mb-1">Status Verifikasi</label>
                <select name="status_verifikasi" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach(['pending','valid','ditolak','perlu_perbaikan'] as $s)
                        <option value="{{ $s }}" @selected(($filters['status_verifikasi'] ?? '') === $s)>{{ str_replace('_',' ',$s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Status Kerja</label>
                <select name="status_kerja" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach(['aktif','tidak_aktif','mencari_kerja','kontrak'] as $s)
                        <option value="{{ $s }}" @selected(($filters['status_kerja'] ?? '') === $s)>{{ str_replace('_',' ',$s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-sm btn-primary w-100">Filter</button>
                <a href="{{ route('pelaut.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama Lengkap</th><th>NIK</th><th>No. Buku Pelaut</th>
                    <th>Wilayah</th><th>Status Kerja</th><th>Verifikasi</th><th>Dokumen</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pelauts as $p)
                    <tr>
                        <td>{{ $p->nama_lengkap }}</td>
                        <td>{{ $p->nik }}</td>
                        <td>{{ $p->nomor_buku_pelaut }}</td>
                        <td>{{ $p->wilayah->nama_wilayah ?? '-' }}</td>
                        <td>{{ str_replace('_',' ', $p->status_kerja) }}</td>
                        <td>@include('pelaut._badge', ['status' => $p->status_verifikasi])</td>
                        <td><span class="badge bg-secondary">{{ $p->dokumens->count() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('pelaut.show', $p) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            <a href="{{ route('pelaut.edit', $p) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('pelaut.destroy', $p) }}" class="d-inline js-delete"
                                  data-name="{{ $p->nama_lengkap }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data pelaut.</td></tr>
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
            <nav class="table-pagination__nav" aria-label="Pagination data pelaut">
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

@if($errors->has('file'))
@push('scripts')
<script>new bootstrap.Modal(document.getElementById('importModal')).show();</script>
@endpush
@endif
