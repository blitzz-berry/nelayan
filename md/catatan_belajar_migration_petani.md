# Catatan Belajar Migration Laravel: Users, Wilayahs, Petanis, Dokumens, dan Aktivitas Logs

Dokumen ini dibuat buat ngebantu memahami migration Laravel dalam bahasa manusia, bukan bahasa alien database. Fokusnya adalah membaca kode migration, memahami hubungan antar tabel, dan tahu kenapa urutan migration itu penting.

---

## 1. Apa Itu Migration?

Migration di Laravel adalah file untuk mengatur struktur database.

Bahasa gampangnya:

> Migration adalah instruksi untuk Laravel supaya bisa membuat, mengubah, atau menghapus tabel di database.

Contoh:

```php
Schema::create('petanis', function (Blueprint $table) {
    $table->id();
    $table->string('nama_lengkap');
});
```

Artinya:

> Buat tabel baru bernama `petanis`, lalu isi dengan kolom `id` dan `nama_lengkap`.

Migration biasanya punya dua function utama:

```php
public function up(): void
{
    // Perintah saat migration dijalankan
}

public function down(): void
{
    // Perintah saat migration di-rollback
}
```

Bahasa manusianya:

- `up()` = pasang perubahan ke database.
- `down()` = batalkan perubahan dari database.

Contoh:

```php
public function up(): void
{
    Schema::create('wilayahs', function (Blueprint $table) {
        $table->id();
    });
}

public function down(): void
{
    Schema::dropIfExists('wilayahs');
}
```

Artinya:

- Saat `php artisan migrate`, tabel `wilayahs` dibuat.
- Saat `php artisan migrate:rollback`, tabel `wilayahs` dihapus.

---

## 2. Tabel `users`

Biasanya Laravel sudah punya tabel `users` bawaan.

Tabel ini dipakai untuk menyimpan akun login.

Contoh isi data:

| id | name | email | password | role | status |
|---:|---|---|---|---|---|
| 1 | Admin | admin@mail.com | hashed_password | admin | active |
| 2 | Budi | budi@mail.com | hashed_password | viewer | active |

Kalau kamu menambahkan kolom `role` dan `status`, migration-nya bisa seperti ini:

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('role')->default('viewer')->after('password');
    $table->enum('status', ['active', 'inactive'])->default('active')->after('role');
});
```

Bahasa manusianya:

> Ubah tabel `users`, tambahkan kolom `role` setelah `password`, dan tambahkan kolom `status` setelah `role`.

Versi MySQL:

```sql
ALTER TABLE users
ADD COLUMN role VARCHAR(255) NOT NULL DEFAULT 'viewer' AFTER password,
ADD COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'active' AFTER role;
```

Penjelasan:

- `role` dipakai untuk membedakan hak akses user.
- `status` dipakai untuk menentukan akun aktif atau tidak.

Contoh role:

| Role | Arti |
|---|---|
| `admin` | Bisa mengelola data |
| `verifikator` | Bisa mengecek/verifikasi data |
| `viewer` | Hanya bisa melihat data |

---

## 3. Migration `wilayahs`

File:

```text
database/migrations/xxxx_create_wilayahs_table.php
```

Kode:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wilayahs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_wilayah', 20)->unique();
            $table->string('nama_wilayah', 100);
            $table->string('provinsi');
            $table->string('kabupaten_kota');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayahs');
    }
};
```

Bahasa manusianya:

> Buat tabel `wilayahs` untuk menyimpan data wilayah seperti kode wilayah, nama wilayah, provinsi, kabupaten/kota, dan status aktif/tidak aktif.

### Penjelasan Kolom `wilayahs`

| Kode Laravel | Arti |
|---|---|
| `$table->id();` | Membuat kolom `id` sebagai primary key |
| `$table->string('kode_wilayah', 20)->unique();` | Membuat kode wilayah maksimal 20 karakter dan tidak boleh sama |
| `$table->string('nama_wilayah', 100);` | Membuat nama wilayah maksimal 100 karakter |
| `$table->string('provinsi');` | Membuat kolom provinsi |
| `$table->string('kabupaten_kota');` | Membuat kolom kabupaten/kota |
| `$table->enum('status', ['active', 'inactive'])->default('active');` | Status hanya boleh `active` atau `inactive`, default-nya `active` |
| `$table->timestamps();` | Membuat kolom `created_at` dan `updated_at` |

