SOAL TES FULL STACK DEVELOPER
Mini Project Laravel: Sistem Manajemen Pelaut dan Petani
Materi: CRUD, Validasi, Guard/Auth, Kirim & Terima Parameter, Koneksi Database, Query, dan Leveling Hak Akses
Nama Project	Sistem Manajemen Pelaut dan Petani
Framework	Laravel 10 / Laravel 11
Database	MySQL / MariaDB
Frontend	Blade + Bootstrap/Tailwind atau CSS custom
Estimasi Waktu	1-3 hari kerja, tergantung level kandidat
Output	Source code, migration, seeder, screenshot, dan instruksi instalasi

Catatan: Kandidat bebas menentukan UI, tetapi alur bisnis, validasi, relasi database, dan hak akses wajib sesuai soal.
 
1. Deskripsi Mini Project
Buatlah aplikasi web berbasis Laravel dengan tema Sistem Manajemen Pelaut dan Petani. Aplikasi ini digunakan untuk mengelola data pelaut, data petani, dokumen pendukung, status verifikasi, serta laporan sederhana berdasarkan wilayah dan jenis pekerjaan.
Project ini harus menunjukkan kemampuan kandidat sebagai full stack developer Laravel, mulai dari desain database, migration, model relation, controller, request validation, blade view, middleware role, authentication, sampai query filter dan laporan.
2. Role Pengguna dan Hak Akses
Role	Deskripsi	Hak Akses Utama
Super Admin	Pengguna tertinggi sistem.	Mengelola semua user, pelaut, petani, wilayah, dokumen, verifikasi, dan laporan.
Operator Pelaut	Petugas input dan update data pelaut.	CRUD data pelaut, upload dokumen pelaut, melihat data pelaut, tidak boleh menghapus petani.
Operator Petani	Petugas input dan update data petani.	CRUD data petani, upload dokumen petani, melihat data petani, tidak boleh menghapus pelaut.
Verifikator	Petugas pengecekan data.	Melihat semua data pelaut/petani, mengubah status verifikasi, tidak boleh membuat/menghapus data master.
Viewer / Pimpinan	Pengguna baca laporan.	Melihat dashboard, grafik, dan laporan. Tidak boleh melakukan input, update, atau delete.
3. Fitur Wajib
A. Authentication, Guard, dan Redirect Berdasarkan Role
Buat fitur login, logout, dan register/admin-create-user. Sistem harus memiliki guard/auth Laravel agar halaman internal tidak bisa diakses sebelum login.
Route minimal:
GET  /login
POST /login
POST /logout
GET  /admin/users
POST /admin/users

