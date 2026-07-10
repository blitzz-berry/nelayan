# Roadmap Bedah Codebase Sistem Manajemen Pelaut

Dokumen ini adalah roadmap untuk membedah seluruh codebase repo ini secara bertahap.
Tujuannya bukan langsung hafal semua file, tapi paham alur aplikasi dari pintu masuk
sampai data tersimpan, diverifikasi, dilaporkan, dan diakses lewat API.

Project ini adalah aplikasi Laravel 12 untuk manajemen data pelaut.
Fitur utamanya:

- login dan logout
- pembagian akses berdasarkan role
- CRUD user
- CRUD wilayah
- CRUD pelaut
- upload dan hapus dokumen pelaut
- verifikasi data pelaut
- laporan
- import dan export Excel
- API dengan token Sanctum
- audit log aktivitas

Role yang dipakai:

- `super_admin`: bisa akses hampir semua fitur
- `operator_pelaut`: mengelola data pelaut dan dokumen
- `verifikator`: mengecek dan mengubah status verifikasi
- `viewer`: melihat laporan

---

## Tahap 1 - Pahami Gambaran Besar Aplikasi

Target tahap ini:

- tahu aplikasi ini untuk apa
- tahu role apa saja yang ada
- tahu fitur utama dibagi ke file mana

File yang dibaca:

- `README.md`
- `composer.json`
- `.env.example`

Yang perlu dipahami:

- `README.md` menjelaskan fitur dan akun default.
- `composer.json` menjelaskan package yang dipakai.
- `.env.example` menjelaskan konfigurasi dasar aplikasi.

Pertanyaan yang harus bisa dijawab:

- Aplikasi ini mengelola data apa?

  Jawaban:
  Aplikasi ini mengelola data pelaut. Data utamanya adalah identitas pelaut,
  wilayah, dokumen pendukung, status kerja, status verifikasi, laporan, user,
  dan audit log aktivitas.

  Resource file:

  - `README.md`
  - `app/Models/Pelaut.php`
  - `database/migrations/2026_07_08_000003_create_pelauts_table.php`
- Role apa saja yang tersedia?

  Jawaban:
  Role yang tersedia adalah `super_admin`, `operator_pelaut`, `verifikator`,
  dan `viewer`.

  Resource file:

  - `README.md`
  - `app/Models/User.php`
  - `database/migrations/2026_07_08_000001_add_role_status_to_users_table.php`
  - `database/seeders/UserSeeder.php`
- Package tambahan apa yang dipakai selain Laravel?

  Jawaban:
  Package utama tambahan adalah `laravel/sanctum` untuk API token dan
  `maatwebsite/excel` untuk import/export Excel. Package development yang
  dipakai antara lain PHPUnit, Faker, Laravel Pint, Laravel Pail, Sail, Mockery,
  dan Collision.

  Resource file:

  - `composer.json`
- Database default diarahkan ke mana?

  Jawaban:
  Konfigurasi default di `.env.example` memakai MySQL dengan host `127.0.0.1`,
  port `3306`, nama database `test_nelayan`, username `root`, dan password kosong.

  Resource file:

  - `.env.example`

---

## Tahap 2 - Pahami Route atau Pintu Masuk Aplikasi

Target tahap ini:

- tahu URL apa saja yang tersedia
- tahu URL masuk ke controller mana
- tahu route mana yang butuh login dan role tertentu

File yang dibaca:

- `routes/web.php`
- `routes/api.php`
- `routes/console.php`

Urutan baca:

1. Baca `routes/web.php`.
2. Catat semua URL halaman web.
3. Baca `routes/api.php`.
4. Catat endpoint API.
5. Baca `routes/console.php`.

Yang perlu dipahami:

- `web.php` dipakai untuk halaman browser.
- `api.php` dipakai untuk API yang biasanya mengembalikan JSON.
- `console.php` dipakai untuk command terminal Artisan.
- `middleware('auth')` berarti user harus login.
- `role:...` berarti hanya role tertentu yang boleh masuk.
- `Route::resource()` otomatis membuat route CRUD.

Pertanyaan yang harus bisa dijawab:

- Kalau user buka `/`, diarahkan ke mana?

  Jawaban:
  Kalau user sudah login, `/` akan redirect ke dashboard sesuai role user.
  Kalau belum login, user diarahkan ke halaman login.

  Resource file:

  - `routes/web.php`
  - `app/Models/User.php`
- Apa beda `GET /login` dan `POST /login`?

  Jawaban:
  `GET /login` menampilkan form login. `POST /login` memproses email dan password
  yang dikirim dari form, lalu membuat session login jika data valid.

  Resource file:

  - `routes/web.php`
  - `app/Http/Controllers/Auth/LoginController.php`
  - `resources/views/auth/login.blade.php`
- Siapa yang boleh membuka `/admin/dashboard`?

  Jawaban:
  Hanya user yang sudah login dan memiliki role `super_admin`.

  Resource file:

  - `routes/web.php`
  - `app/Http/Middleware/RoleMiddleware.php`
- Endpoint API apa saja yang membutuhkan token?

  Jawaban:
  Endpoint yang berada di dalam middleware `auth:sanctum` membutuhkan token:
  `GET /api/user`, `POST /api/logout`, `GET /api/pelaut`, dan
  `GET /api/pelaut/{pelaut}`. Endpoint `POST /api/login` tidak membutuhkan token
  karena dipakai untuk mendapatkan token.

  Resource file:

  - `routes/api.php`
  - `app/Http/Controllers/Api/AuthController.php`
  - `app/Http/Controllers/Api/PelautApiController.php`

---

## Tahap 3 - Pahami Login, Logout, dan Redirect Dashboard

Target tahap ini:

- tahu proses login berjalan dari form sampai session dibuat
- tahu setelah login user diarahkan ke dashboard mana
- tahu logout menghapus session/token apa

File yang dibaca:

- `app/Http/Controllers/Auth/LoginController.php`
- `app/Models/User.php`
- `resources/views/auth/login.blade.php`
- `app/Http/Middleware/RoleMiddleware.php`

