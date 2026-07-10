@extends('layouts.app')
@section('title', 'Detail Pelaut')

@section('content')
<div class="page-head">
    <div>
        <h4>{{ $pelaut->nama_lengkap }}</h4>
        <div class="page-sub">Detail data pelaut &amp; dokumen pendukung</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pelaut.edit', $pelaut) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>
        <a href="{{ route('pelaut.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header">Informasi Pelaut</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th width="35%">Nama Lengkap</th><td>{{ $pelaut->nama_lengkap }}</td></tr>
                    <tr><th>NIK</th><td>{{ $pelaut->nik }}</td></tr>
                    <tr><th>No. Buku Pelaut</th><td>{{ $pelaut->nomor_buku_pelaut }}</td></tr>
                    <tr><th>Tanggal Lahir</th><td>{{ $pelaut->tanggal_lahir->format('d M Y') }}</td></tr>
                    <tr><th>Jenis Kelamin</th><td>{{ $pelaut->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                    <tr><th>Alamat</th><td>{{ $pelaut->alamat }}</td></tr>
                    <tr><th>Wilayah</th><td>{{ $pelaut->wilayah->nama_wilayah ?? '-' }}</td></tr>
                    <tr><th>Keahlian</th><td>{{ $pelaut->keahlian ?? '-' }}</td></tr>
                    <tr><th>Status Kerja</th><td>{{ str_replace('_',' ', $pelaut->status_kerja) }}</td></tr>
                    <tr><th>Status Verifikasi</th><td>@include('pelaut._badge', ['status' => $pelaut->status_verifikasi])</td></tr>
                    <tr><th>Catatan Verifikasi</th><td>{{ $pelaut->catatan_verifikasi ?? '-' }}</td></tr>
                    <tr><th>Diinput oleh</th><td>{{ $pelaut->user->name ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header">Dokumen Pendukung</div>
            <div class="card-body">
                <form method="POST" action="{{ route('pelaut.dokumen.store', $pelaut) }}" enctype="multipart/form-data" class="mb-3">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small mb-1">Jenis Dokumen</label>
                        <input type="text" name="jenis_dokumen" value="{{ old('jenis_dokumen') }}"
                               class="form-control form-control-sm @error('jenis_dokumen') is-invalid @enderror"
                               placeholder="mis. KTP, Buku Pelaut, Sertifikat BST" required>
                        @error('jenis_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">File (pdf/jpg/png, maks 2MB)</label>
                        <input type="file" name="file" class="form-control form-control-sm @error('file') is-invalid @enderror" required>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload"></i> Upload Dokumen</button>
                </form>
                <hr>
                @forelse($pelaut->dokumens as $dok)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <strong>{{ $dok->jenis_dokumen }}</strong><br>
                            <small class="text-muted">{{ $dok->nama_file }}</small>
                        </div>
                        <div class="text-nowrap">
                            <a href="{{ asset('storage/'.$dok->path_file) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat</a>
                            <form method="POST" action="{{ route('dokumen.destroy', $dok) }}" class="d-inline js-delete"
                                  data-name="{{ $dok->jenis_dokumen }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Belum ada dokumen.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
