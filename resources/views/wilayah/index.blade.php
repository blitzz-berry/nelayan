@extends('layouts.app')
@section('title', 'Manajemen Wilayah')

@section('content')
<div class="page-head">
    <div>
        <h4>Manajemen Wilayah</h4>
        <div class="page-sub">Master data wilayah untuk pengelompokan pelaut</div>
    </div>
    <a href="{{ route('wilayah.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Wilayah</a>
</div>

<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Cari nama / kode</label>
            <input type="text" name="keyword" value="{{ request('keyword') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active" @selected(request('status')==='active')>active</option>
                <option value="inactive" @selected(request('status')==='inactive')>inactive</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-primary w-100">Filter</button>
            <a href="{{ route('wilayah.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Kode</th><th>Nama Wilayah</th><th>Provinsi</th><th>Kabupaten/Kota</th>
                <th>Status</th><th>Jml Pelaut</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
                @forelse($wilayahs as $w)
                    <tr>
                        <td>{{ $w->kode_wilayah }}</td>
                        <td>{{ $w->nama_wilayah }}</td>
                        <td>{{ $w->provinsi }}</td>
                        <td>{{ $w->kabupaten_kota }}</td>
                        <td><span class="badge-soft {{ $w->status === 'active' ? 'is-on' : 'is-off' }}">{{ $w->status }}</span></td>
                        <td>{{ $w->pelauts_count }}</td>
                        <td class="text-end">
                            <a href="{{ route('wilayah.edit', $w) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('wilayah.destroy', $w) }}" class="d-inline js-delete"
                                  data-name="{{ $w->nama_wilayah }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data wilayah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $wilayahs->links() }}</div>
</div>
@endsection