Alur yang dibedah:

1. User membuka `/login`.
2. Laravel menjalankan `showLoginForm()`.
3. User mengirim email dan password.
4. Laravel menjalankan `login()`.
5. Jika benar, user diarahkan ke dashboard sesuai role.
6. Jika salah, user dikembalikan ke login.
7. Saat logout, session login dihapus.

Yang perlu dipahami:

- validasi input login
- pengecekan email dan password
- method `dashboardRoute()` pada model `User`
- middleware role untuk membatasi halaman

Pertanyaan yang harus bisa dijawab:

- Dari mana aplikasi tahu user role apa?

  Jawaban:
  Role user disimpan di kolom `role` pada tabel `users`. Model `User` membaca
  kolom ini dan menyediakan helper seperti `hasRole()` untuk mengecek role.

  Resource file:

  - `app/Models/User.php`
  - `database/migrations/2026_07_08_000001_add_role_status_to_users_table.php`
- Kenapa setiap role bisa masuk dashboard berbeda?

  Jawaban:
  Karena model `User` punya method `dashboardRoute()` yang menentukan nama route
  dashboard berdasarkan role. Setelah login berhasil, controller mengarahkan user
  ke route yang dikembalikan method tersebut.

  Resource file:

  - `app/Models/User.php`
  - `app/Http/Controllers/Auth/LoginController.php`
  - `routes/web.php`
- Apa yang terjadi kalau user belum login membuka halaman protected?

  Jawaban:
  Middleware `auth` akan menolak akses dan mengarahkan user ke halaman login.

  Resource file:

  - `routes/web.php`
  - `app/Http/Middleware/RoleMiddleware.php`
- Apa yang terjadi kalau role tidak cocok?

  Jawaban:
  Middleware `role` akan menghentikan akses dan menghasilkan response forbidden
  atau halaman error 403.

  Resource file:

  - `app/Http/Middleware/RoleMiddleware.php`
  - `resources/views/errors/403.blade.php`

---

## Tahap 4 - Pahami Database dan Struktur Tabel

Target tahap ini:

- tahu tabel apa saja yang dibuat
- tahu kolom penting di setiap tabel
- tahu hubungan antar tabel

File yang dibaca:

- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/2026_07_08_000001_add_role_status_to_users_table.php`
- `database/migrations/2026_07_08_000002_create_wilayahs_table.php`
- `database/migrations/2026_07_08_000003_create_pelauts_table.php`
- `database/migrations/2026_07_08_000005_create_dokumens_table.php`
- `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`
- `database/migrations/2026_07_08_032545_create_personal_access_tokens_table.php`

Urutan pahami tabel:

1. `users`: data akun login.
2. `wilayahs`: data wilayah.
3. `pelauts`: data utama pelaut.
4. `dokumens`: file dokumen pelaut.
5. `aktivitas_logs`: catatan aktivitas.
6. `personal_access_tokens`: token API Sanctum.

Yang perlu dipahami:

- primary key
- foreign key
- nullable
- unique
- soft delete
- relasi antar tabel

Pertanyaan yang harus bisa dijawab:

- Tabel mana yang menyimpan role user?

  Jawaban:
  Role user disimpan di tabel `users`, tepatnya pada kolom `role` yang
  ditambahkan oleh migration role dan status user.

  Resource file:

  - `database/migrations/0001_01_01_000000_create_users_table.php`
  - `database/migrations/2026_07_08_000001_add_role_status_to_users_table.php`
- Tabel mana yang menyimpan data pelaut?

  Jawaban:
  Data pelaut disimpan di tabel `pelauts`.

  Resource file:

  - `database/migrations/2026_07_08_000003_create_pelauts_table.php`
  - `app/Models/Pelaut.php`
- Pelaut terhubung ke wilayah lewat kolom apa?

  Jawaban:
  Pelaut terhubung ke wilayah lewat kolom `wilayah_id` pada tabel `pelauts`.
  Kolom ini menjadi foreign key ke tabel `wilayahs`.

  Resource file:

  - `database/migrations/2026_07_08_000003_create_pelauts_table.php`
  - `app/Models/Pelaut.php`
  - `app/Models/Wilayah.php`
- Dokumen terhubung ke pelaut dengan cara apa?

  Jawaban:
  Dokumen memakai relasi polymorphic lewat kolom `documentable_id` dan
  `documentable_type`. Untuk dokumen pelaut, `documentable_type` mengarah ke model
  `Pelaut`, sedangkan `documentable_id` berisi id pelaut.

  Resource file:

  - `database/migrations/2026_07_08_000005_create_dokumens_table.php`
  - `app/Models/Dokumen.php`
  - `app/Models/Pelaut.php`
- Kenapa ada tabel `personal_access_tokens`?

  Jawaban:
  Tabel itu dipakai Laravel Sanctum untuk menyimpan token API. Token tersebut
  dipakai client saat mengakses endpoint API protected.

  Resource file:

  - `database/migrations/2026_07_08_032545_create_personal_access_tokens_table.php`
  - `routes/api.php`
  - `app/Http/Controllers/Api/AuthController.php`

---

## Tahap 5 - Pahami Model dan Relasi

Target tahap ini:

- tahu setiap model mewakili tabel apa
- tahu relasi antar model
- tahu field mana yang boleh diisi mass assignment

File yang dibaca:

- `app/Models/User.php`
- `app/Models/Wilayah.php`
- `app/Models/Pelaut.php`
- `app/Models/Dokumen.php`
- `app/Models/AktivitasLog.php`

Yang perlu dipahami:

- `$fillable`
- `$casts`
- `belongsTo`
- `hasMany`
- `morphMany`
- `morphTo`
- scope filter
- soft delete

Urutan belajar:

1. Baca `User.php` untuk role dan dashboard.
2. Baca `Wilayah.php` untuk hubungan wilayah ke pelaut.
3. Baca `Pelaut.php` untuk data utama dan relasi dokumen.
4. Baca `Dokumen.php` untuk file upload.
5. Baca `AktivitasLog.php` untuk audit log.

Pertanyaan yang harus bisa dijawab:

- Satu wilayah punya berapa pelaut?

  Jawaban:
  Satu wilayah bisa punya banyak pelaut. Relasinya adalah `Wilayah hasMany
  Pelaut`.

  Resource file:

  - `app/Models/Wilayah.php`
  - `app/Models/Pelaut.php`
- Satu pelaut punya berapa dokumen?

  Jawaban:
  Satu pelaut bisa punya banyak dokumen. Relasinya memakai `morphMany`.

  Resource file:

  - `app/Models/Pelaut.php`
  - `app/Models/Dokumen.php`
- Apa arti `morphMany` dan `morphTo`?

  Jawaban:
  `morphMany` berarti satu model bisa memiliki banyak data polymorphic. Di sini
  `Pelaut` bisa punya banyak `Dokumen`. `morphTo` berarti model `Dokumen` bisa
  dimiliki oleh model lain lewat pasangan kolom `documentable_id` dan
  `documentable_type`.

  Resource file:

  - `app/Models/Pelaut.php`
  - `app/Models/Dokumen.php`
  - `database/migrations/2026_07_08_000005_create_dokumens_table.php`
- Field apa saja yang boleh diisi langsung?

  Jawaban:
  Field yang boleh diisi langsung ditentukan oleh properti `$fillable` pada
  masing-masing model. Contohnya `Pelaut` mengizinkan field seperti `user_id`,
  `wilayah_id`, `nama_lengkap`, `nik`, `nomor_buku_pelaut`, `tanggal_lahir`,
  `jenis_kelamin`, `alamat`, `keahlian`, `status_kerja`, `status_verifikasi`,
  dan `catatan_verifikasi`.

  Resource file:

  - `app/Models/User.php`
  - `app/Models/Wilayah.php`
  - `app/Models/Pelaut.php`
  - `app/Models/Dokumen.php`
  - `app/Models/AktivitasLog.php`
- Bagaimana filter data pelaut bekerja?

  Jawaban:
  Filter data pelaut bekerja lewat scope `filter()` pada model `Pelaut`.
  Controller mengambil query parameter seperti `keyword`, `wilayah_id`,
  `status_verifikasi`, dan `status_kerja`, lalu mengirimkannya ke scope tersebut.

  Resource file:

  - `app/Models/Pelaut.php`
  - `app/Http/Controllers/PelautController.php`
  - `app/Http/Controllers/Api/PelautApiController.php`

---

## Tahap 6 - Pahami Seeder dan Data Awal

Target tahap ini:

- tahu data awal apa yang otomatis dibuat
- tahu akun login default berasal dari mana
- tahu data contoh pelaut dan wilayah dibuat oleh file mana

File yang dibaca:

- `database/seeders/DatabaseSeeder.php`
- `database/seeders/UserSeeder.php`
- `database/seeders/WilayahSeeder.php`
- `database/seeders/PelautSeeder.php`

Yang perlu dipahami:

- seeder dipakai untuk mengisi data awal
- akun default dibuat di `UserSeeder`
- wilayah awal dibuat di `WilayahSeeder`
- pelaut contoh dibuat di `PelautSeeder`

Pertanyaan yang harus bisa dijawab:

- Email login default apa saja?

  Jawaban:
  Email default adalah `admin@mail.com`, `pelaut@mail.com`,
  `verifikator@mail.com`, dan `viewer@mail.com`.

  Resource file:

  - `database/seeders/UserSeeder.php`
  - `README.md`
- Password default apa?

  Jawaban:
  Password default untuk semua akun seed adalah `password`.

  Resource file:

  - `database/seeders/UserSeeder.php`
  - `README.md`
- Data wilayah awal apa saja?

  Jawaban:
  Wilayah awal adalah Pelabuhan Ratu, Tegal Kota, Muara Angke, dan Indramayu.
  Masing-masing punya kode wilayah, provinsi, kabupaten/kota, dan status.

  Resource file:

  - `database/seeders/WilayahSeeder.php`
- Kenapa seeder penting saat development?

  Jawaban:
  Seeder penting karena membuat data awal otomatis. Dengan seeder, developer bisa
  langsung login, mencoba fitur, dan menguji alur aplikasi tanpa membuat data
  manual dari nol.

  Resource file:

  - `database/seeders/DatabaseSeeder.php`
  - `database/seeders/UserSeeder.php`
  - `database/seeders/WilayahSeeder.php`
  - `database/seeders/PelautSeeder.php`

---

## Tahap 7 - Pahami Layout dan Blade View

Target tahap ini:

- tahu tampilan halaman disusun dari file mana
- tahu layout utama dipakai ulang oleh halaman lain
- tahu form create dan edit memakai partial yang sama

File utama:

- `resources/views/layouts/app.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/errors/403.blade.php`
- `resources/views/coming-soon.blade.php`

File fitur:

- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/create.blade.php`
- `resources/views/admin/users/edit.blade.php`
- `resources/views/admin/users/_form.blade.php`
- `resources/views/wilayah/index.blade.php`
- `resources/views/wilayah/create.blade.php`
- `resources/views/wilayah/edit.blade.php`
- `resources/views/wilayah/_form.blade.php`
- `resources/views/pelaut/index.blade.php`
- `resources/views/pelaut/create.blade.php`
- `resources/views/pelaut/edit.blade.php`
- `resources/views/pelaut/show.blade.php`
- `resources/views/pelaut/dashboard.blade.php`
- `resources/views/pelaut/_form.blade.php`
- `resources/views/pelaut/_badge.blade.php`
- `resources/views/verifikasi/index.blade.php`
- `resources/views/verifikasi/show.blade.php`
- `resources/views/verifikasi/dashboard.blade.php`
- `resources/views/laporan/index.blade.php`
- `resources/views/laporan/dashboard.blade.php`

Yang perlu dipahami:

- `@extends`
- `@section`
- `@yield`
- `@include`
- `@csrf`
- `@method`
- menampilkan error validasi
- menampilkan data looping
- tombol aksi edit/hapus/detail

Pertanyaan yang harus bisa dijawab:

- Layout utama ada di file mana?

  Jawaban:
  Layout utama ada di `resources/views/layouts/app.blade.php`. File ini berisi
  struktur halaman umum seperti sidebar/menu, header, flash message, dan tempat
  konten halaman dirender.

  Resource file:

  - `resources/views/layouts/app.blade.php`
- Form pelaut dipakai oleh create dan edit dari file mana?

  Jawaban:
  Form pelaut dipakai ulang dari partial `resources/views/pelaut/_form.blade.php`.
  File `create.blade.php` dan `edit.blade.php` meng-include partial tersebut.

  Resource file:

  - `resources/views/pelaut/create.blade.php`
  - `resources/views/pelaut/edit.blade.php`
  - `resources/views/pelaut/_form.blade.php`
- Bagaimana flash message ditampilkan?

  Jawaban:
  Flash message ditampilkan dari data session seperti `success` atau `error` yang
  dikirim controller setelah aksi berhasil atau gagal.

  Resource file:

  - `resources/views/layouts/app.blade.php`
  - `app/Http/Controllers/PelautController.php`
  - `app/Http/Controllers/WilayahController.php`
  - `app/Http/Controllers/Admin/UserController.php`
- Bagaimana tombol hapus mengirim method `DELETE`?

  Jawaban:
  Form HTML hanya mendukung `GET` dan `POST`, jadi Blade memakai `@method('DELETE')`
  untuk method spoofing. Laravel membaca input ini sebagai request `DELETE`.

  Resource file:

  - `resources/views/pelaut/index.blade.php`
  - `resources/views/pelaut/show.blade.php`
  - `resources/views/wilayah/index.blade.php`
  - `resources/views/admin/users/index.blade.php`

---

## Tahap 8 - Pahami CRUD User

Target tahap ini:

- tahu super admin membuat, mengubah, dan menghapus user lewat controller mana
- tahu validasi user dilakukan di bagian mana
- tahu role user disimpan dan diubah bagaimana

File yang dibaca:

- `app/Http/Controllers/Admin/UserController.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/create.blade.php`
- `resources/views/admin/users/edit.blade.php`
- `resources/views/admin/users/_form.blade.php`

Alur yang dibedah:

1. Super admin membuka daftar user.
2. Super admin klik tambah user.
3. Form dikirim ke controller.
4. Controller validasi data.
5. User baru disimpan.
6. Super admin bisa edit atau hapus user.

Pertanyaan yang harus bisa dijawab:

- Method `index()` menampilkan apa?

  Jawaban:
  `index()` menampilkan daftar user dengan dukungan pencarian keyword, filter role,
  pagination, dan daftar role untuk pilihan filter.

  Resource file:

  - `app/Http/Controllers/Admin/UserController.php`
  - `resources/views/admin/users/index.blade.php`
- Method `store()` menyimpan apa?

  Jawaban:
  `store()` menyimpan user baru berisi nama, email, password, role, dan status.
  Setelah berhasil, aktivitas create user dicatat ke audit log.

  Resource file:

  - `app/Http/Controllers/Admin/UserController.php`
  - `app/Models/AktivitasLog.php`
- Method `update()` mengubah apa?

  Jawaban:
  `update()` mengubah nama, email, role, status, dan password jika password baru
  diisi. Kalau password kosong, password lama tidak diubah.

  Resource file:

  - `app/Http/Controllers/Admin/UserController.php`
  - `resources/views/admin/users/_form.blade.php`
- Apakah password wajib saat edit user?

  Jawaban:
  Tidak wajib. Pada update, password bersifat `nullable`. Kalau kosong, field
  password dihapus dari data update sehingga password lama tetap dipakai.

  Resource file:

  - `app/Http/Controllers/Admin/UserController.php`

---

## Tahap 9 - Pahami CRUD Wilayah

Target tahap ini:

- tahu wilayah dibuat, diubah, dan dihapus bagaimana
- tahu validasi wilayah ada di Form Request
- tahu wilayah tidak boleh sembarang dihapus kalau masih dipakai pelaut

File yang dibaca:

- `app/Http/Controllers/WilayahController.php`
- `app/Http/Requests/WilayahRequest.php`
- `resources/views/wilayah/index.blade.php`
- `resources/views/wilayah/create.blade.php`
- `resources/views/wilayah/edit.blade.php`
- `resources/views/wilayah/_form.blade.php`

Alur yang dibedah:

1. Super admin membuka halaman wilayah.
2. Super admin menambah wilayah.
3. Request divalidasi oleh `WilayahRequest`.
4. Data wilayah disimpan.
5. Saat hapus, sistem mengecek apakah wilayah masih dipakai pelaut.

Pertanyaan yang harus bisa dijawab:

- Apa beda controller dan Form Request?

  Jawaban:
  Controller mengatur alur fitur, misalnya mengambil data, menyimpan data, dan
  redirect. Form Request fokus pada validasi input, sehingga aturan validasi tidak
  menumpuk di controller.

  Resource file:

  - `app/Http/Controllers/WilayahController.php`
  - `app/Http/Requests/WilayahRequest.php`
- Kolom wilayah apa saja yang wajib?

  Jawaban:
  Kolom wajib adalah `nama_wilayah`, `kode_wilayah`, `provinsi`,
  `kabupaten_kota`, dan `status`.

  Resource file:

  - `app/Http/Requests/WilayahRequest.php`
  - `database/migrations/2026_07_08_000002_create_wilayahs_table.php`
- Kenapa wilayah yang masih dipakai tidak boleh dihapus?

  Jawaban:
  Karena data pelaut masih memiliki relasi ke wilayah tersebut. Kalau wilayah
  dihapus begitu saja, data pelaut bisa kehilangan referensi wilayah dan laporan
  menjadi tidak konsisten.

  Resource file:

  - `app/Http/Controllers/WilayahController.php`
  - `app/Models/Wilayah.php`
  - `app/Models/Pelaut.php`

---

## Tahap 10 - Pahami CRUD Pelaut

Target tahap ini:

