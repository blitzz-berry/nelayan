# Sistem Manajemen Pelaut

Aplikasi web berbasis **Laravel 12** untuk mengelola data **pelaut**, wilayah, dokumen pendukung, verifikasi data, dan laporan sederhana berbasis wilayah, dengan **leveling hak akses per role**.

> Catatan: sesuai kesepakatan, modul **Petani dihapus total** — sistem ini fokus penuh pada jalur **Pelaut**.

## Fitur

- **Autentikasi & Guard**: login/logout, redirect otomatis ke dashboard sesuai role, middleware `role`.
- **Manajemen User** (Super Admin): CRUD user + set role & status.
- **CRUD Wilayah** (Super Admin) dengan proteksi hapus bila masih dipakai pelaut.
- **CRUD Pelaut** (Super Admin & Operator Pelaut): validasi lengkap (NIK 16 digit unik, nomor buku pelaut unik, tanggal lahir tidak boleh masa depan, dll) via **Form Request** terpisah.
- **Upload Dokumen** polymorphic (KTP, buku pelaut, sertifikat) — pdf/jpg/png maks 2 MB.
- **Verifikasi Data** (Verifikator & Super Admin): ubah status (`pending`, `valid`, `ditolak`, `perlu_perbaikan`); catatan wajib bila ditolak/perlu perbaikan. Verifikator **tidak bisa** mengubah data inti.
- **Dashboard per role** + **Laporan** dengan filter wilayah, status, dan periode tanggal.
- **Filter query parameter**, **pagination**, **eager loading** (anti N+1), **flash message**, **soft delete**, **audit log** (`aktivitas_logs`), halaman **403** kustom.

## Role & Hak Akses

| Role | Hak akses |
|------|-----------|
| `super_admin` | Semua modul (user, wilayah, pelaut, dokumen, verifikasi, laporan) |
| `operator_pelaut` | CRUD pelaut + upload dokumen |
| `verifikator` | Lihat data + ubah status verifikasi (bukan data inti) |
| `viewer` | Baca dashboard & laporan saja |

## Akun Login Default (password: `password`)

| Email | Role |
|-------|------|
| admin@mail.com | super_admin |
| pelaut@mail.com | operator_pelaut |
| verifikator@mail.com | verifikator |
| viewer@mail.com | viewer |

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate

# sesuaikan DB_DATABASE / DB_USERNAME / DB_PASSWORD di .env, lalu buat databasenya
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000` lalu login dengan salah satu akun default.

## Struktur Utama

- **Migrations**: `users` (+role, status), `wilayahs`, `pelauts`, `dokumens`, `aktivitas_logs`.
- **Models**: `User`, `Wilayah`, `Pelaut`, `Dokumen`, `AktivitasLog` — relasi `belongsTo`, `hasMany`, `morphMany`/`morphTo`, soft delete, scope `filter()`.
- **Middleware**: `role:` (alias di `bootstrap/app.php`).
- **Form Request**: `PelautRequest`, `WilayahRequest`.

## Contoh URL Filter

```
/pelaut?keyword=Rizki&wilayah_id=1&status_verifikasi=pending&status_kerja=aktif
/laporan?wilayah_id=1&status_verifikasi=valid&tanggal_awal=2026-01-01&tanggal_akhir=2026-12-31
```

## Fitur Bonus (Section 11 PRD)

Semua poin bonus yang relevan untuk jalur pelaut sudah diimplementasikan:

- **Form Request terpisah** — `PelautRequest`, `WilayahRequest`.
- **Soft delete** — pelaut memakai `SoftDeletes`.
- **Export Excel** — tombol *Export* di list pelaut (mengikuti filter aktif) → `maatwebsite/excel`.
- **Import Excel/CSV** — tombol *Import* (modal). Kolom heading: `nama_lengkap, nik, nomor_buku_pelaut, tanggal_lahir, jenis_kelamin, alamat, kode_wilayah, keahlian, status_kerja`. Baris invalid dilewati dengan laporan alasan.
- **Chart** — Chart.js pada dashboard Super Admin & Pimpinan.
- **Policy/Gate** — `PelautPolicy` (+ Gate `kelola-user`) dipakai lewat `$this->authorize()` di controller, berdampingan dengan middleware role.
- **Audit log** — tabel `aktivitas_logs` mencatat create/update/delete/verifikasi/upload/export/import.
- **API + token auth** — Laravel Sanctum (lihat di bawah).
- **SweetAlert2** — konfirmasi hapus & toast sukses.
- **Responsive** — Bootstrap 5.

### API (Sanctum)

```bash
# 1. Login -> dapatkan token
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -d "email=pelaut@mail.com" -d "password=password"
# { "token": "1|xxxx", "user": {...} }

# 2. List pelaut (butuh token, mendukung filter query param)
curl http://127.0.0.1:8000/api/pelaut \
  -H "Accept: application/json" -H "Authorization: Bearer 1|xxxx"

# 3. Detail
curl http://127.0.0.1:8000/api/pelaut/1 -H "Authorization: Bearer 1|xxxx"

# 4. Logout (cabut token)
curl -X POST http://127.0.0.1:8000/api/logout -H "Authorization: Bearer 1|xxxx"
```

## Testing

```bash
php artisan test
```

Test memakai SQLite in-memory (dikonfigurasi di `phpunit.xml`) sehingga tidak menyentuh database dev.
Mencakup: upload dokumen & validasi tipe file, import Excel, export xlsx, API token, dan Policy.
