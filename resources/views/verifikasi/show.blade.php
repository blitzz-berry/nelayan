@extends('layouts.app')
@section('title', 'Verifikasi Pelaut')

@section('content')
<div class="page-head">
    <div>
        <h4>Verifikasi Data Pelaut</h4>
        <div class="page-sub">{{ $pelaut->nama_lengkap }} &middot; {{ $pelaut->nik }}</div>
    </div>
    <a href="{{ route('verifikasi.index') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header">Data Pelaut (hanya baca)</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th width="35%">Nama Lengkap</th><td>{{ $pelaut->nama_lengkap }}</td></tr>
                    <tr><th>NIK</th><td>{{ $pelaut->nik }}</td></tr>
                    <tr><th>No. Buku Pelaut</th><td>{{ $pelaut->nomor_buku_pelaut }}</td></tr>
                    <tr><th>Tanggal Lahir</th><td>{{ $pelaut->tanggal_lahir->format('d M Y') }}</td></tr>
                    <tr><th>Wilayah</th><td>{{ $pelaut->wilayah->nama_wilayah ?? '-' }}</td></tr>
                    <tr><th>Keahlian</th><td>{{ $pelaut->keahlian ?? '-' }}</td></tr>
                    <tr><th>Status Kerja</th><td>{{ str_replace('_',' ', $pelaut->status_kerja) }}</td></tr>
                    <tr><th>Status Saat Ini</th><td>@include('pelaut._badge', ['status' => $pelaut->status_verifikasi])</td></tr>
                </table>
            </div>
        </div>

        <div class="card shadow-sm mt-3">
            <div class="card-header">Dokumen Pendukung</div>
            <ul class="list-group list-group-flush">
                @forelse($pelaut->dokumens as $dok)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><strong>{{ $dok->jenis_dokumen }}</strong> — {{ $dok->nama_file }}</span>
                        <a href="{{ asset('storage/'.$dok->path_file) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat</a>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada dokumen.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">Ubah Status Verifikasi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('verifikasi.pelaut.update', $pelaut) }}">
                    @csrf @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status_verifikasi" class="form-select @error('status_verifikasi') is-invalid @enderror">
                            @foreach(['pending','valid','ditolak','perlu_perbaikan'] as $s)
                                <option value="{{ $s }}" @selected(old('status_verifikasi', $pelaut->status_verifikasi) === $s)>{{ str_replace('_',' ',$s) }}</option>
                            @endforeach
                        </select>
                        @error('status_verifikasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Verifikasi</label>
                        <textarea name="catatan_verifikasi" rows="4"
                                  class="form-control @error('catatan_verifikasi') is-invalid @enderror"
                                  placeholder="Wajib diisi jika ditolak / perlu perbaikan">{{ old('catatan_verifikasi', $pelaut->catatan_verifikasi) }}</textarea>
                        @error('catatan_verifikasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> Simpan Verifikasi</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