### Versi MySQL `wilayahs`

```sql
CREATE TABLE wilayahs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_wilayah VARCHAR(20) NOT NULL UNIQUE,
    nama_wilayah VARCHAR(100) NOT NULL,
    provinsi VARCHAR(255) NOT NULL,
    kabupaten_kota VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

### Contoh Data `wilayahs`

| id | kode_wilayah | nama_wilayah | provinsi | kabupaten_kota | status |
|---:|---|---|---|---|---|
| 1 | JBR-001 | Kecamatan Cibinong | Jawa Barat | Kabupaten Bogor | active |
| 2 | JBR-002 | Kecamatan Cileungsi | Jawa Barat | Kabupaten Bogor | active |

---

## 4. Migration `petanis`

File:

```text
database/migrations/xxxx_create_petanis_table.php
```

Kode:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('petanis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $table->string('nama_lengkap');
            $table->string('nik', 16)->unique();
            $table->string('nomor_kartu_tani')->unique();
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->text('alamat');
            $table->string('komoditas_utama');
            $table->decimal('luas_lahan', 10, 2)->default(0);
            $table->enum('status_lahan', ['milik_sendiri', 'sewa', 'garapan', 'kelompok']);
            $table->enum('status_verifikasi', ['pending', 'valid', 'ditolak', 'perlu_perbaikan'])->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petanis');
    }
};
```

Bahasa manusianya:

> Buat tabel `petanis` untuk menyimpan data petani, termasuk akun user yang terhubung, wilayah petani, identitas, data lahan, status verifikasi, dan catatan verifikasi.

### Penjelasan Kolom `petanis`

| Kode Laravel | Arti |
|---|---|
| `$table->id();` | Membuat kolom `id` sebagai primary key |
| `$table->foreignId('user_id')->constrained()->cascadeOnDelete();` | Membuat relasi ke tabel `users` |
| `$table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();` | Membuat relasi ke tabel `wilayahs` |
| `$table->string('nama_lengkap');` | Nama lengkap petani |
| `$table->string('nik', 16)->unique();` | NIK maksimal 16 karakter dan tidak boleh sama |
| `$table->string('nomor_kartu_tani')->unique();` | Nomor kartu tani dan tidak boleh sama |
| `$table->date('tanggal_lahir');` | Tanggal lahir petani |
| `$table->enum('jenis_kelamin', ['L', 'P']);` | Jenis kelamin hanya boleh `L` atau `P` |
| `$table->text('alamat');` | Alamat lengkap petani |
| `$table->string('komoditas_utama');` | Komoditas utama yang ditanam |
| `$table->decimal('luas_lahan', 10, 2)->default(0);` | Luas lahan dengan 2 angka di belakang koma |
| `$table->enum('status_lahan', ['milik_sendiri', 'sewa', 'garapan', 'kelompok']);` | Status kepemilikan/pengelolaan lahan |
| `$table->enum('status_verifikasi', ['pending', 'valid', 'ditolak', 'perlu_perbaikan'])->default('pending');` | Status verifikasi data petani |
| `$table->text('catatan_verifikasi')->nullable();` | Catatan verifikasi, boleh kosong |
| `$table->softDeletes();` | Menambahkan kolom `deleted_at` untuk soft delete |
| `$table->timestamps();` | Membuat kolom `created_at` dan `updated_at` |

### Penjelasan Foreign Key `user_id`

```php
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
```

Karena namanya `user_id`, Laravel otomatis menghubungkannya ke:

```text
users.id
```

Bahasa manusianya:

> Setiap data petani harus punya akun user. Kalau akun user dihapus, data petaninya ikut dihapus.

Versi MySQL:

```sql
user_id BIGINT UNSIGNED NOT NULL,
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
```

### Penjelasan Foreign Key `wilayah_id`

```php
$table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
```

Bahasa manusianya:

> Setiap petani harus terhubung ke satu wilayah. Wilayah tidak boleh dihapus kalau masih dipakai oleh data petani.