- tahu fitur utama aplikasi berjalan di controller pelaut
- tahu data pelaut divalidasi sebelum disimpan
- tahu filter dan pagination bekerja bagaimana
- tahu relasi pelaut dengan wilayah dan dokumen

File yang dibaca:

- `app/Http/Controllers/PelautController.php`
- `app/Http/Requests/PelautRequest.php`
- `app/Models/Pelaut.php`
- `resources/views/pelaut/index.blade.php`
- `resources/views/pelaut/create.blade.php`
- `resources/views/pelaut/edit.blade.php`
- `resources/views/pelaut/show.blade.php`
- `resources/views/pelaut/_form.blade.php`
- `resources/views/pelaut/_badge.blade.php`

Alur yang dibedah:

1. User membuka daftar pelaut.
2. Controller mengambil data pelaut dari database.
3. Filter query diterapkan jika ada.
4. View menampilkan data dengan pagination.
5. User membuat data pelaut baru.
6. `PelautRequest` mengecek validasi.
7. Data disimpan.
8. User bisa lihat detail, edit, atau hapus.

Pertanyaan yang harus bisa dijawab:

- Validasi NIK ada di mana?

  Jawaban:
  Validasi NIK ada di `PelautRequest`. Aturannya wajib, harus 16 digit, dan unik
  di tabel `pelauts`.

  Resource file:

  - `app/Http/Requests/PelautRequest.php`
- Validasi nomor buku pelaut ada di mana?

  Jawaban:
  Validasi nomor buku pelaut juga ada di `PelautRequest`. Aturannya wajib, string,
  maksimal 50 karakter, dan unik di tabel `pelauts`.

  Resource file:

  - `app/Http/Requests/PelautRequest.php`
- Kenapa tanggal lahir tidak boleh masa depan?

  Jawaban:
  Karena tanggal lahir adalah data historis. Jika tanggal lahir berada di masa
  depan, data identitas pelaut tidak valid. Laravel memvalidasinya dengan aturan
  `before_or_equal:today`.

  Resource file:

  - `app/Http/Requests/PelautRequest.php`
- Bagaimana filter status verifikasi bekerja?

  Jawaban:
  Controller mengambil query parameter `status_verifikasi`, lalu model `Pelaut`
  menerapkannya di scope `filter()` dengan kondisi `where('status_verifikasi',
  $v)`.

  Resource file:

  - `app/Http/Controllers/PelautController.php`
  - `app/Models/Pelaut.php`
  - `resources/views/pelaut/index.blade.php`
- Apa yang terjadi saat data pelaut dihapus?

  Jawaban:
  Data pelaut dihapus menggunakan soft delete. Artinya data diberi tanda terhapus
  di kolom `deleted_at`, bukan langsung hilang permanen dari database. Aktivitas
  delete juga dicatat ke audit log.

  Resource file:

  - `app/Http/Controllers/PelautController.php`
  - `app/Models/Pelaut.php`
  - `database/migrations/2026_07_08_000003_create_pelauts_table.php`
  - `app/Models/AktivitasLog.php`

---

## Tahap 11 - Pahami Upload dan Hapus Dokumen

Target tahap ini:

- tahu dokumen diupload lewat controller mana
- tahu file disimpan di storage mana
- tahu validasi file dilakukan bagaimana
- tahu dokumen terhubung ke pelaut

File yang dibaca:

- `app/Http/Controllers/DokumenController.php`
- `app/Models/Dokumen.php`
- `app/Models/Pelaut.php`
- `resources/views/pelaut/show.blade.php`
- `tests/Feature/DokumenUploadTest.php`

Alur yang dibedah:

1. User membuka detail pelaut.
2. User memilih jenis dokumen dan file.
3. Form dikirim ke route dokumen.
4. Controller memvalidasi file.
5. File disimpan ke storage.
6. Data dokumen disimpan ke database.
7. User bisa menghapus dokumen.

Pertanyaan yang harus bisa dijawab:

- Format file apa saja yang boleh diupload?

  Jawaban:
  Format yang boleh diupload adalah `pdf`, `jpg`, `jpeg`, dan `png`.

  Resource file:

  - `app/Http/Controllers/DokumenController.php`
  - `tests/Feature/DokumenUploadTest.php`
- Maksimal ukuran file berapa?

  Jawaban:
  Maksimal ukuran file adalah 2048 KB atau sekitar 2 MB.

  Resource file:

  - `app/Http/Controllers/DokumenController.php`
- Di tabel mana data dokumen disimpan?

  Jawaban:
  Metadata dokumen disimpan di tabel `dokumens`. File fisiknya disimpan di storage
  disk `public`, pada folder `dokumen/pelaut`.

  Resource file:

  - `app/Http/Controllers/DokumenController.php`
  - `database/migrations/2026_07_08_000005_create_dokumens_table.php`
  - `app/Models/Dokumen.php`
- Apa yang terjadi pada file fisik saat dokumen dihapus?

  Jawaban:
  Controller mengecek apakah file ada di disk `public`. Jika ada, file fisik
  dihapus dari storage, lalu record dokumen di database ikut dihapus.

  Resource file:

  - `app/Http/Controllers/DokumenController.php`

---

## Tahap 12 - Pahami Verifikasi Pelaut

Target tahap ini:

- tahu verifikator melihat data dari mana
- tahu status verifikasi diubah bagaimana
- tahu catatan wajib pada kondisi tertentu
- tahu verifikator tidak mengubah data inti pelaut

File yang dibaca:

- `app/Http/Controllers/VerifikasiController.php`
- `resources/views/verifikasi/index.blade.php`
- `resources/views/verifikasi/show.blade.php`
- `resources/views/verifikasi/dashboard.blade.php`
- `app/Models/Pelaut.php`

Alur yang dibedah:

1. Verifikator membuka daftar data pelaut.
2. Verifikator membuka detail pelaut.
3. Verifikator memilih status verifikasi.
4. Jika ditolak atau perlu perbaikan, catatan harus diisi.
5. Controller menyimpan status dan catatan.

Pertanyaan yang harus bisa dijawab:

