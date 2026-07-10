<?php

namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['WL-001', 'Pelabuhan Ratu', 'Jawa Barat', 'Kab. Sukabumi', 'active'],
            ['WL-002', 'Tegal Kota', 'Jawa Tengah', 'Kota Tegal', 'active'],
            ['WL-003', 'Muara Angke', 'DKI Jakarta', 'Jakarta Utara', 'active'],
            ['WL-004', 'Indramayu', 'Jawa Barat', 'Kab. Indramayu', 'inactive'],
        ];

        foreach ($data as [$kode, $nama, $prov, $kab, $status]) {
            Wilayah::updateOrCreate(
                ['kode_wilayah' => $kode],
                ['nama_wilayah' => $nama, 'provinsi' => $prov, 'kabupaten_kota' => $kab, 'status' => $status],
            );
        }
    }
}