Versi MySQL:

```sql
wilayah_id BIGINT UNSIGNED NOT NULL,
FOREIGN KEY (wilayah_id) REFERENCES wilayahs(id) ON DELETE RESTRICT
```

### Versi MySQL `petanis`

```sql
CREATE TABLE petanis (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,
    wilayah_id BIGINT UNSIGNED NOT NULL,

    nama_lengkap VARCHAR(255) NOT NULL,
    nik VARCHAR(16) NOT NULL UNIQUE,
    nomor_kartu_tani VARCHAR(255) NOT NULL UNIQUE,
    tanggal_lahir DATE NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    alamat TEXT NOT NULL,
    komoditas_utama VARCHAR(255) NOT NULL,
    luas_lahan DECIMAL(10, 2) NOT NULL DEFAULT 0,
    status_lahan ENUM('milik_sendiri', 'sewa', 'garapan', 'kelompok') NOT NULL,
    status_verifikasi ENUM('pending', 'valid', 'ditolak', 'perlu_perbaikan') NOT NULL DEFAULT 'pending',
    catatan_verifikasi TEXT NULL,

    deleted_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT petanis_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT petanis_wilayah_id_foreign
        FOREIGN KEY (wilayah_id) REFERENCES wilayahs(id)
        ON DELETE RESTRICT
);
```

---

## 5. Kenapa `wilayahs` Harus Dimigrate Dulu?

Karena tabel `petanis` punya kolom ini:

```php
$table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
```

Artinya:

> Tabel `petanis` membutuhkan tabel `wilayahs`.

Kalau `petanis` dibuat duluan, MySQL akan error karena tabel `wilayahs` belum ada.

Analogi gampang:

- `wilayahs` adalah daftar wilayah resmi.
- `petanis` menyimpan petani yang menunjuk ke salah satu wilayah.

Kalau daftar wilayah belum ada, data petani tidak tahu wilayah ID 1 itu wilayah apa.

Urutan yang benar:

```text
1. users
2. wilayahs
3. petanis
```

Kenapa `users` juga harus duluan?

Karena `petanis` punya:

```php
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
```

Artinya `petanis.user_id` menunjuk ke `users.id`.

Jadi tabel `users` harus sudah ada sebelum `petanis` dibuat.

---

## 6. Migration `dokumens`

File:

```text
database/migrations/xxxx_create_dokumens_table.php
```

Kode:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dokumens', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->string('jenis_dokumen');
            $table->string('nama_file');
            $table->string('path_file');
            $table->enum('status_dokumen', ['uploaded', 'valid', 'ditolak'])->default('uploaded');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumens');
    }
};
```

Bahasa manusianya:

> Buat tabel `dokumens` untuk menyimpan data file yang di-upload, misalnya KTP, kartu tani, surat lahan, atau dokumen lainnya.

### Penjelasan Kolom `dokumens`

| Kode Laravel | Arti |
|---|---|
| `$table->id();` | Membuat kolom `id` sebagai primary key |
| `$table->morphs('documentable');` | Membuat kolom polymorphic untuk pemilik dokumen |
| `$table->string('jenis_dokumen');` | Jenis dokumen, misalnya KTP atau kartu tani |
| `$table->string('nama_file');` | Nama file |
| `$table->string('path_file');` | Lokasi file disimpan |
| `$table->enum('status_dokumen', ['uploaded', 'valid', 'ditolak'])->default('uploaded');` | Status dokumen, default-nya `uploaded` |
| `$table->timestamps();` | Membuat `created_at` dan `updated_at` |

---

## 7. Apa Itu `morphs('documentable')`?

Kode:

```php
$table->morphs('documentable');
```

Akan otomatis membuat 2 kolom:

```text
documentable_id
documentable_type
```

Bahasa manusianya:

> Dokumen ini bisa dimiliki oleh banyak jenis data/model, bukan cuma petani.

Contoh:

| id | documentable_id | documentable_type | jenis_dokumen |
|---:|---:|---|---|
| 1 | 10 | App\Models\Petani | KTP |
| 2 | 10 | App\Models\Petani | Kartu Tani |
| 3 | 5 | App\Models\User | Foto Profil |

Artinya:

- Dokumen 1 adalah dokumen milik Petani ID 10.
- Dokumen 2 juga milik Petani ID 10.
- Dokumen 3 adalah dokumen milik User ID 5.

Kenapa pakai morph?

Karena lebih fleksibel.

Kalau cuma mau dokumen untuk petani, bisa pakai:

```php
$table->foreignId('petani_id')->constrained('petanis')->cascadeOnDelete();
```

Tapi kalau pakai morph, satu tabel `dokumens` bisa dipakai untuk banyak model.

Contoh kemungkinan pemilik dokumen:

```text
Petani
User
KelompokTani
Wilayah
```

Jadi kamu tidak perlu bikin tabel seperti:

```text
dokumen_petanis
dokumen_users
dokumen_kelompok_tanis
```

Satu tabel `dokumens` cukup. Akhirnya ada sedikit efisiensi di dunia ini, syukurlah.

### Versi MySQL `dokumens`

```sql
CREATE TABLE dokumens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    documentable_id BIGINT UNSIGNED NOT NULL,
    documentable_type VARCHAR(255) NOT NULL,

    jenis_dokumen VARCHAR(255) NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    path_file VARCHAR(255) NOT NULL,
    status_dokumen ENUM('uploaded', 'valid', 'ditolak') NOT NULL DEFAULT 'uploaded',

    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    INDEX dokumens_documentable_type_documentable_id_index
        (documentable_type, documentable_id)
);
```

---

## 8. Migration `aktivitas_logs`

Kode:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('aktivitas_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aktivitas');
            $table->string('modul');
            $table->unsignedBigInteger('data_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas_logs');
    }
};
```

