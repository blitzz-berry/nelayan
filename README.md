# Sistem Manajemen Pelaut

Aplikasi web berbasis **Laravel 12** untuk mengelola data pelaut, wilayah,
dokumen pendukung, verifikasi data, laporan, import/export Excel, dan API
berbasis token.

## Fitur

- Login/logout dan redirect dashboard berdasarkan role.
- Manajemen user, wilayah, dan data pelaut.
- Upload dokumen pelaut (`pdf`, `jpg`, `jpeg`, `png`, maksimal 2 MB).
- Verifikasi data pelaut dengan status `pending`, `valid`, `ditolak`, dan `perlu_perbaikan`.
- Laporan dan dashboard statistik berbasis data database.
- Import/export Excel untuk data pelaut.
- API dengan autentikasi Laravel Sanctum.
- Audit log aktivitas.
- Soft delete untuk data pelaut.

## Role

| Role | Akses |
|---|---|
| `super_admin` | Mengelola semua modul |
| `operator_pelaut` | Mengelola data pelaut dan dokumen |
| `verifikator` | Melihat data dan melakukan verifikasi |
| `viewer` | Melihat dashboard laporan dan laporan detail |

## Tech Stack

- PHP 8.2+
- Laravel 12
- Laravel Sanctum
- Maatwebsite Excel
- Bootstrap 5
- Chart.js
- MySQL/MariaDB
- PHPUnit

## Instalasi

Sesuaikan konfigurasi database di `.env`, lalu jalankan:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Contoh konfigurasi database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=test_nelayan
DB_USERNAME=root
DB_PASSWORD=
```

Akses aplikasi:

```text
http://127.0.0.1:8000
```

## Akun Demo

Password semua akun demo:

```text
password
```

| Email | Role |
|---|---|
| `admin@mail.com` | `super_admin` |
| `pelaut@mail.com` | `operator_pelaut` |
| `verifikator@mail.com` | `verifikator` |
| `viewer@mail.com` | `viewer` |

## API

Login untuk mendapatkan token:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -d "email=pelaut@mail.com" \
  -d "password=password"
```

Gunakan token pada endpoint protected:

```bash
curl http://127.0.0.1:8000/api/pelaut \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN"
```

Endpoint utama:

- `POST /api/login`
- `POST /api/logout`
- `GET /api/user`
- `GET /api/pelaut`
- `GET /api/pelaut/{pelaut}`

## Testing

```bash
php artisan test
```

## Production Note

Sebelum deploy production:

- set `APP_ENV=production`
- set `APP_DEBUG=false`
- gunakan database production
- jalankan `php artisan migrate --force`
- pastikan `.env` tidak masuk repository
- ganti atau nonaktifkan akun demo

