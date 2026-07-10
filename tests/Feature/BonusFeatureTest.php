<?php

namespace Tests\Feature;

use App\Models\Pelaut;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BonusFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function seedDasar(): array
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@t.com', 'password' => 'password', 'role' => 'super_admin', 'status' => 'active']);
        $op    = User::create(['name' => 'O', 'email' => 'o@t.com', 'password' => 'password', 'role' => 'operator_pelaut', 'status' => 'active']);
        $wil   = Wilayah::create(['kode_wilayah' => 'WL-01', 'nama_wilayah' => 'Test', 'provinsi' => 'X', 'kabupaten_kota' => 'Y', 'status' => 'active']);

        return [$admin, $op, $wil];
    }

    public function test_import_excel_menambahkan_pelaut(): void
    {
        [$admin, $op, $wil] = $this->seedDasar();

        $csv = "nama_lengkap,nik,nomor_buku_pelaut,tanggal_lahir,jenis_kelamin,alamat,kode_wilayah,keahlian,status_kerja\n"
             . "Import Satu,1111222233334444,BP-IMP1,1990-01-01,L,Jl A,WL-01,Nahkoda,aktif\n"
             . "Import Dua,5555666677778888,BP-IMP2,1991-02-02,P,Jl B,WL-01,ABK,kontrak\n"
             . "Gagal NIK,123,BP-IMP3,1992-03-03,L,Jl C,WL-01,ABK,aktif\n"; // NIK invalid -> di-skip

        $path = tempnam(sys_get_temp_dir(), 'imp') . '.csv';
        file_put_contents($path, $csv);
        $file = new UploadedFile($path, 'pelaut.csv', 'text/csv', null, true);

        $res = $this->actingAs($op)->post('/pelaut/import', ['file' => $file]);

        $res->assertRedirect(route('pelaut.index'));
        $this->assertSame(2, Pelaut::count());
        $this->assertDatabaseHas('pelauts', ['nik' => '1111222233334444', 'user_id' => $op->id]);
    }

    public function test_export_menghasilkan_file_xlsx(): void
    {
        [$admin] = $this->seedDasar();

        $res = $this->actingAs($admin)->get('/pelaut/export');

        $res->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', $res->headers->get('content-type'));
    }

    public function test_api_login_menghasilkan_token_dan_list_pelaut(): void
    {
        [$admin, $op, $wil] = $this->seedDasar();
        Pelaut::create([
            'user_id' => $op->id, 'wilayah_id' => $wil->id, 'nama_lengkap' => 'API Pelaut',
            'nik' => '9999888877776666', 'nomor_buku_pelaut' => 'BP-API', 'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L', 'alamat' => 'Jl', 'status_kerja' => 'aktif', 'status_verifikasi' => 'pending',
        ]);

        $login = $this->postJson('/api/login', ['email' => 'o@t.com', 'password' => 'password']);
        $login->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'role']]);
        $token = $login->json('token');

        $list = $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/pelaut');
        $list->assertOk()->assertJsonFragment(['nama_lengkap' => 'API Pelaut']);
    }

    public function test_api_pelaut_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/pelaut')->assertUnauthorized();
    }

    public function test_policy_operator_tidak_bisa_edit_pelaut_milik_orang_lain(): void
    {
        [$admin, $op, $wil] = $this->seedDasar();
        $opLain = User::create(['name' => 'O2', 'email' => 'o2@t.com', 'password' => 'password', 'role' => 'operator_pelaut', 'status' => 'active']);

        $pelaut = Pelaut::create([
            'user_id' => $opLain->id, 'wilayah_id' => $wil->id, 'nama_lengkap' => 'Milik OpLain',
            'nik' => '4444333322221111', 'nomor_buku_pelaut' => 'BP-X', 'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L', 'alamat' => 'Jl', 'status_kerja' => 'aktif', 'status_verifikasi' => 'pending',
        ]);

        // op mencoba edit pelaut milik opLain -> 403 dari policy.
        $this->actingAs($op)->get("/pelaut/{$pelaut->id}/edit")->assertForbidden();
        // super_admin boleh.
        $this->actingAs($admin)->get("/pelaut/{$pelaut->id}/edit")->assertOk();
    }
}