Bahasa manusianya:

> Buat tabel `aktivitas_logs` untuk menyimpan riwayat aktivitas user di aplikasi.

Contoh aktivitas:

```text
Admin membuat data petani
Admin mengubah status verifikasi
User upload dokumen KTP
Admin menghapus data wilayah
```

### Penjelasan Kolom `aktivitas_logs`

| Kode Laravel | Arti |
|---|---|
| `$table->id();` | Membuat kolom `id` sebagai primary key |
| `$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();` | Relasi ke `users.id`, boleh kosong, kalau user dihapus maka `user_id` jadi NULL |
| `$table->string('aktivitas');` | Nama/deskripsi aktivitas |
| `$table->string('modul');` | Nama modul, misalnya petani, wilayah, dokumen |
| `$table->unsignedBigInteger('data_id')->nullable();` | ID data yang terkena aktivitas, boleh kosong |
| `$table->string('ip_address')->nullable();` | IP address user, boleh kosong |
| `$table->timestamps();` | Membuat `created_at` dan `updated_at` |

---

## 9. Penjelasan `nullOnDelete()`

Kode:

```php
$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
```

Bahasa manusianya:

> Log aktivitas tetap disimpan meskipun user dihapus. Tapi kolom `user_id` akan jadi NULL.

Contoh sebelum user dihapus:

| id | user_id | aktivitas |
|---:|---:|---|
| 1 | 3 | Membuat data petani |

Setelah user ID 3 dihapus:

| id | user_id | aktivitas |
|---:|---|---|
| 1 | NULL | Membuat data petani |

Kenapa tidak pakai `cascadeOnDelete()`?

Karena kalau log ikut dihapus, admin kehilangan riwayat aktivitas.

Untuk log, biasanya lebih aman pakai:

```php
nullOnDelete()
```

Biar jejak aktivitas tetap ada.

---

## 10. Perbedaan `cascadeOnDelete`, `restrictOnDelete`, dan `nullOnDelete`

| Perintah | Arti | Contoh Penggunaan |
|---|---|---|
| `cascadeOnDelete()` | Kalau data induk dihapus, data anak ikut dihapus | Kalau `users` dihapus, `petanis` ikut terhapus |
| `restrictOnDelete()` | Data induk tidak boleh dihapus kalau masih dipakai | Wilayah tidak boleh dihapus kalau masih ada petani |
| `nullOnDelete()` | Data anak tetap ada, tapi foreign key jadi NULL | Log tetap ada walaupun user dihapus |

Contoh gampang:

```php
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
```

Artinya:

