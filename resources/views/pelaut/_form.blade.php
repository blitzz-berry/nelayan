@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $pelaut->nama_lengkap ?? '') }}"
               class="form-control @error('nama_lengkap') is-invalid @enderror">
        @error('nama_lengkap')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">NIK (16 digit) <span class="text-danger">*</span></label>
        <input type="text" name="nik" value="{{ old('nik', $pelaut->nik ?? '') }}" maxlength="16"
               class="form-control @error('nik') is-invalid @enderror">
        @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Nomor Buku Pelaut <span class="text-danger">*</span></label>
        <input type="text" name="nomor_buku_pelaut" value="{{ old('nomor_buku_pelaut', $pelaut->nomor_buku_pelaut ?? '') }}"
               class="form-control @error('nomor_buku_pelaut') is-invalid @enderror">
        @error('nomor_buku_pelaut')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
        <input type="date" name="tanggal_lahir"
               value="{{ old('tanggal_lahir', isset($pelaut) ? $pelaut->tanggal_lahir->format('Y-m-d') : '') }}"
               class="form-control @error('tanggal_lahir') is-invalid @enderror">
        @error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
        <select name="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror">
            <option value="L" @selected(old('jenis_kelamin', $pelaut->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
            <option value="P" @selected(old('jenis_kelamin', $pelaut->jenis_kelamin ?? '') === 'P')>Perempuan</option>
        </select>
        @error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Wilayah <span class="text-danger">*</span></label>
        <select name="wilayah_id" class="form-select @error('wilayah_id') is-invalid @enderror">
            <option value="">-- Pilih Wilayah --</option>
            @foreach($wilayahs as $w)
                <option value="{{ $w->id }}" @selected(old('wilayah_id', $pelaut->wilayah_id ?? '') == $w->id)>
                    {{ $w->nama_wilayah }} ({{ $w->kabupaten_kota }})
                </option>
            @endforeach
        </select>
        @error('wilayah_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Keahlian</label>
        <input type="text" name="keahlian" value="{{ old('keahlian', $pelaut->keahlian ?? '') }}"
               class="form-control @error('keahlian') is-invalid @enderror" placeholder="mis. Nahkoda, Juru Mesin">
        @error('keahlian')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Status Kerja <span class="text-danger">*</span></label>
        <select name="status_kerja" class="form-select @error('status_kerja') is-invalid @enderror">
            @foreach(['aktif','tidak_aktif','mencari_kerja','kontrak'] as $s)
                <option value="{{ $s }}" @selected(old('status_kerja', $pelaut->status_kerja ?? 'mencari_kerja') === $s)>{{ str_replace('_',' ',$s) }}</option>
            @endforeach
        </select>
        @error('status_kerja')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Alamat <span class="text-danger">*</span></label>
        <textarea name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $pelaut->alamat ?? '') }}</textarea>
        @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="mt-4">
    <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
    <a href="{{ route('pelaut.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
