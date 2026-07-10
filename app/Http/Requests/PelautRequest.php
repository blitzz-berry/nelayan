<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PelautRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pelautId = $this->route('pelaut')?->id ?? $this->route('pelaut');

        return [
            'nama_lengkap'      => ['required', 'string', 'min:3', 'max:150'],
            'nik'               => ['required', 'digits:16', Rule::unique('pelauts', 'nik')->ignore($pelautId)],
            'nomor_buku_pelaut' => ['required', 'string', 'max:50', Rule::unique('pelauts', 'nomor_buku_pelaut')->ignore($pelautId)],
            'tanggal_lahir'     => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin'     => ['required', Rule::in(['L', 'P'])],
            'alamat'            => ['required', 'string'],
            'wilayah_id'        => ['required', 'exists:wilayahs,id'],
            'keahlian'          => ['nullable', 'string', 'max:150'],
            'status_kerja'      => ['required', Rule::in(['aktif', 'tidak_aktif', 'mencari_kerja', 'kontrak'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap'      => 'nama lengkap',
            'nomor_buku_pelaut' => 'nomor buku pelaut',
            'tanggal_lahir'     => 'tanggal lahir',
            'jenis_kelamin'     => 'jenis kelamin',
            'wilayah_id'        => 'wilayah',
            'status_kerja'      => 'status kerja',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.digits'                => 'NIK wajib 16 digit angka.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh tanggal masa depan.',
        ];
    }
}