Setelah login:
- Super Admin diarahkan ke /admin/dashboard
- Operator Pelaut diarahkan ke /pelaut/dashboard
- Operator Petani diarahkan ke /petani/dashboard
- Verifikator diarahkan ke /verifikasi/dashboard
- Viewer diarahkan ke /laporan/dashboard
Buat middleware role, misalnya role:super_admin, role:operator_pelaut, role:operator_petani, role:verifikator, dan role:viewer.
Contoh penggunaan route:
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'admin']);
});
B. CRUD Master Wilayah
Super Admin dapat mengelola data wilayah. Wilayah digunakan untuk mengelompokkan data pelaut dan petani.
Route:
GET    /admin/wilayah
GET    /admin/wilayah/create
POST   /admin/wilayah
GET    /admin/wilayah/{id}/edit
PUT    /admin/wilayah/{id}
DELETE /admin/wilayah/{id}
Validasi wilayah:
•	nama_wilayah wajib diisi, minimal 3 karakter, maksimal 100 karakter.
•	kode_wilayah wajib diisi, unik, maksimal 20 karakter.
•	provinsi wajib diisi.
•	kabupaten_kota wajib diisi.
•	status wajib bernilai active atau inactive.
C. CRUD Data Pelaut
Data pelaut dapat dikelola oleh Super Admin dan Operator Pelaut. Operator Petani tidak boleh mengakses CRUD pelaut.
Route:
GET    /pelaut
GET    /pelaut/create
POST   /pelaut
GET    /pelaut/{id}
GET    /pelaut/{id}/edit
PUT    /pelaut/{id}
DELETE /pelaut/{id}
Field minimal data pelaut:
•	nama_lengkap
•	nik
•	nomor_buku_pelaut
•	tanggal_lahir
•	jenis_kelamin
•	alamat
•	wilayah_id
•	keahlian
•	status_kerja
•	status_verifikasi
Validasi wajib:
•	nama_lengkap wajib diisi minimal 3 karakter.
•	nik wajib 16 digit dan unik di tabel pelauts.
•	nomor_buku_pelaut wajib diisi dan unik.
•	tanggal_lahir wajib format tanggal dan tidak boleh tanggal masa depan.
•	wilayah_id wajib ada di tabel wilayah.
•	status_kerja wajib salah satu: aktif, tidak_aktif, mencari_kerja, kontrak.
•	status_verifikasi default pending.
D. CRUD Data Petani
Data petani dapat dikelola oleh Super Admin dan Operator Petani. Operator Pelaut tidak boleh mengakses CRUD petani.
Route:
GET    /petani
GET    /petani/create
POST   /petani
GET    /petani/{id}
GET    /petani/{id}/edit
PUT    /petani/{id}
DELETE /petani/{id}
Field minimal data petani:
•	nama_lengkap
•	nik
•	nomor_kartu_tani
•	tanggal_lahir
•	jenis_kelamin
•	alamat
•	wilayah_id
•	komoditas_utama
•	luas_lahan
•	status_lahan
•	status_verifikasi
Validasi wajib:
•	nama_lengkap wajib diisi minimal 3 karakter.
•	nik wajib 16 digit dan unik di tabel petanis.
•	nomor_kartu_tani wajib diisi dan unik.
•	luas_lahan wajib angka dan minimal 0.
•	komoditas_utama wajib diisi.
•	status_lahan wajib salah satu: milik_sendiri, sewa, garapan, kelompok.
•	status_verifikasi default pending.
E. Upload dan Manajemen Dokumen
Setiap pelaut dan petani dapat memiliki dokumen pendukung. Gunakan tabel dokumens agar dokumen dapat dihubungkan ke pelaut atau petani.
•	Dokumen pelaut contoh: KTP, buku pelaut, sertifikat BST, sertifikat keahlian, kontrak kerja.
•	Dokumen petani contoh: KTP, kartu tani, surat kepemilikan/sewa lahan, foto lahan.
•	File yang boleh diupload: pdf, jpg, jpeg, png. Maksimal 2 MB.
•	Super Admin, Operator Pelaut, dan Operator Petani boleh upload sesuai hak aksesnya.
•	Viewer tidak boleh upload dokumen.
Route contoh:
POST   /pelaut/{pelaut_id}/dokumen
DELETE /dokumen/{id}
POST   /petani/{petani_id}/dokumen
F. Verifikasi Data
Verifikator dan Super Admin dapat mengubah status verifikasi data pelaut dan petani.
Route:
PATCH /verifikasi/pelaut/{id}
PATCH /verifikasi/petani/{id}
Status verifikasi:
•	pending
•	valid
•	ditolak
•	perlu_perbaikan
Aturan:
•	Verifikator hanya boleh mengubah status verifikasi dan catatan verifikasi.
•	Verifikator tidak boleh mengubah NIK, nama, nomor buku pelaut, nomor kartu tani, atau data inti lain.
•	Jika status ditolak atau perlu_perbaikan, catatan_verifikasi wajib diisi.
•	Operator hanya bisa melihat status verifikasi, tidak bisa menyetujui data.
4. Struktur Database Wajib
Buat migration untuk tabel-tabel berikut. Nama tabel boleh disesuaikan, tetapi relasi dan kebutuhan data wajib terpenuhi.
Tabel	Kolom Minimal
users	id, name, email, password, role, status, created_at, updated_at
wilayahs	id, kode_wilayah, nama_wilayah, provinsi, kabupaten_kota, status, created_at, updated_at
pelauts	id, user_id, wilayah_id, nama_lengkap, nik, nomor_buku_pelaut, tanggal_lahir, jenis_kelamin, alamat, keahlian, status_kerja, status_verifikasi, catatan_verifikasi, created_at, updated_at
petanis	id, user_id, wilayah_id, nama_lengkap, nik, nomor_kartu_tani, tanggal_lahir, jenis_kelamin, alamat, komoditas_utama, luas_lahan, status_lahan, status_verifikasi, catatan_verifikasi, created_at, updated_at
dokumens	id, documentable_id, documentable_type, jenis_dokumen, nama_file, path_file, status_dokumen, created_at, updated_at
aktivitas_logs	id, user_id, aktivitas, modul, data_id, ip_address, created_at, updated_at
5. Relasi Model Wajib
User hasMany Pelaut
User hasMany Petani
Wilayah hasMany Pelaut
Wilayah hasMany Petani
Pelaut belongsTo User
Pelaut belongsTo Wilayah
Petani belongsTo User
Petani belongsTo Wilayah
Pelaut morphMany Dokumen
Petani morphMany Dokumen
Dokumen morphTo Documentable
Gunakan eager loading ketika menampilkan data list agar tidak terjadi N+1 query.
Contoh:
$pelauts = Pelaut::with(['wilayah', 'dokumens'])->latest()->paginate(10);
$petanis = Petani::with(['wilayah', 'dokumens'])->latest()->paginate(10);
6. Parameter yang Wajib Digunakan
A. Route Parameter
Gunakan route parameter untuk detail, edit, update, hapus, dan verifikasi data.
GET    /pelaut/{id}
GET    /petani/{id}
PATCH  /verifikasi/pelaut/{id}
DELETE /dokumen/{id}
B. Query Parameter
Buat fitur filter data menggunakan query parameter.
Contoh URL:
/pelaut?status_verifikasi=pending&wilayah_id=1&keyword=Rizki
/petani?komoditas=padi&status_lahan=sewa&wilayah_id=2
/laporan?jenis=pelaut&tanggal_awal=2026-01-01&tanggal_akhir=2026-12-31
Filter minimal yang wajib ada:
•	keyword untuk mencari nama/NIK/nomor buku pelaut/nomor kartu tani.
•	wilayah_id untuk filter berdasarkan wilayah.
•	status_verifikasi untuk filter pending, valid, ditolak, perlu_perbaikan.
•	khusus pelaut: status_kerja.
•	khusus petani: komoditas_utama dan status_lahan.
C. Form Request Parameter
Semua data dari form wajib diterima melalui Request dan divalidasi sebelum insert/update ke database. Nilai input lama harus tetap muncul saat validasi gagal menggunakan old().
7. Query Database dan Laporan
Buat dashboard sederhana dengan query agregasi. Dashboard harus berbeda sesuai role.
Dashboard Super Admin
•	Total pelaut.
•	Total petani.
•	Total data pending verifikasi.
•	Total data valid.
•	Total data ditolak.
•	Total wilayah aktif.
•	Grafik jumlah pelaut dan petani per wilayah, boleh dalam bentuk tabel jika belum memakai chart.
Dashboard Operator Pelaut
•	Total pelaut yang diinput operator tersebut.
•	Total pelaut pending.
•	Total pelaut valid.
•	Daftar 10 pelaut terbaru.
Dashboard Operator Petani
•	Total petani yang diinput operator tersebut.
•	Total petani pending.
•	Total petani valid.
•	Daftar 10 petani terbaru.
Dashboard Verifikator
•	Total data pending pelaut.
•	Total data pending petani.
•	Daftar data terbaru yang perlu diverifikasi.
Contoh Query Wajib
$totalPelaut = Pelaut::count();
$totalPetani = Petani::count();
$pendingPelaut = Pelaut::where('status_verifikasi', 'pending')->count();
$petaniPerWilayah = Petani::selectRaw('wilayah_id, COUNT(*) as total')
    ->groupBy('wilayah_id')
    ->with('wilayah')
    ->get();
