<?php

namespace App\Imports;

use App\Models\Pelaut;
use App\Models\Wilayah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import pelaut dari Excel/CSV.
 * Kolom (heading baris pertama): nama_lengkap, nik, nomor_buku_pelaut, tanggal_lahir,
 * jenis_kelamin, alamat, kode_wilayah, keahlian, status_kerja
 */
class PelautImport implements ToCollection, WithHeadingRow
{
    public int $berhasil = 0;
    public array $gagal = [];

    public function collection(Collection $rows): void
    {
        $wilayahByKode = Wilayah::pluck('id', 'kode_wilayah');
        $nikDalamFile = [];
        $nomorBukuDalamFile = [];

        foreach ($rows as $i => $row) {
            $baris = $i + 2; // +1 heading, +1 index 0-based
            $nik = trim((string) ($row['nik'] ?? ''));
            $nomorBukuPelaut = trim((string) ($row['nomor_buku_pelaut'] ?? ''));
            $nomorBukuPelaut = $nomorBukuPelaut !== '' ? $nomorBukuPelaut : ('BP-' . $nik);
            $kode = trim((string) ($row['kode_wilayah'] ?? ''));

            if (blank($row['nama_lengkap'] ?? null) || blank($nik)) {
                $this->gagal[] = "Baris {$baris}: nama_lengkap / nik kosong.";
                continue;
            }
            if (! preg_match('/^\d{16}$/', $nik)) {
                $this->gagal[] = "Baris {$baris}: NIK harus 16 digit.";
                continue;
            }
            if (isset($nikDalamFile[$nik])) {
                $this->gagal[] = "Baris {$baris}: NIK {$nik} duplikat dengan baris {$nikDalamFile[$nik]} di file import.";
                continue;
            }
            if (Pelaut::withTrashed()->where('nik', $nik)->exists()) {
                $this->gagal[] = "Baris {$baris}: NIK {$nik} sudah ada.";
                continue;
            }
            if (isset($nomorBukuDalamFile[$nomorBukuPelaut])) {
                $this->gagal[] = "Baris {$baris}: nomor_buku_pelaut {$nomorBukuPelaut} duplikat dengan baris {$nomorBukuDalamFile[$nomorBukuPelaut]} di file import.";
                continue;
            }
            if (Pelaut::withTrashed()->where('nomor_buku_pelaut', $nomorBukuPelaut)->exists()) {
                $this->gagal[] = "Baris {$baris}: nomor_buku_pelaut {$nomorBukuPelaut} sudah ada.";
                continue;
            }
            if (! isset($wilayahByKode[$kode])) {
                $this->gagal[] = "Baris {$baris}: kode_wilayah '{$kode}' tidak ditemukan.";
                continue;
            }

            $nikDalamFile[$nik] = $baris;
            $nomorBukuDalamFile[$nomorBukuPelaut] = $baris;

            Pelaut::create([
                'user_id'           => Auth::id(),
                'wilayah_id'        => $wilayahByKode[$kode],
                'nama_lengkap'      => $row['nama_lengkap'],
                'nik'               => $nik,
                'nomor_buku_pelaut' => $nomorBukuPelaut,
                'tanggal_lahir'     => $row['tanggal_lahir'] ?? '1990-01-01',
                'jenis_kelamin'     => in_array($row['jenis_kelamin'] ?? 'L', ['L', 'P']) ? $row['jenis_kelamin'] : 'L',
                'alamat'            => $row['alamat'] ?? '-',
                'keahlian'          => $row['keahlian'] ?? null,
                'status_kerja'      => in_array($row['status_kerja'] ?? '', ['aktif', 'tidak_aktif', 'mencari_kerja', 'kontrak'])
                                        ? $row['status_kerja'] : 'mencari_kerja',
                'status_verifikasi' => 'pending',
            ]);
            $this->berhasil++;
        }
    }
}