> Kalau user dihapus, data terkait ikut dihapus.

```php
$table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
```

Artinya:

> Wilayah tidak boleh dihapus kalau masih dipakai petani.

```php
$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
```

Artinya:

> Kalau user dihapus, log tetap ada, tapi `user_id` jadi NULL.

---

## 11. Versi MySQL `aktivitas_logs`

```sql
CREATE TABLE aktivitas_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NULL,

    aktivitas VARCHAR(255) NOT NULL,
    modul VARCHAR(255) NOT NULL,
    data_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(255) NULL,

    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT aktivitas_logs_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
);
```

---

## 12. Urutan Migration yang Benar

Urutan aman:

```text
1. create_users_table
2. create_wilayahs_table
3. create_petanis_table
4. create_dokumens_table
5. create_aktivitas_logs_table
```

Kenapa begitu?

Karena:

```text
petanis.user_id    -> users.id
petanis.wilayah_id -> wilayahs.id
aktivitas_logs.user_id -> users.id
```

Jadi:

- `users` harus ada sebelum `petanis`.
- `wilayahs` harus ada sebelum `petanis`.
- `users` harus ada sebelum `aktivitas_logs`.
- `dokumens` fleksibel karena pakai morph, tapi secara logika lebih rapi dibuat setelah tabel utama.

---

## 13. Relasi Antar Tabel

Gambaran relasi:

```text
users
  id
  name
  email
   |
   | 1 user bisa punya data petani
   v
petanis
  id
  user_id
  wilayah_id
  nama_lengkap
   ^
   |
   | banyak petani bisa berada di 1 wilayah
   |
wilayahs
  id
  nama_wilayah
```

Dokumen:

```text
petanis
  id
   |
   | punya banyak dokumen
   v
dokumens
  documentable_id
  documentable_type
  jenis_dokumen
```

Log aktivitas:

```text
users
  id
   |
   | melakukan aktivitas
   v
aktivitas_logs
  user_id
  aktivitas
  modul
  data_id
```

---

## 14. Contoh Alur Aplikasi Petani

Misalnya ada petani bernama Budi daftar aplikasi.

### Langkah 1: Data akun masuk ke `users`

| id | name | email | role | status |
|---:|---|---|---|---|
| 1 | Budi | budi@mail.com | viewer | active |

### Langkah 2: Data wilayah sudah tersedia di `wilayahs`

| id | nama_wilayah | provinsi | kabupaten_kota |
|---:|---|---|---|
| 1 | Kecamatan Cibinong | Jawa Barat | Kabupaten Bogor |

### Langkah 3: Data petani masuk ke `petanis`

| id | user_id | wilayah_id | nama_lengkap | nik | status_verifikasi |
|---:|---:|---:|---|---|---|
| 1 | 1 | 1 | Budi Santoso | 3201010101010001 | pending |

Artinya:

> Budi Santoso adalah petani yang terhubung ke user ID 1 dan wilayah ID 1.

### Langkah 4: Budi upload dokumen ke `dokumens`

| id | documentable_id | documentable_type | jenis_dokumen | status_dokumen |
|---:|---:|---|---|---|
| 1 | 1 | App\Models\Petani | KTP | uploaded |
| 2 | 1 | App\Models\Petani | Kartu Tani | uploaded |

Artinya:

> Petani ID 1 punya dokumen KTP dan Kartu Tani.

### Langkah 5: Sistem mencatat aktivitas ke `aktivitas_logs`

| id | user_id | aktivitas | modul | data_id |
|---:|---:|---|---|---:|
| 1 | 1 | Upload dokumen KTP | dokumen | 1 |
| 2 | 1 | Membuat data petani | petani | 1 |

Artinya:

> User ID 1 melakukan upload dokumen dan membuat data petani.

---

## 15. Cheat Sheet Cepat

### `Schema::create`

```php
Schema::create('nama_tabel', function (Blueprint $table) {
    // kolom
});
```

Artinya:

> Buat tabel baru.

### `Schema::table`

```php
Schema::table('users', function (Blueprint $table) {
    // tambah/ubah/hapus kolom
});
```

Artinya:

> Ubah tabel yang sudah ada.

### `$table->id()`

Artinya:

