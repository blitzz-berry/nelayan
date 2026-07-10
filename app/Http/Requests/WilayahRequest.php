<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $wilayahId = $this->route('wilayah')?->id ?? $this->route('wilayah');

        return [
            'nama_wilayah'   => ['required', 'string', 'min:3', 'max:100'],
            'kode_wilayah'   => ['required', 'string', 'max:20', Rule::unique('wilayahs', 'kode_wilayah')->ignore($wilayahId)],
            'provinsi'       => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
            'status'         => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_wilayah'   => 'nama wilayah',
            'kode_wilayah'   => 'kode wilayah',
            'kabupaten_kota' => 'kabupaten/kota',
        ];
    }
}
