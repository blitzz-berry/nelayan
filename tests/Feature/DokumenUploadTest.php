<?php

namespace Tests\Feature;

use App\Models\Pelaut;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenUploadTest extends TestCase
{
    use RefreshDatabase;

    private function pelaut(): Pelaut
    {
        $wilayah = Wilayah::create([
            'kode_wilayah' => 'WL-T', 'nama_wilayah' => 'Test', 'provinsi' => 'X',
            'kabupaten_kota' => 'Y', 'status' => 'active',
        ]);

        return Pelaut::create([
            'wilayah_id' => $wilayah->id, 'nama_lengkap' => 'Uji Pelaut',
            'nik' => '1234567890123456', 'nomor_buku_pelaut' => 'BP-T1',
            'tanggal_lahir' => '1990-01-01', 'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Test', 'status_kerja' => 'aktif', 'status_verifikasi' => 'pending',
        ]);
    }

    public function test_operator_pelaut_dapat_upload_dokumen_pdf(): void
    {
        Storage::fake('public');
        $operator = User::create([
            'name' => 'Op', 'email' => 'op@t.com', 'password' => 'password',
            'role' => 'operator_pelaut', 'status' => 'active',
        ]);
        $pelaut = $this->pelaut();

        $res = $this->actingAs($operator)->post("/pelaut/{$pelaut->id}/dokumen", [
            'jenis_dokumen' => 'KTP',
            'file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
        ]);

        $res->assertRedirect();
        $this->assertSame(1, $pelaut->fresh()->dokumens()->count());
        Storage::disk('public')->assertExists($pelaut->dokumens()->first()->path_file);
    }

    public function test_file_selain_pdf_jpg_png_ditolak(): void
    {
        Storage::fake('public');
        $operator = User::create([
            'name' => 'Op', 'email' => 'op2@t.com', 'password' => 'password',
            'role' => 'operator_pelaut', 'status' => 'active',
        ]);
        $pelaut = $this->pelaut();

        $res = $this->actingAs($operator)->post("/pelaut/{$pelaut->id}/dokumen", [
            'jenis_dokumen' => 'KTP',
            'file' => UploadedFile::fake()->create('data.txt', 10, 'text/plain'),
        ]);

        $res->assertSessionHasErrors('file');
        $this->assertSame(0, $pelaut->fresh()->dokumens()->count());
    }

    public function test_verifikator_tidak_bisa_akses_crud_pelaut(): void
    {
        $verif = User::create([
            'name' => 'V', 'email' => 'v@t.com', 'password' => 'password',
            'role' => 'verifikator', 'status' => 'active',
        ]);

        $this->actingAs($verif)->get('/pelaut/create')->assertForbidden();
    }
}
