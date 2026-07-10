# Sistem Manajemen Pelaut

Sistem Manajemen Pelaut adalah aplikasi web berbasis **Laravel 12** untuk
mengelola data pelaut, wilayah, dokumen pendukung, proses verifikasi, laporan,
import/export Excel, dan API berbasis token.

Aplikasi ini menerapkan kontrol akses berbasis role, validasi data menggunakan
Form Request, audit log aktivitas, soft delete untuk data pelaut, serta
autentikasi API menggunakan Laravel Sanctum.

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Role dan Hak Akses](#role-dan-hak-akses)
- [Teknologi](#teknologi)
- [Instalasi Lokal](#instalasi-lokal)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Struktur Aplikasi](#struktur-aplikasi)
- [Relasi Data](#relasi-data)
- [API](#api)
- [Testing](#testing)
- [Production Checklist](#production-checklist)
- [Akun Default](#akun-default)

---

## Fitur Utama

- Autentikasi web: login, logout, session, remember me, validasi akun aktif.
- Redirect dashboard otomatis berdasarkan role user.
- Pembatasan akses route menggunakan middleware `auth` dan `role`.
- Manajemen user oleh Super Admin.
- Manajemen wilayah oleh Super Admin.
- Manajemen data pelaut oleh Super Admin dan Operator Pelaut.
- Validasi data pelaut menggunakan `PelautRequest`.
- Upload dan hapus dokumen pelaut menggunakan relasi polymorphic.
- Verifikasi data pelaut oleh Verifikator dan Super Admin.
- Laporan data pelaut dengan filter wilayah, status verifikasi, dan periode tanggal.
- Dashboard per role dengan ringkasan statistik.
- Grafik dinamis menggunakan Chart.js berdasarkan data database.
- Import Excel/CSV data pelaut.
- Export Excel data pelaut mengikuti filter aktif.
- API dengan autentikasi token Laravel Sanctum.
- Policy dan Gate untuk otorisasi aksi data.
- Audit log aktivitas penting.
- Soft delete untuk data pelaut.
- Pagination, eager loading, flash message, dan halaman 403 kustom.

---

## Role dan Hak Akses

| Role | Hak akses |
|---|---|
| `super_admin` | Mengelola semua modul: user, wilayah, pelaut, dokumen, verifikasi, dan laporan |
| `operator_pelaut` | Mengelola data pelaut, dokumen pelaut, import, dan export |
| `verifikator` | Melihat data pelaut dan mengubah status verifikasi |
| `viewer` | Melihat dashboard laporan dan laporan detail |

Aturan tambahan dari `PelautPolicy`:

- `super_admin` dapat mengubah dan menghapus semua data pelaut.
- `operator_pelaut` hanya dapat mengubah dan menghapus data pelaut miliknya sendiri.
- `verifikator` hanya dapat mengubah `status_verifikasi` dan `catatan_verifikasi`.
- `viewer` hanya memiliki akses baca untuk laporan.

---

## Teknologi

- PHP 8.2+
- Laravel 12
- Laravel Sanctum
- Maatwebsite Excel
- Bootstrap 5
- Chart.js
- SweetAlert2
- Vite
- PHPUnit
- MySQL/MariaDB

---

## Instalasi Lokal

### PowerShell

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### CMD

```cmd
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Aplikasi dapat diakses melalui:

```text
http://127.0.0.1:8000
```

---

## Konfigurasi Environment

Sesuaikan konfigurasi database pada file `.env`.

Contoh konfigurasi lokal:

```env
APP_NAME="Sistem Pelaut"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=test_nelayan
DB_USERNAME=root
DB_PASSWORD=
```

Untuk production, pastikan:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-production.com
```

Jangan commit file `.env` ke repository.

---

## Struktur Aplikasi

| Bagian | Lokasi |
|---|---|
| Route web | `routes/web.php` |
| Route API | `routes/api.php` |
| Controller web | `app/Http/Controllers` |
| Controller API | `app/Http/Controllers/Api` |
| Middleware role | `app/Http/Middleware/RoleMiddleware.php` |
| Form Request | `app/Http/Requests` |
| Model | `app/Models` |
| Policy | `app/Policies/PelautPolicy.php` |
| Provider authorization | `app/Providers/AppServiceProvider.php` |
| View Blade | `resources/views` |
| Migration | `database/migrations` |
| Seeder | `database/seeders` |
| Import Excel | `app/Imports/PelautImport.php` |
| Export Excel | `app/Exports/PelautExport.php` |
| Test | `tests` |

---

## Relasi Data

```text
User
  hasMany Pelaut
  hasMany AktivitasLog

Wilayah
  hasMany Pelaut

Pelaut
  belongsTo User
  belongsTo Wilayah
  morphMany Dokumen

Dokumen
  morphTo documentable

AktivitasLog
  belongsTo User
```

Dokumen menggunakan relasi polymorphic melalui kolom:

```text
documentable_id
documentable_type
```

Dengan struktur ini, tabel `dokumens` dapat digunakan untuk menyimpan dokumen
pelaut dan tetap fleksibel jika ingin digunakan oleh model lain di masa depan.

---

## Status Data

### Status User

Kolom:

```text
users.status
```

Nilai:

```text
active
inactive
```

User hanya dapat login jika statusnya `active`.

### Status Verifikasi Pelaut

Kolom:

```text
pelauts.status_verifikasi
```

Nilai:

```text
pending
valid
ditolak
perlu_perbaikan
```

Jika status diubah menjadi `ditolak` atau `perlu_perbaikan`, catatan verifikasi
wajib diisi.

---

## Soft Delete

Soft delete diterapkan pada model `Pelaut`.

File terkait:

- `app/Models/Pelaut.php`
- `database/migrations/2026_07_08_000003_create_pelauts_table.php`
- `app/Http/Controllers/PelautController.php`

Saat data pelaut dihapus, data tetap berada di tabel `pelauts` dan kolom
`deleted_at` akan terisi. Query normal tidak menampilkan data yang sudah
terhapus secara soft delete.

Wilayah dan dokumen tidak menggunakan soft delete.

---

## Filter Data

Contoh filter daftar pelaut:

```text
/pelaut?keyword=Rizki&wilayah_id=1&status_verifikasi=pending&status_kerja=aktif
```

Contoh filter laporan:

```text
/laporan?wilayah_id=1&status_verifikasi=valid&tanggal_awal=2026-01-01&tanggal_akhir=2026-12-31
```

---

## API

API menggunakan Laravel Sanctum dengan Bearer token.

### Login

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -d "email=pelaut@mail.com" \
  -d "password=password"
```

Contoh response:

```json
{
  "message": "Login berhasil.",
  "user": {
    "id": 2,
    "name": "Operator Pelaut",
    "role": "operator_pelaut"
  },
  "token": "1|example-token"
}
```

### List Pelaut

```bash
curl http://127.0.0.1:8000/api/pelaut \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|example-token"
```

### Detail Pelaut

```bash
curl http://127.0.0.1:8000/api/pelaut/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|example-token"
```

### Logout

```bash
curl -X POST http://127.0.0.1:8000/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|example-token"
```

Endpoint publik:

- `POST /api/login`

Endpoint yang membutuhkan token:

- `GET /api/user`
- `POST /api/logout`
- `GET /api/pelaut`
- `GET /api/pelaut/{pelaut}`

---

## Testing

Jalankan test:

```bash
php artisan test
```

Konfigurasi test menggunakan SQLite in-memory pada `phpunit.xml`, sehingga test
tidak menggunakan database development.

Area yang diuji:

- upload dokumen,
- validasi tipe file dokumen,
- import Excel,
- export Excel,
- API token,
- policy.

---

## Production Checklist

Sebelum deploy production, pastikan:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL` sesuai domain production
- database production sudah dibuat
- `.env` production tidak masuk repository
- `php artisan key:generate` sudah dijalankan
- `php artisan migrate --force` dijalankan saat deploy
- `php artisan storage:link` sudah dijalankan
- permission folder `storage` dan `bootstrap/cache` sudah benar
- SSL/HTTPS aktif
- backup database tersedia
- akun default diganti atau dinonaktifkan setelah setup awal
- konfigurasi mail, queue, dan log disesuaikan dengan environment production

Perintah optimasi production:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Untuk membersihkan cache:

```bash
php artisan optimize:clear
```

---

## Akun Default

Password default:

```text
password
```

| Email | Role |
|---|---|
| `admin@mail.com` | `super_admin` |
| `pelaut@mail.com` | `operator_pelaut` |
| `verifikator@mail.com` | `verifikator` |
| `viewer@mail.com` | `viewer` |

Untuk production, ubah password default atau nonaktifkan akun default setelah
setup awal selesai.

---

## Dokumentasi Tambahan

Catatan teknis tersedia di folder `md/`, terutama:

- `md/note2.md`: roadmap bedah codebase dan jawaban pertanyaan.
- `md/note3.md`: penjelasan detail logic codebase dan relationship Laravel.

---

## Referensi Laravel 12

- Eloquent Relationships: `https://laravel.com/docs/12.x/eloquent-relationships`
- Eloquent Model: `https://laravel.com/docs/12.x/eloquent`
- Validation: `https://laravel.com/docs/12.x/validation`
- Authorization: `https://laravel.com/docs/12.x/authorization`
- Sanctum: `https://laravel.com/docs/12.x/sanctum`
