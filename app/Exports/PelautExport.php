<?php

namespace App\Exports;

use App\Models\Pelaut;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PelautExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private array $filters = [])
    {
    }

    public function query()
    {
        return Pelaut::query()->with('wilayah')->filter($this->filters)->latest();
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap', 'NIK', 'Nomor Buku Pelaut', 'Tanggal Lahir', 'Jenis Kelamin',
            'Alamat', 'Wilayah', 'Keahlian', 'Status Kerja', 'Status Verifikasi', 'Catatan Verifikasi',
        ];
    }

    public function map($pelaut): array
    {
        return [
            $pelaut->nama_lengkap,
            "'" . $pelaut->nik, // jaga NIK tetap sebagai teks di Excel
            $pelaut->nomor_buku_pelaut,
            optional($pelaut->tanggal_lahir)->format('Y-m-d'),
            $pelaut->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
            $pelaut->alamat,
            $pelaut->wilayah->nama_wilayah ?? '-',
            $pelaut->keahlian,
            $pelaut->status_kerja,
            $pelaut->status_verifikasi,
            $pelaut->catatan_verifikasi,
        ];
    }
}
