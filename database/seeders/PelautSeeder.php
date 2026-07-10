<?php

namespace Database\Seeders;

use App\Models\Pelaut;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class PelautSeeder extends Seeder
{
    public function run(): void
    {
        $operator = User::where('role', 'operator_pelaut')->first();
        $wilayahs = Wilayah::pluck('id')->all();

        $data = [
            ['Rizki Maulana', '3201010101900001', 'BP-0001', '1990-01-01', 'L', 'Nahkoda', 'aktif', 'valid'],
            ['Ahmad Fauzi', '3201010202910002', 'BP-0002', '1991-02-02', 'L', 'Juru Mesin', 'kontrak', 'pending'],
            ['Slamet Riyadi', '3201010303920003', 'BP-0003', '1992-03-03', 'L', 'ABK', 'mencari_kerja', 'pending'],
            ['Dewi Lestari', '3201010404930004', 'BP-0004', '1993-04-04', 'P', 'Juru Masak', 'aktif', 'perlu_perbaikan'],
            ['Budi Santoso', '3201010505940005', 'BP-0005', '1994-05-05', 'L', 'Mualim', 'tidak_aktif', 'ditolak'],
        ];

        foreach ($data as $i => [$nama, $nik, $buku, $tgl, $jk, $keahlian, $kerja, $verif]) {
            Pelaut::updateOrCreate(
                ['nik' => $nik],
                [
                    'user_id'            => $operator?->id,
                    'wilayah_id'         => $wilayahs[$i % count($wilayahs)],
                    'nama_lengkap'       => $nama,
                    'nomor_buku_pelaut'  => $buku,
                    'tanggal_lahir'      => $tgl,
                    'jenis_kelamin'      => $jk,
                    'alamat'             => 'Jl. Pesisir No. ' . ($i + 1),
                    'keahlian'           => $keahlian,
                    'status_kerja'       => $kerja,
                    'status_verifikasi'  => $verif,
                    'catatan_verifikasi' => in_array($verif, ['ditolak', 'perlu_perbaikan']) ? 'Dokumen belum lengkap.' : null,
                ],
            );
        }
    }
}