- Status verifikasi apa saja yang tersedia?

  Jawaban:
  Status verifikasi yang tersedia adalah `pending`, `valid`, `ditolak`, dan
  `perlu_perbaikan`.

  Resource file:

  - `app/Http/Controllers/VerifikasiController.php`
  - `database/migrations/2026_07_08_000003_create_pelauts_table.php`
- Kapan catatan wajib diisi?

  Jawaban:
  Catatan wajib diisi saat status verifikasi diubah menjadi `ditolak` atau
  `perlu_perbaikan`.

  Resource file:

  - `app/Http/Controllers/VerifikasiController.php`
  - `resources/views/verifikasi/show.blade.php`
- Kenapa verifikator tidak diberi route edit pelaut biasa?

  Jawaban:
  Karena tugas verifikator hanya mengecek dan mengubah status verifikasi, bukan
  mengubah data inti seperti NIK, nama, nomor buku pelaut, atau wilayah. Ini
  mengurangi risiko data utama berubah tanpa proses operator/admin.

  Resource file:

  - `routes/web.php`
  - `app/Http/Controllers/VerifikasiController.php`
  - `app/Policies/PelautPolicy.php`

---

## Tahap 13 - Pahami Dashboard dan Laporan

Target tahap ini:

- tahu dashboard mengambil angka ringkasan dari mana
- tahu laporan difilter berdasarkan apa saja
- tahu data laporan ditampilkan untuk role viewer dan super admin

File yang dibaca:

- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/LaporanController.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/pelaut/dashboard.blade.php`
- `resources/views/verifikasi/dashboard.blade.php`
- `resources/views/laporan/dashboard.blade.php`
- `resources/views/laporan/index.blade.php`

Yang perlu dipahami:

- query jumlah data
- filter wilayah
- filter status verifikasi
- filter tanggal
- chart pada dashboard

Pertanyaan yang harus bisa dijawab:

- Angka total pelaut diambil dari mana?

  Jawaban:
  Angka total pelaut diambil dari query `Pelaut::count()` atau query hitung lain
  berdasarkan status verifikasi dan user yang sedang login.

  Resource file:

  - `app/Http/Controllers/DashboardController.php`
  - `app/Http/Controllers/LaporanController.php`
- Filter laporan memakai query parameter apa saja?

  Jawaban:
  Filter laporan memakai `wilayah_id`, `status_verifikasi`, `tanggal_awal`, dan
  `tanggal_akhir`.

  Resource file:

  - `app/Http/Controllers/LaporanController.php`
  - `resources/views/laporan/index.blade.php`
- Apa beda dashboard admin dan dashboard laporan?

  Jawaban:
  Dashboard admin dipakai super admin untuk melihat ringkasan sistem secara
  keseluruhan. Dashboard laporan dipakai role viewer untuk melihat ringkasan dan
  akses laporan tanpa fitur kelola data seperti CRUD user, wilayah, atau pelaut.

  Resource file:

  - `app/Http/Controllers/DashboardController.php`
  - `app/Http/Controllers/LaporanController.php`
  - `routes/web.php`
  - `resources/views/admin/dashboard.blade.php`
  - `resources/views/laporan/dashboard.blade.php`

---

## Tahap 14 - Pahami Import dan Export Excel

Target tahap ini:

- tahu export data pelaut memakai class apa
- tahu import file Excel/CSV memakai class apa
- tahu data invalid ditangani bagaimana

File yang dibaca:

- `app/Exports/PelautExport.php`
- `app/Imports/PelautImport.php`
- `app/Http/Controllers/PelautController.php`
- `resources/views/pelaut/index.blade.php`
- `tests/Feature/BonusFeatureTest.php`

Alur export:

1. User klik tombol export.
2. Route `/pelaut/export` dipanggil.
3. Controller membuat export.
4. File Excel dikirim ke user.

Alur import:

1. User upload file Excel/CSV.
2. Route `/pelaut/import` dipanggil.
3. File dibaca oleh import class.
4. Baris valid disimpan.
5. Baris invalid dilewati atau dilaporkan.

Pertanyaan yang harus bisa dijawab:

- Kolom import apa saja yang wajib?

  Jawaban:
  Minimal yang benar-benar wajib saat import adalah `nama_lengkap`, `nik`, dan
  `kode_wilayah`. README juga memberi format heading lengkap:
  `nama_lengkap`, `nik`, `nomor_buku_pelaut`, `tanggal_lahir`, `jenis_kelamin`,
  `alamat`, `kode_wilayah`, `keahlian`, dan `status_kerja`.

  Resource file:

  - `README.md`
  - `app/Imports/PelautImport.php`
- Bagaimana sistem mencari wilayah saat import?

  Jawaban:
  Sistem mengambil data wilayah dengan `Wilayah::pluck('id', 'kode_wilayah')`,
  lalu mencocokkan nilai `kode_wilayah` dari file import ke id wilayah di database.

  Resource file:

  - `app/Imports/PelautImport.php`
  - `app/Models/Wilayah.php`
- Apakah export mengikuti filter yang sedang aktif?

  Jawaban:
  Ya. Controller mengambil filter dari request, lalu mengirim filter itu ke
  `PelautExport`. Class export memakai scope `filter()` pada query pelaut.

  Resource file:

  - `app/Http/Controllers/PelautController.php`
  - `app/Exports/PelautExport.php`
  - `app/Models/Pelaut.php`
  - `resources/views/pelaut/index.blade.php`

---

## Tahap 15 - Pahami Policy, Gate, dan Keamanan Akses

Target tahap ini:

- tahu selain middleware role, ada policy/gate untuk membatasi aksi
- tahu policy melindungi aksi pada data pelaut
- tahu gate dipakai untuk kemampuan tertentu

File yang dibaca:

- `app/Policies/PelautPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/Controller.php`
- `app/Http/Controllers/PelautController.php`

Yang perlu dipahami:

- middleware membatasi akses di level route
- policy membatasi akses di level aksi/data
- gate dipakai untuk izin khusus
- `$this->authorize()` memanggil policy

Pertanyaan yang harus bisa dijawab:

- Apa beda middleware dan policy?

  Jawaban:
  Middleware membatasi akses di level route atau pintu masuk URL. Policy membatasi
  izin di level aksi terhadap model tertentu, misalnya apakah user boleh update
  atau delete pelaut tertentu.

  Resource file:

  - `routes/web.php`
  - `app/Http/Middleware/RoleMiddleware.php`
  - `app/Policies/PelautPolicy.php`
  - `app/Http/Controllers/PelautController.php`
- Method policy apa saja yang ada?

  Jawaban:
  Method policy pada `PelautPolicy` adalah `viewAny()`, `view()`, `create()`,
  `update()`, `delete()`, dan `verify()`.

  Resource file:

  - `app/Policies/PelautPolicy.php`
- Kapan user boleh membuat data pelaut?

  Jawaban:
  User boleh membuat data pelaut jika role-nya `super_admin` atau
  `operator_pelaut`.

  Resource file:

  - `app/Policies/PelautPolicy.php`
  - `routes/web.php`
  - `app/Http/Controllers/PelautController.php`
- Kapan user boleh menghapus data pelaut?

  Jawaban:
  `super_admin` boleh menghapus data pelaut. `operator_pelaut` hanya boleh
  menghapus data pelaut miliknya sendiri, yaitu data dengan `user_id` yang sama
  dengan id user login.

  Resource file:

  - `app/Policies/PelautPolicy.php`
  - `app/Http/Controllers/PelautController.php`

---

## Tahap 16 - Pahami API dan Token Sanctum

Target tahap ini:

- tahu login API menghasilkan token
- tahu endpoint API protected butuh Bearer token
- tahu API pelaut mengembalikan data JSON

File yang dibaca:

- `routes/api.php`
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/PelautApiController.php`
- `database/migrations/2026_07_08_032545_create_personal_access_tokens_table.php`
- `tests/Feature/BonusFeatureTest.php`