> Buat kolom `id` auto increment sebagai primary key.

### `$table->string('nama')`

Artinya:

> Buat kolom teks pendek.

### `$table->text('alamat')`

Artinya:

> Buat kolom teks panjang.

### `$table->date('tanggal_lahir')`

Artinya:

> Buat kolom tanggal.

### `$table->enum('status', ['active', 'inactive'])`

Artinya:

> Kolom hanya boleh diisi pilihan tertentu.

### `$table->decimal('luas_lahan', 10, 2)`

Artinya:

> Kolom angka desimal, total 10 digit, 2 digit di belakang koma.

### `$table->timestamps()`

Artinya:

> Buat kolom `created_at` dan `updated_at`.

### `$table->softDeletes()`

Artinya:

> Buat kolom `deleted_at`, agar data bisa dihapus secara soft delete.

### `$table->foreignId('user_id')->constrained()`

Artinya:

> Buat foreign key ke tabel `users`.

### `$table->foreignId('wilayah_id')->constrained('wilayahs')`

Artinya:

> Buat foreign key ke tabel `wilayahs`.

### `$table->morphs('documentable')`

Artinya:

> Buat kolom polymorphic: `documentable_id` dan `documentable_type`.

---

## 16. Pertanyaan yang Mungkin Ditanya Penguji

### 1. Kenapa tabel `wilayahs` dibuat sebelum `petanis`?

Jawaban:

> Karena tabel `petanis` punya foreign key `wilayah_id` yang mengarah ke `wilayahs.id`, jadi tabel `wilayahs` harus ada dulu.

### 2. Apa fungsi `foreignId('user_id')->constrained()`?

Jawaban:

> Untuk membuat kolom `user_id` dan menghubungkannya ke tabel `users`, kolom `id`.

### 3. Apa bedanya `cascadeOnDelete()` dan `restrictOnDelete()`?

Jawaban:

> `cascadeOnDelete()` membuat data anak ikut terhapus kalau data induk dihapus. `restrictOnDelete()` mencegah data induk dihapus kalau masih dipakai data anak.

### 4. Kenapa log pakai `nullOnDelete()`?

Jawaban:

> Karena log aktivitas harus tetap tersimpan walaupun user dihapus. Jadi `user_id` cukup dijadikan NULL.

### 5. Apa fungsi `morphs('documentable')`?

Jawaban:

> Untuk membuat relasi polymorphic, sehingga dokumen bisa dimiliki oleh banyak model, misalnya Petani, User, atau model lain.

### 6. Kenapa `catatan_verifikasi` nullable?

Jawaban:

> Karena catatan verifikasi tidak selalu ada. Misalnya data masih pending atau langsung valid, catatan bisa dikosongkan.

### 7. Apa fungsi `softDeletes()`?

Jawaban:

> Agar data tidak benar-benar hilang saat dihapus. Laravel hanya mengisi kolom `deleted_at`.

### 8. Apa fungsi `unique()` pada NIK dan nomor kartu tani?

Jawaban:

> Untuk memastikan tidak ada dua petani dengan NIK atau nomor kartu tani yang sama.

---

## 17. Kesimpulan Utama

Struktur database ini punya beberapa bagian penting:

1. `users` menyimpan akun login.
2. `wilayahs` menyimpan master data wilayah.
3. `petanis` menyimpan data utama petani.
4. `dokumens` menyimpan file/dokumen yang di-upload.
5. `aktivitas_logs` menyimpan riwayat aktivitas user.

Urutan migration penting karena ada foreign key.

Yang wajib diingat:

```text
users dan wilayahs harus ada sebelum petanis.
users harus ada sebelum aktivitas_logs.
dokumens fleksibel karena morph, tapi rapi kalau dibuat setelah petanis.
```

Kalau ditanya penguji, fokus jawab dengan pola ini:

```text
Tabel ini dibuat untuk apa?
Kolom ini fungsinya apa?
Relasinya ke tabel mana?
Kenapa urutannya seperti itu?
Apa efek kalau data induk dihapus?
```

Kalau kamu bisa jawab lima hal itu, migration ini sudah kebaca. Database belum tentu bangga, tapi setidaknya tidak ngamuk.
