@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Kode Wilayah <span class="text-danger">*</span></label>
        <input type="text" name="kode_wilayah" value="{{ old('kode_wilayah', $wilayah->kode_wilayah ?? '') }}" maxlength="20"
               class="form-control @error('kode_wilayah') is-invalid @enderror">
        @error('kode_wilayah')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Nama Wilayah <span class="text-danger">*</span></label>
        <input type="text" name="nama_wilayah" value="{{ old('nama_wilayah', $wilayah->nama_wilayah ?? '') }}" maxlength="100"
               class="form-control @error('nama_wilayah') is-invalid @enderror">
        @error('nama_wilayah')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Provinsi <span class="text-danger">*</span></label>
        <input type="text" name="provinsi" value="{{ old('provinsi', $wilayah->provinsi ?? '') }}"
               class="form-control @error('provinsi') is-invalid @enderror">
        @error('provinsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Kabupaten/Kota <span class="text-danger">*</span></label>
        <input type="text" name="kabupaten_kota" value="{{ old('kabupaten_kota', $wilayah->kabupaten_kota ?? '') }}"
               class="form-control @error('kabupaten_kota') is-invalid @enderror">
        @error('kabupaten_kota')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="active" @selected(old('status', $wilayah->status ?? 'active') === 'active')>active</option>
            <option value="inactive" @selected(old('status', $wilayah->status ?? '') === 'inactive')>inactive</option>
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="mt-4">
    <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
    <a href="{{ route('wilayah.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