Alur API:

1. Client mengirim `POST /api/login`.
2. Server memeriksa email dan password.
3. Server mengembalikan token.
4. Client mengirim token pada header Authorization.
5. Client bisa akses `/api/user` dan `/api/pelaut`.
6. Client logout lewat `POST /api/logout`.

Contoh header token:

```text
Authorization: Bearer TOKEN_DI_SINI
```

Pertanyaan yang harus bisa dijawab:

- Kenapa API tidak memakai session browser biasa?

  Jawaban:
  API biasanya diakses oleh client non-browser seperti aplikasi mobile, aplikasi
  frontend terpisah, atau script. Karena itu API memakai token Bearer agar setiap
  request bisa membawa bukti autentikasi tanpa bergantung pada session browser.

  Resource file:

  - `routes/api.php`
  - `app/Http/Controllers/Api/AuthController.php`
- Token disimpan di tabel mana?

  Jawaban:
  Token Sanctum disimpan di tabel `personal_access_tokens`.

  Resource file:

  - `database/migrations/2026_07_08_032545_create_personal_access_tokens_table.php`
  - `app/Http/Controllers/Api/AuthController.php`
- Endpoint API mana yang boleh diakses tanpa token?

  Jawaban:
  Endpoint yang boleh diakses tanpa token adalah `POST /api/login`.

  Resource file:

  - `routes/api.php`
  - `app/Http/Controllers/Api/AuthController.php`
- Endpoint API mana yang wajib pakai token?

  Jawaban:
  Endpoint yang wajib pakai token adalah `GET /api/user`, `POST /api/logout`,
  `GET /api/pelaut`, dan `GET /api/pelaut/{pelaut}`.

  Resource file:

  - `routes/api.php`
  - `app/Http/Controllers/Api/PelautApiController.php`

---

## Tahap 17 - Pahami Audit Log

Target tahap ini:

- tahu aktivitas penting dicatat di tabel apa
- tahu aktivitas dicatat dari controller mana
- tahu log berguna untuk melacak perubahan data

File yang dibaca:

- `app/Models/AktivitasLog.php`
- `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`
- controller yang melakukan create, update, delete, upload, import, export, verifikasi

Yang perlu dipahami:

- siapa user yang melakukan aksi
- aksi apa yang dilakukan
- data apa yang terdampak
- kapan aktivitas terjadi

Pertanyaan yang harus bisa dijawab:

- Aktivitas apa saja yang dicatat?

  Jawaban:
  Aktivitas yang dicatat antara lain create, update, delete, upload dokumen,
  hapus dokumen, export Excel, import Excel, dan perubahan status verifikasi.

  Resource file:

  - `app/Models/AktivitasLog.php`
  - `app/Http/Controllers/PelautController.php`
  - `app/Http/Controllers/DokumenController.php`
  - `app/Http/Controllers/VerifikasiController.php`
  - `app/Http/Controllers/Admin/UserController.php`
  - `app/Http/Controllers/WilayahController.php`
- Kolom apa saja di tabel `aktivitas_logs`?

  Jawaban:
  Kolom pentingnya adalah `user_id`, `aktivitas`, `modul`, `data_id`,
  `ip_address`, `created_at`, dan `updated_at`.

  Resource file:

  - `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`
  - `app/Models/AktivitasLog.php`
- Kenapa audit log penting?

  Jawaban:
  Audit log penting untuk melacak siapa melakukan aksi apa, pada modul apa,
  terhadap data mana, dari IP mana, dan kapan aksi tersebut terjadi. Ini berguna
  untuk investigasi error, keamanan, dan pertanggungjawaban perubahan data.

  Resource file:

  - `app/Models/AktivitasLog.php`
  - `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`

---

## Tahap 18 - Pahami Testing

Target tahap ini:

- tahu fitur penting diuji oleh test mana
- tahu test memakai database SQLite in-memory
- tahu test bisa dipakai untuk memastikan fitur tidak rusak

File yang dibaca:

- `phpunit.xml`
- `tests/TestCase.php`
- `tests/Feature/DokumenUploadTest.php`
- `tests/Feature/BonusFeatureTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Unit/ExampleTest.php`