8. Halaman yang Wajib Ada
Modul	Halaman Minimal
Public/Auth	Login, logout, halaman unauthorized/403.
Admin	Dashboard, manajemen user, manajemen wilayah, list pelaut, list petani, laporan.
Pelaut	Dashboard operator pelaut, list pelaut, form tambah/edit pelaut, detail pelaut, upload dokumen.
Petani	Dashboard operator petani, list petani, form tambah/edit petani, detail petani, upload dokumen.
Verifikasi	List data pending, detail data, form ubah status verifikasi, catatan verifikasi.
Laporan	Filter laporan berdasarkan jenis data, wilayah, status, dan periode.
9. Seeder Wajib
Buat seeder untuk user awal, wilayah, data pelaut contoh, dan data petani contoh.
Nama	Email	Password	Role
Super Admin	admin@mail.com	password	super_admin
Operator Pelaut	pelaut@mail.com	password	operator_pelaut
Operator Petani	petani@mail.com	password	operator_petani
Verifikator	verifikator@mail.com	password	verifikator
Viewer	viewer@mail.com	password	viewer
Seeder wilayah minimal 3 data. Seeder pelaut minimal 5 data. Seeder petani minimal 5 data.
10. Requirement Teknis
•	Menggunakan Laravel 10 atau Laravel 11.
•	Menggunakan MySQL atau MariaDB.
•	Menggunakan migration dan seeder.
•	Menggunakan Eloquent ORM dan relasi model.
•	Menggunakan middleware role untuk hak akses.
•	Menggunakan validasi Laravel, boleh langsung di controller atau menggunakan Form Request.
•	Menggunakan Blade template.
•	Menampilkan error validasi pada setiap form.
•	Menggunakan pagination pada list pelaut dan petani.
•	Menggunakan flash message sukses/error setelah create, update, delete, upload, dan verifikasi.
11. Bonus Nilai
•	Menggunakan Form Request class terpisah untuk PelautRequest dan PetaniRequest.
•	Menggunakan soft delete untuk pelaut dan petani.
•	Export laporan ke Excel.
•	Import data pelaut/petani dari Excel.
•	Menggunakan chart untuk dashboard.
•	Menggunakan policy/gate Laravel selain middleware role.
•	Menggunakan audit log untuk mencatat create, update, delete, dan verifikasi.
•	Membuat API endpoint sederhana untuk list pelaut dan petani dengan token auth.
•	Desain responsive dan rapi.
•	Konfirmasi delete menggunakan modal atau SweetAlert.
12. Output yang Harus Dikumpulkan
1.	Source code project Laravel dalam bentuk repository atau zip.
2.	File .env.example yang sudah disesuaikan.
3.	Migration dan seeder lengkap.
4.	Screenshot halaman login.
5.	Screenshot dashboard Super Admin.
6.	Screenshot CRUD pelaut.
7.	Screenshot CRUD petani.
8.	Screenshot halaman verifikasi.
9.	Screenshot fitur filter laporan.
10.	Daftar akun login default.
11.	Instruksi menjalankan project.
Contoh instruksi menjalankan project:
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
13. Kriteria Penilaian
Komponen Penilaian	Bobot
Struktur project Laravel, folder, naming, dan kerapian kode	10%
Authentication, guard, middleware role, dan redirect role	15%
CRUD wilayah, pelaut, dan petani	20%
Validasi form dan handling error	10%
Relasi database dan query filter	15%
Fitur dokumen dan verifikasi	10%
Dashboard dan laporan sederhana	10%
UI Blade dan pengalaman pengguna	5%
Readme dan kemudahan menjalankan project	5%
14. Pertanyaan Wawancara Teknis Setelah Tes
12.	Jelaskan perbedaan authentication dan authorization.
13.	Apa fungsi middleware di Laravel?
14.	Bagaimana cara membatasi operator pelaut agar tidak bisa mengakses data petani?
15.	Apa perbedaan route parameter dan query parameter?
16.	Apa fungsi migration dan seeder?
17.	Apa perbedaan hasMany, belongsTo, morphMany, dan morphTo?
18.	Kenapa validasi wajib dilakukan sebelum insert/update database?
19.	Apa fungsi eager loading with() pada Eloquent?
20.	Bagaimana cara membuat filter data berdasarkan status_verifikasi dan wilayah_id?
21.	Apa perbedaan find(), findOrFail(), first(), dan firstOrFail()?
22.	Bagaimana cara mencegah user melihat data yang bukan hak aksesnya?
23.	Apa penyebab umum error 500 di Laravel dan bagaimana cara mengeceknya?
24.	Apa fungsi php artisan optimize:clear?
25.	Bagaimana cara mengupload file dan menyimpan path ke database?
26.	Bagaimana cara membuat laporan total pelaut dan petani per wilayah?
15. Catatan untuk Penilai
•	Jangan hanya menilai tampilan. Prioritaskan alur data, relasi, validasi, role access, dan query.
•	Coba login menggunakan setiap role dan pastikan aksesnya benar-benar dibatasi.
•	Coba manipulasi URL secara manual, misalnya operator petani membuka /pelaut. Sistem harus menolak akses.
•	Coba input data kosong atau format salah untuk memastikan validasi berjalan.
•	Coba filter data dengan query parameter dan pastikan hasilnya sesuai.
•	Coba hapus data yang memiliki relasi dokumen untuk melihat handling error/soft delete.