Yang perlu dipahami:

- test feature menguji alur aplikasi
- test unit menguji bagian kecil
- `php artisan test` menjalankan test
- SQLite in-memory membuat test tidak mengganggu database development

Pertanyaan yang harus bisa dijawab:

- Test dokumen mengecek apa?

  Jawaban:
  Test dokumen mengecek alur upload dokumen, validasi tipe file, dan penyimpanan
  data dokumen.

  Resource file:

  - `tests/Feature/DokumenUploadTest.php`
  - `app/Http/Controllers/DokumenController.php`
- Test bonus mengecek fitur apa?

  Jawaban:
  Test bonus mengecek fitur tambahan seperti import Excel, export Excel, API
  token, dan policy.

  Resource file:

  - `tests/Feature/BonusFeatureTest.php`
  - `app/Imports/PelautImport.php`
  - `app/Exports/PelautExport.php`
  - `app/Http/Controllers/Api/AuthController.php`
  - `app/Policies/PelautPolicy.php`
- Kenapa testing penting sebelum mengubah code?

  Jawaban:
  Testing penting karena memastikan fitur lama tidak rusak setelah code diubah.
  Dengan test, developer bisa tahu lebih cepat kalau upload, import, export, API,
  atau policy mengalami regresi.

  Resource file:

  - `phpunit.xml`
  - `tests/TestCase.php`
  - `tests/Feature/DokumenUploadTest.php`
  - `tests/Feature/BonusFeatureTest.php`

---

## Tahap 19 - Pahami Asset Frontend

Target tahap ini:

- tahu CSS dan JS aplikasi disimpan di mana
- tahu Vite dipakai untuk build asset
- tahu view Blade memanggil asset bagaimana

File yang dibaca:

- `resources/css/app.css`
- `resources/js/app.js`
- `vite.config.js`
- `package.json`
- `resources/views/layouts/app.blade.php`

Yang perlu dipahami:

- Vite mengelola asset frontend
- Bootstrap/SweetAlert/Chart bisa dipakai dari layout atau view
- halaman Blade bisa memakai script khusus

Pertanyaan yang harus bisa dijawab:

- File CSS utama ada di mana?

  Jawaban:
  File CSS utama ada di `resources/css/app.css`.

  Resource file:

  - `resources/css/app.css`
  - `vite.config.js`
- File JS utama ada di mana?

  Jawaban:
  File JS utama ada di `resources/js/app.js`.

  Resource file:

  - `resources/js/app.js`
  - `vite.config.js`
- Bagaimana asset dipanggil dari Blade?

  Jawaban:
  Asset frontend dipanggil dari layout Blade, biasanya lewat directive Vite seperti
  `@vite(...)`, atau lewat CDN/script langsung jika library tertentu dipakai di
  layout atau view.

  Resource file:

  - `resources/views/layouts/app.blade.php`
  - `vite.config.js`
  - `package.json`

---

## Tahap 20 - Latihan Bedah Satu Fitur dari Awal Sampai Akhir

Setelah semua tahap di atas, pilih satu fitur dan bedah dari route sampai database.

Contoh fitur: tambah data pelaut.

Urutan bedah:

1. Route:
   - `routes/web.php`
   - cari route resource `pelaut`

2. Controller:
   - `app/Http/Controllers/PelautController.php`
   - cari method `create()` dan `store()`

3. Validasi:
   - `app/Http/Requests/PelautRequest.php`

4. Model:
   - `app/Models/Pelaut.php`

5. Database:
   - migration tabel `pelauts`

6. View:
   - `resources/views/pelaut/create.blade.php`
   - `resources/views/pelaut/_form.blade.php`

7. Redirect:
   - lihat setelah data berhasil disimpan user diarahkan ke mana

8. Audit log:
   - cek apakah aktivitas tambah pelaut dicatat

Dengan pola ini, fitur lain juga bisa dibedah:

- edit pelaut
- hapus pelaut
- upload dokumen
- verifikasi pelaut
- export pelaut
- import pelaut
- lihat laporan
- login API

---

## Urutan Belajar yang Disarankan

Kalau ingin dicicil beberapa sesi, pakai urutan ini:

1. Sesi 1: `README.md`, `routes/web.php`, `routes/api.php`, `routes/console.php`
2. Sesi 2: login, user model, role middleware
3. Sesi 3: migration dan model
4. Sesi 4: CRUD wilayah
5. Sesi 5: CRUD pelaut
6. Sesi 6: upload dokumen
7. Sesi 7: verifikasi
8. Sesi 8: dashboard dan laporan
9. Sesi 9: import dan export
10. Sesi 10: API Sanctum
11. Sesi 11: policy, gate, dan authorization
12. Sesi 12: testing

---

## Cara Menjelaskan Tiap File Saat Dibedah

Untuk setiap file, pakai format ini:

```text
1. File ini tugasnya apa?
2. File ini dipanggil dari mana?
3. File ini memanggil file apa?
4. Data masuknya apa?
5. Data keluarnya apa?
6. Bagian paling penting ada di baris mana?
7. Bagian yang rawan error apa?
8. Contoh alur nyata dari user klik sampai database berubah.
```

Format ini membantu supaya pembahasan tidak cuma hafalan syntax, tapi paham alur.

---

## Checklist Akhir

Codebase ini dianggap sudah cukup dipahami kalau kamu bisa menjelaskan:

- user login dari mana dan diproses di mana
- role user membatasi halaman bagaimana
- route web masuk ke controller mana
- route API butuh token bagaimana
- tabel utama dan relasinya apa saja
- data pelaut dibuat, diedit, dan dihapus bagaimana
- dokumen pelaut diupload dan dihapus bagaimana
- verifikasi pelaut mengubah kolom apa
- laporan memakai filter apa saja
- import/export bekerja lewat class mana
- policy dan gate melindungi aksi apa
- test mengecek fitur apa saja

Kalau checklist ini sudah bisa dijawab, berarti kamu tidak cuma tahu nama file,
tapi sudah paham cara aplikasi ini bekerja dari luar sampai dalam.
