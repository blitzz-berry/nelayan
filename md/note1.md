# Panduan Lengkap Memahami Logic Codebase Sistem Manajemen Pelaut

Dokumen ini dibuat sebagai panduan belajar praktis untuk memahami seluruh logic
codebase Laravel ini. Fokusnya bukan sekadar "file ini untuk apa", tapi bagaimana
cara membaca alur aplikasi dari request masuk sampai data tersimpan atau tampil.

Repo ini adalah aplikasi **Sistem Manajemen Pelaut**. Domain utamanya hanya satu:
data pelaut. Tetapi data pelaut itu dilihat dari beberapa sudut pandang:

- `operator_pelaut` menginput dan mengelola data pelaut.
- `verifikator` memeriksa data pelaut dan mengubah status verifikasi.
- `viewer` membaca laporan.
- `super_admin` bisa mengakses semua modul.

Kalau kamu merasa bingung karena filenya banyak, tenang. Logic aplikasi ini
sebenarnya berulang dengan pola Laravel yang sama:

```text
Route -> Middleware -> Controller -> Request Validation -> Model/Query -> View/Redirect
```

---

## 1. Cara Berpikir Saat Membaca Repo Ini

Jangan membaca repo dari atas ke bawah seperti membaca buku. Codebase harus
dibaca seperti menelusuri jalan.

Setiap fitur selalu dimulai dari pertanyaan:

```text
User membuka URL apa?
URL itu masuk ke route mana?
Route itu memanggil controller method apa?
Sebelum masuk controller, middleware apa yang menjaga?
Controller menerima input apa?
Input divalidasi di mana?
Data diambil/disimpan lewat model apa?
Setelah selesai, user diarahkan ke view atau route apa?
```

Pola itulah yang harus kamu ulang terus.

Contoh:

```text
POST /pelaut
  -> routes/web.php
  -> PelautController::store()
  -> PelautRequest
  -> Pelaut::create()
  -> AktivitasLog::catat()
  -> redirect pelaut.index
```

Kalau satu alur seperti ini sudah paham, fitur lain akan terasa mirip.

---

## 2. Peta Besar Aplikasi

Secara bisnis, aplikasi ini punya alur besar:

```text
Login
  -> dashboard sesuai role
  -> operator input data pelaut
  -> operator upload dokumen pelaut
  -> verifikator cek data dan dokumen
  -> verifikator set status valid/ditolak/perlu perbaikan
  -> viewer melihat laporan
```

Role menentukan pintu mana yang boleh dibuka:

| Role | Fokus kerja |
|---|---|
| `super_admin` | Mengatur semua modul |
| `operator_pelaut` | Input, edit, hapus data pelaut miliknya |
| `verifikator` | Melihat data pelaut dan mengubah status verifikasi |
| `viewer` | Membaca dashboard laporan dan daftar laporan |

File yang paling penting untuk memahami peta ini:

| Fungsi | File |
|---|---|
| Peta route web | `routes/web.php` |
| Peta route API | `routes/api.php` |
| Pendaftaran middleware | `bootstrap/app.php` |
| Login/logout | `app/Http/Controllers/Auth/LoginController.php` |
| Middleware role | `app/Http/Middleware/RoleMiddleware.php` |
| Redirect dashboard per role | `app/Models/User.php` |

---

## 3. Route Adalah Pintu Masuk Semua Logic

Mulai selalu dari:

```bash
php artisan route:list
```

Untuk fokus ke modul tertentu:

```bash
php artisan route:list --path=pelaut
php artisan route:list --path=verifikasi
php artisan route:list --path=laporan
php artisan route:list --path=admin
```

Di `routes/web.php`, route dibagi menjadi beberapa grup.

### 3.1 Route publik dan login

```php
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route(Auth::user()->dashboardRoute())
        : redirect()->route('login');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
```

Artinya:

- Kalau belum login, user diarahkan ke halaman login.
- Kalau sudah login, user diarahkan ke dashboard sesuai role.
- Logic dashboard tujuan ada di `User::dashboardRoute()`.

### 3.2 Route super admin

```php
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');
    Route::resource('users', UserController::class)->names('admin.users')->except('show');
    Route::resource('wilayah', WilayahController::class)->except('show');
});
```

Maknanya:

- Harus login.
- Harus punya role `super_admin`.
- URL diawali `/admin`.
- Super admin bisa kelola user dan wilayah.

### 3.3 Route pelaut dan dokumen

```php
Route::middleware(['auth', 'role:super_admin,operator_pelaut'])->group(function () {
    Route::get('/pelaut/dashboard', [DashboardController::class, 'pelaut'])->name('pelaut.dashboard');
    Route::get('/pelaut/export', [PelautController::class, 'export'])->name('pelaut.export');
    Route::post('/pelaut/import', [PelautController::class, 'import'])->name('pelaut.import');
    Route::post('/pelaut/{pelaut}/dokumen', [DokumenController::class, 'storePelaut'])->name('pelaut.dokumen.store');
    Route::delete('/dokumen/{dokumen}', [DokumenController::class, 'destroy'])->name('dokumen.destroy');
    Route::resource('pelaut', PelautController::class);
});
```

Maknanya:

- Yang boleh masuk: `super_admin` dan `operator_pelaut`.
- `Route::resource('pelaut', PelautController::class)` otomatis membuat route CRUD:

| Method | URL | Controller |
|---|---|---|
| GET | `/pelaut` | `PelautController::index` |
| GET | `/pelaut/create` | `PelautController::create` |
| POST | `/pelaut` | `PelautController::store` |
| GET | `/pelaut/{pelaut}` | `PelautController::show` |
| GET | `/pelaut/{pelaut}/edit` | `PelautController::edit` |
| PUT/PATCH | `/pelaut/{pelaut}` | `PelautController::update` |
| DELETE | `/pelaut/{pelaut}` | `PelautController::destroy` |

### 3.4 Route verifikasi

```php
Route::middleware(['auth', 'role:super_admin,verifikator'])->prefix('verifikasi')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'verifikasi'])->name('verifikasi.dashboard');
    Route::get('/', [VerifikasiController::class, 'index'])->name('verifikasi.index');
    Route::get('/pelaut/{pelaut}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
    Route::patch('/pelaut/{pelaut}', [VerifikasiController::class, 'updatePelaut'])->name('verifikasi.pelaut.update');
});
```

Maknanya:

- Yang boleh masuk: `super_admin` dan `verifikator`.
- Verifikator tidak memakai `PelautController`.
- Verifikator memakai `VerifikasiController` supaya logic-nya dibatasi hanya untuk verifikasi.

Ini desain penting:

```text
PelautController      = mengelola data inti pelaut
VerifikasiController = mengelola status verifikasi pelaut
```

### 3.5 Route laporan

```php
Route::middleware(['auth', 'role:super_admin,viewer'])->prefix('laporan')->group(function () {
    Route::get('/dashboard', [LaporanController::class, 'dashboard'])->name('laporan.dashboard');
    Route::get('/', [LaporanController::class, 'index'])->name('laporan.index');
});
```

Maknanya:

- Yang boleh masuk: `super_admin` dan `viewer`.
- Modul ini sifatnya baca data, bukan mengubah data.

---

## 4. Middleware Role: Penjaga Pintu

Middleware role ada di:

```text
app/Http/Middleware/RoleMiddleware.php
```

Alias middleware didaftarkan di:

```text
bootstrap/app.php
```

Contoh route:

```php
->middleware('role:super_admin,operator_pelaut')
```

Artinya route ini hanya boleh diakses user dengan role:

- `super_admin`
- `operator_pelaut`

Urutan pengecekan middleware role:

```text
1. Apakah user sudah login?
   Kalau belum, redirect ke login.

2. Apakah status akun user active?
   Kalau tidak active, logout paksa.

3. Apakah role user ada dalam daftar role yang diizinkan?
   Kalau tidak, abort 403.

4. Kalau lolos, request lanjut ke controller.
```

Penting:

Middleware role hanya menjawab pertanyaan besar:

```text
"Role ini boleh masuk modul ini atau tidak?"
```

Middleware tidak cukup untuk aturan detail seperti:

```text
"Operator A boleh edit data pelaut milik Operator B atau tidak?"
```

Aturan detail seperti itu ditangani oleh Policy.

---

## 5. Policy: Penjaga Aksi Detail

Policy pelaut ada di:

```text
app/Policies/PelautPolicy.php
```

Policy ini menjawab pertanyaan yang lebih spesifik:

```text
User ini boleh create pelaut?
User ini boleh update pelaut ini?
User ini boleh delete pelaut ini?
```

Contoh logic `update`:

```php
public function update(User $user, Pelaut $pelaut): bool
{
    if ($user->hasRole('super_admin')) {
        return true;
    }

    return $user->hasRole('operator_pelaut') && $pelaut->user_id === $user->id;
}
```

Maknanya:

- `super_admin` boleh update semua data pelaut.
- `operator_pelaut` hanya boleh update data yang `user_id`-nya sama dengan ID dia.

Di controller, policy dipanggil dengan:

```php
$this->authorize('update', $pelaut);
```

Jadi perlindungannya dua lapis:

```text
Route middleware:
  "Role ini boleh masuk modul pelaut?"

Policy:
  "User ini boleh mengubah record pelaut yang spesifik ini?"
```

---

## 6. Model Adalah Representasi Tabel dan Relasi

Model utama aplikasi:

| Model | Fungsi |
|---|---|
| `User` | Akun login, role, status |
| `Pelaut` | Data inti pelaut |
| `Wilayah` | Master data wilayah |
| `Dokumen` | File dokumen yang diupload |
| `AktivitasLog` | Audit log aksi user |

### 6.1 Model Pelaut

File:

```text
app/Models/Pelaut.php
```

Bagian penting:

```php
protected $fillable = [
    'user_id',
    'wilayah_id',
    'nama_lengkap',
    'nik',
    'nomor_buku_pelaut',
    'tanggal_lahir',
    'jenis_kelamin',
    'alamat',
    'keahlian',
    'status_kerja',
    'status_verifikasi',
    'catatan_verifikasi',
];
```

`$fillable` menentukan kolom mana yang boleh diisi mass-assignment:

```php
Pelaut::create($data);
$pelaut->update($data);
```

Kalau kolom tidak ada di `$fillable`, Laravel tidak akan mengisinya lewat mass assignment.

Relasi `Pelaut`:

```php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

public function wilayah(): BelongsTo
{
    return $this->belongsTo(Wilayah::class);
}

public function dokumens(): MorphMany
{
    return $this->morphMany(Dokumen::class, 'documentable');
}
```

Maknanya:

- Satu pelaut dimiliki satu user/operator.
- Satu pelaut berada di satu wilayah.
- Satu pelaut bisa punya banyak dokumen.

### 6.2 Scope Filter

Masih di `Pelaut.php`, ada:

```php
public function scopeFilter($query, array $filters)
```

Ini membuat kita bisa menulis:

```php
Pelaut::filter($filters)
```

Filter ini dipakai di banyak tempat:

- `PelautController::index`
- `VerifikasiController::index`
- `PelautExport`
- `PelautApiController`

Inilah contoh logic yang dipusatkan di model supaya tidak diulang-ulang di controller.

Bagian paling penting:

```php
$query->when($filters['keyword'] ?? null, function ($q, $keyword) {
    $q->where(function ($sub) use ($keyword) {
        $sub->where('nama_lengkap', 'like', "%{$keyword}%")
            ->orWhere('nik', 'like', "%{$keyword}%")
            ->orWhere('nomor_buku_pelaut', 'like', "%{$keyword}%");
    });
});
```

Maknanya:

- Kalau `keyword` kosong, filter keyword tidak dipakai.
- Kalau `keyword` ada, cari di nama, NIK, atau nomor buku pelaut.
- `orWhere` dibungkus dalam `where(function...)` supaya OR tidak bocor ke filter lain.

---

## 7. Controller Adalah Tempat Logic Fitur

Controller menjembatani route, request, model, dan view.

File controller penting:

| Controller | Fungsi |
|---|---|
| `LoginController` | Login dan logout |
| `DashboardController` | Dashboard per role |
| `PelautController` | CRUD pelaut, import, export |
| `DokumenController` | Upload dan hapus dokumen |
| `VerifikasiController` | Verifikasi data pelaut |
| `LaporanController` | Dashboard dan daftar laporan |
| `Admin/UserController` | CRUD user |
| `WilayahController` | CRUD wilayah |

Cara membaca controller:

```text
1. Lihat nama method.
2. Lihat parameter method.
3. Lihat validasi.
4. Lihat query/model yang dipakai.
5. Lihat data apa yang diubah.
6. Lihat return view/redirect.
```

---

## 8. Alur Lengkap: Login

File utama:

```text
routes/web.php
app/Http/Controllers/Auth/LoginController.php
app/Models/User.php
app/Models/AktivitasLog.php
```

Alur:

```text
GET /login
  -> LoginController::showLoginForm()
  -> tampilkan resources/views/auth/login.blade.php

POST /login
  -> LoginController::login()
  -> validasi email dan password
  -> Auth::attempt()
  -> cek status akun active
  -> session regenerate
  -> AktivitasLog::catat('login')
  -> redirect ke route dari User::dashboardRoute()
```

Yang harus dipahami:

- `Auth::attempt()` mengecek email dan password ke tabel `users`.
- Jika akun tidak active, user dipaksa logout lagi.
- Setelah login, Laravel melakukan `session()->regenerate()` untuk keamanan.
- Dashboard tujuan ditentukan dari role user.

Contoh mapping dashboard:

| Role | Route dashboard |
|---|---|
| `super_admin` | `admin.dashboard` |
| `operator_pelaut` | `pelaut.dashboard` |
| `verifikator` | `verifikasi.dashboard` |
| `viewer` | `laporan.dashboard` |

---

## 9. Alur Lengkap: Menambah Data Pelaut

Ini alur paling penting untuk dipahami.

File utama:

```text
routes/web.php
app/Http/Controllers/PelautController.php
app/Http/Requests/PelautRequest.php
app/Models/Pelaut.php
app/Policies/PelautPolicy.php
app/Models/AktivitasLog.php
resources/views/pelaut/create.blade.php
resources/views/pelaut/_form.blade.php
```

Alur:

```text
GET /pelaut/create
  -> middleware auth dan role
  -> PelautController::create()
  -> authorize create
  -> ambil wilayah active
  -> tampilkan form create

POST /pelaut
  -> middleware auth dan role
  -> PelautController::store()
  -> authorize create
  -> PelautRequest validasi input
  -> ambil data tervalidasi
  -> isi user_id dari Auth::id()
  -> paksa status_verifikasi = pending
  -> Pelaut::create($data)
  -> AktivitasLog::catat('create', 'pelaut', $pelaut->id)
  -> redirect ke pelaut.index
```

Potongan logic penting:

```php
$data = $request->validated();
$data['user_id'] = Auth::id();
$data['status_verifikasi'] = 'pending';

$pelaut = Pelaut::create($data);
```

Makna bisnisnya:

- Operator tidak memilih `user_id`; server otomatis mengisi pemilik data.
- Operator tidak bisa membuat data langsung `valid`; server memaksa status awal `pending`.
- Data baru harus melalui verifikasi.

Pertanyaan latihan:

```text
Kenapa user_id tidak diambil dari input form?
Kenapa status_verifikasi dipaksa pending?
Apa yang terjadi kalau NIK tidak 16 digit?
Apa yang terjadi kalau NIK sudah ada?
```

Jawabannya ada di `PelautRequest` dan `PelautController::store()`.

---

## 10. Alur Lengkap: Menampilkan List Pelaut

File utama:

```text
routes/web.php
app/Http/Controllers/PelautController.php
app/Models/Pelaut.php
resources/views/pelaut/index.blade.php
```

Alur:

```text
GET /pelaut
  -> middleware auth dan role
  -> PelautController::index()
  -> ambil query parameter filter
  -> query Pelaut dengan relasi wilayah dan dokumen
  -> apply scope filter
  -> urutkan terbaru
  -> paginate 10 data
  -> kirim data ke view pelaut.index
```

Logic:

```php
$filters = $request->only(['keyword', 'wilayah_id', 'status_verifikasi', 'status_kerja']);

$pelauts = Pelaut::with(['wilayah', 'dokumens'])
    ->filter($filters)
    ->latest()
    ->paginate(10)
    ->withQueryString();
```

Makna:

- `$request->only(...)` hanya mengambil filter yang dibutuhkan.
- `with(['wilayah', 'dokumens'])` mengambil relasi lebih awal supaya tidak terjadi N+1 query.
- `filter($filters)` memanggil `scopeFilter` di model Pelaut.
- `latest()` mengurutkan data terbaru di atas.
- `paginate(10)` membatasi 10 data per halaman.
- `withQueryString()` menjaga filter tetap terbawa saat pindah halaman.

---

## 11. Alur Lengkap: Edit Data Pelaut

File utama:

```text
routes/web.php
app/Http/Controllers/PelautController.php
app/Http/Requests/PelautRequest.php
app/Policies/PelautPolicy.php
```

Alur:

```text
GET /pelaut/{pelaut}/edit
  -> Laravel mengambil Pelaut berdasarkan ID dari URL
  -> PelautController::edit(Pelaut $pelaut)
  -> authorize update
  -> tampilkan form edit

PUT/PATCH /pelaut/{pelaut}
  -> Laravel mengambil Pelaut berdasarkan ID dari URL
  -> PelautController::update(PelautRequest $request, Pelaut $pelaut)
  -> authorize update
  -> validasi input
  -> update data
  -> catat log
  -> redirect
```

Yang penting:

```php
public function update(PelautRequest $request, Pelaut $pelaut)
{
    $this->authorize('update', $pelaut);
    $pelaut->update($request->validated());
    AktivitasLog::catat('update', 'pelaut', $pelaut->id);
}
```

`Pelaut $pelaut` adalah Route Model Binding. Laravel otomatis melakukan query:

```text
Cari pelaut dengan ID dari URL.
Kalau tidak ketemu, otomatis 404.
```

Policy memastikan:

- Super admin boleh edit semua.
- Operator hanya boleh edit data miliknya.

---

## 12. Alur Lengkap: Hapus Data Pelaut

File utama:

```text
app/Http/Controllers/PelautController.php
app/Models/Pelaut.php
app/Policies/PelautPolicy.php
```

Alur:

```text
DELETE /pelaut/{pelaut}
  -> PelautController::destroy(Pelaut $pelaut)
  -> authorize delete
  -> $pelaut->delete()
  -> AktivitasLog::catat('delete')
  -> redirect
```

Karena `Pelaut` memakai:

```php
use SoftDeletes;
```

Maka:

```php
$pelaut->delete();
```

tidak benar-benar menghapus row dari database. Laravel hanya mengisi kolom
`deleted_at`. Data yang sudah soft delete otomatis tidak muncul di query normal.

Makna bisnis:

- Data bisa "dihapus" dari tampilan.
- Tetapi jejak data masih ada di database.
- Cocok untuk data administratif yang tidak boleh hilang total.

---

## 13. Alur Lengkap: Upload Dokumen Pelaut

File utama:

```text
routes/web.php
app/Http/Controllers/DokumenController.php
app/Models/Pelaut.php
app/Models/Dokumen.php
config/filesystems.php
```

Route:

```php
Route::post('/pelaut/{pelaut}/dokumen', [DokumenController::class, 'storePelaut'])
    ->name('pelaut.dokumen.store');
```

Alur:

```text
POST /pelaut/{pelaut}/dokumen
  -> Laravel ambil Pelaut berdasarkan ID
  -> DokumenController::storePelaut()
  -> validasi jenis dokumen dan file
  -> simpan file ke storage/app/public/dokumen/pelaut
  -> buat record dokumen melalui relasi polymorphic
  -> catat aktivitas upload
  -> redirect balik
```

Konsep penting:

```php
$pelaut->dokumens()->create([...]);
```

Ini otomatis mengisi:

```text
documentable_id
documentable_type
```

Karena relasinya polymorphic:

```php
public function dokumens(): MorphMany
{
    return $this->morphMany(Dokumen::class, 'documentable');
}
```

Kenapa pakai polymorphic?

Supaya tabel `dokumens` bisa dipakai untuk model lain di masa depan, bukan hanya pelaut.
Misalnya nanti ada kapal, nelayan, atau entitas lain yang juga butuh dokumen.

---

## 14. Alur Lengkap: Verifikasi Pelaut

Ini alur terpenting kedua setelah CRUD pelaut.

File utama:

```text
routes/web.php
app/Http/Controllers/VerifikasiController.php
app/Models/Pelaut.php
resources/views/verifikasi/index.blade.php
resources/views/verifikasi/show.blade.php
```

Alur list:

```text
GET /verifikasi
  -> middleware auth dan role super_admin/verifikator
  -> VerifikasiController::index()
  -> default status_verifikasi = pending
  -> query pelaut
  -> tampilkan daftar antrian verifikasi
```

Logic default:

```php
$filters = $request->only(['keyword', 'wilayah_id', 'status_verifikasi']);
$filters['status_verifikasi'] = $filters['status_verifikasi'] ?? 'pending';
```

Maknanya:

- Kalau user tidak memilih filter status, halaman otomatis menampilkan data `pending`.
- Ini masuk akal karena verifikator biasanya ingin melihat antrian yang belum diproses.

Alur update status:

```text
PATCH /verifikasi/pelaut/{pelaut}
  -> VerifikasiController::updatePelaut()
  -> validasi status_verifikasi dan catatan_verifikasi
  -> jika status ditolak/perlu_perbaikan, catatan wajib
  -> update hanya status dan catatan
  -> catat log verifikasi
  -> redirect ke verifikasi.index
```

Logic penting:

```php
$pelaut->update([
    'status_verifikasi'  => $data['status_verifikasi'],
    'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
]);
```

Yang sangat penting:

```text
VerifikasiController tidak mengubah nama, NIK, nomor buku pelaut, alamat, atau data inti lain.
```

Dia hanya mengubah:

```text
status_verifikasi
catatan_verifikasi
```

Inilah alasan kenapa ada controller terpisah. Walaupun tabelnya sama, aktor bisnisnya beda.

---

## 15. Alur Lengkap: Laporan

File utama:

```text
routes/web.php
app/Http/Controllers/LaporanController.php
app/Models/Pelaut.php
resources/views/laporan/dashboard.blade.php
resources/views/laporan/index.blade.php
```

Alur:

```text
GET /laporan
  -> middleware auth dan role super_admin/viewer
  -> LaporanController::index()
  -> ambil filter wilayah, status, tanggal awal, tanggal akhir
  -> query Pelaut
  -> tampilkan laporan
```

Karakter modul laporan:

- Tidak membuat data.
- Tidak mengubah data.
- Hanya membaca dan memfilter data.

Biasanya logic laporan berisi:

```text
where wilayah
where status_verifikasi
where tanggal awal
where tanggal akhir
paginate
count total
```

Kalau ada `(clone $query)`, artinya query dasar dipakai untuk dua kebutuhan berbeda:

```text
1. Ambil data halaman ini
2. Hitung total semua data hasil filter
```

---

## 16. Alur Lengkap: Admin Kelola User

File utama:

```text
routes/web.php
app/Http/Controllers/Admin/UserController.php
app/Models/User.php
resources/views/admin/users
```

Yang mengakses:

```text
super_admin saja
```

Logic penting:

- Membuat user baru.
- Mengatur role user.
- Mengatur status active/inactive.
- Password di-hash.
- Saat update, password boleh kosong agar password lama tidak berubah.
- User tidak boleh menghapus akun sendiri.

Pola yang perlu diperhatikan:

```text
Kalau password update kosong:
  jangan update password

Kalau user yang dihapus adalah user yang sedang login:
  tolak
```

Ini contoh proteksi aksi berbahaya.

---

## 17. Alur Lengkap: Admin Kelola Wilayah

File utama:

```text
routes/web.php
app/Http/Controllers/WilayahController.php
app/Http/Requests/WilayahRequest.php
app/Models/Wilayah.php
```

Yang mengakses:

```text
super_admin saja
```

Logic penting:

- Menambah master wilayah.
- Mengedit master wilayah.
- Menghapus master wilayah.
- Wilayah tidak boleh dihapus jika masih dipakai pelaut.

Proteksi hapus:

```php
if ($wilayah->pelauts()->exists()) {
    // tolak hapus
}
```

Maknanya:

```text
Kalau masih ada pelaut yang memakai wilayah ini, wilayah tidak boleh dihapus.
```

Ini menjaga integritas data.

---

## 18. Form Request: Validasi Dipisah dari Controller

Form Request penting:

```text
app/Http/Requests/PelautRequest.php
app/Http/Requests/WilayahRequest.php
```

Kenapa validasi dipisah?

Supaya controller tidak terlalu penuh. Controller fokus ke alur bisnis, sedangkan aturan
input dikumpulkan di Form Request.

Contoh:

```php
public function store(PelautRequest $request)
{
    $data = $request->validated();
}
```

Kalau validasi gagal:

```text
Laravel otomatis redirect balik ke form dengan error.
Controller tidak lanjut menjalankan create/update.
```

Aturan yang biasanya ada di `PelautRequest`:

- NIK wajib 16 digit.
- NIK harus unik.
- Nomor buku pelaut harus unik.
- Tanggal lahir tidak boleh di masa depan.
- Wilayah harus ada di tabel wilayah.

Saat edit, validasi unik harus mengabaikan data dirinya sendiri. Kalau tidak, NIK miliknya
sendiri akan dianggap duplikat.

---

## 19. View Blade: Tempat Data Ditampilkan

View ada di:

```text
resources/views
```

Struktur penting:

| Folder | Isi |
|---|---|
| `auth` | Halaman login |
| `layouts` | Layout utama |
| `pelaut` | Form, list, detail pelaut |
| `verifikasi` | List dan detail verifikasi |
| `laporan` | Dashboard dan laporan |
| `admin/users` | CRUD user |
| `wilayah` | CRUD wilayah |

Cara membaca view:

```text
1. Lihat controller mengirim variabel apa ke view.
2. Buka file blade yang dirender.
3. Cari variabel tersebut dipakai di mana.
4. Lihat form action mengarah ke route mana.
5. Lihat method form: POST, PUT/PATCH, DELETE.
```

Contoh:

```php
return view('pelaut.index', compact('pelauts', 'wilayahs', 'filters'));
```

Berarti di:

```text
resources/views/pelaut/index.blade.php
```

kamu cari:

```php
$pelauts
$wilayahs
$filters
```

Itu akan menunjukkan data controller dipakai untuk apa.

---

## 20. Database: Baca Migration untuk Tahu Bentuk Data

Migration ada di:

```text
database/migrations
```

File penting:

| Tabel | Migration |
|---|---|
| `users` | `0001_01_01_000000_create_users_table.php` dan add role/status |
| `wilayahs` | `2026_07_08_000002_create_wilayahs_table.php` |
| `pelauts` | `2026_07_08_000003_create_pelauts_table.php` |
| `dokumens` | `2026_07_08_000005_create_dokumens_table.php` |
| `aktivitas_logs` | `2026_07_08_000006_create_aktivitas_logs_table.php` |
| `personal_access_tokens` | Sanctum API token |

Cara memahami data:

```text
Model memberi tahu cara kode memakai data.
Migration memberi tahu struktur database aslinya.
Controller memberi tahu kapan data dibuat/diubah.
View memberi tahu data ditampilkan di mana.
```

Jangan hanya baca model. Selalu cocokkan dengan migration.

---

## 21. Audit Log: Jejak Aktivitas User

File:

```text
app/Models/AktivitasLog.php
```

Pola pemakaian:

```php
AktivitasLog::catat('create', 'pelaut', $pelaut->id);
AktivitasLog::catat('update', 'pelaut', $pelaut->id);
AktivitasLog::catat('delete', 'pelaut', $pelaut->id);
AktivitasLog::catat('verifikasi:valid', 'pelaut', $pelaut->id);
```

Maknanya:

```text
Setiap aksi penting dicatat:
siapa user-nya,
apa aksinya,
entitas apa yang terkena,
ID entitasnya,
IP address,
waktu kejadian.
```

Ini penting untuk sistem administrasi karena perubahan data harus bisa dilacak.

---

## 22. Import dan Export

File:

```text
app/Exports/PelautExport.php
app/Imports/PelautImport.php
app/Http/Controllers/PelautController.php
```

### 22.1 Export

Alur:

```text
GET /pelaut/export
  -> PelautController::export()
  -> ambil filter aktif dari request
  -> PelautExport($filters)
  -> Excel::download()
```

Penting:

```text
Export mengikuti filter yang sedang aktif di halaman list.
```

Kalau user sedang filter wilayah tertentu, file export juga mengikuti filter itu.

### 22.2 Import

Alur:

```text
POST /pelaut/import
  -> validasi file
  -> Excel::import(new PelautImport(), file)
  -> setiap baris dicek
  -> data valid disimpan
  -> data invalid dikumpulkan alasan gagalnya
  -> redirect dengan ringkasan sukses/gagal
```

Import didesain defensif:

- Baris valid tetap masuk.
- Baris invalid dilewati.
- Alasan gagal dikumpulkan.
- Tidak satu file langsung gagal semua hanya karena satu baris rusak.

---

## 23. API Sanctum

File:

```text
routes/api.php
app/Http/Controllers/Api/AuthController.php
app/Http/Controllers/Api/PelautApiController.php
```

Route API:

```text
POST /api/login
GET /api/user
POST /api/logout
GET /api/pelaut
GET /api/pelaut/{pelaut}
```

Alur API login:

```text
POST /api/login
  -> cek email dan password
  -> cek status active
  -> createToken()
  -> return token JSON
```

Route lain dijaga:

```php
Route::middleware('auth:sanctum')->group(function () {
    ...
});
```

Artinya harus kirim token:

```text
Authorization: Bearer <token>
```

API berbeda dari web:

| Web | API |
|---|---|
| Pakai session login | Pakai token Sanctum |
| Return view/redirect | Return JSON |
| Cocok untuk browser | Cocok untuk mobile/integrasi |

---

## 24. Cara Debug Supaya Logic Lebih Cepat Paham

### 24.1 Lihat semua route

```bash
php artisan route:list
```

### 24.2 Lihat route modul tertentu

```bash
php artisan route:list --path=pelaut
php artisan route:list --path=verifikasi
php artisan route:list --path=laporan
```

### 24.3 Pakai `dd()`

Contoh di `PelautController::store()`:

```php
$data = $request->validated();
dd($data);
```

Ini akan menghentikan request dan menampilkan isi data.

Pakai `dd()` untuk menjawab pertanyaan:

```text
Input form masuk sebagai apa?
Data setelah validasi isinya apa?
Object model yang diterima controller isinya apa?
```

### 24.4 Pakai query log

Kalau query logging aktif di `AppServiceProvider`, buka log:

```bash
tail -f storage/logs/laravel.log
```

Di PowerShell:

```powershell
Get-Content storage\logs\laravel.log -Wait -Tail 100
```

Lalu klik halaman di browser. Kamu akan melihat query apa yang dijalankan Laravel.

### 24.5 Pakai tinker

Contoh:

```bash
php artisan tinker
```

Lalu:

```php
App\Models\Pelaut::count();
App\Models\User::pluck('email', 'role');
App\Models\Pelaut::with('wilayah')->first();
```

Tinker berguna untuk melihat data dan relasi tanpa membuka browser.

---

## 25. Template Menelusuri Satu Fitur

Gunakan template ini setiap kali mau memahami fitur.

```text
Nama fitur:
URL:
Route name:
HTTP method:
Middleware:
Role yang boleh:
Controller:
Method:
Request validation:
Model utama:
Relasi yang dipakai:
Query yang dijalankan:
Data yang dibuat/diubah:
View yang ditampilkan:
Redirect ke:
Audit log:
Aturan bisnis khusus:
```

Contoh isi untuk tambah pelaut:

```text
Nama fitur: Tambah pelaut
URL: /pelaut
Route name: pelaut.store
HTTP method: POST
Middleware: auth, role:super_admin,operator_pelaut
Role yang boleh: super_admin, operator_pelaut
Controller: PelautController
Method: store
Request validation: PelautRequest
Model utama: Pelaut
Relasi yang dipakai: user, wilayah
Query yang dijalankan: insert into pelauts
Data yang dibuat/diubah: data pelaut baru
View yang ditampilkan: tidak ada, redirect
Redirect ke: pelaut.index
Audit log: create pelaut
Aturan bisnis khusus: user_id dari Auth::id(), status_verifikasi dipaksa pending
```

---

## 26. Urutan Belajar yang Disarankan

Ikuti urutan ini. Jangan lompat-lompat dulu.

### Tahap 1: Pahami peta pintu

Baca:

```text
routes/web.php
routes/api.php
bootstrap/app.php
```

Target paham:

```text
URL mana masuk controller mana.
Role apa boleh akses modul apa.
```

### Tahap 2: Pahami login dan role

Baca:

```text
app/Http/Controllers/Auth/LoginController.php
app/Http/Middleware/RoleMiddleware.php
app/Models/User.php
```

Target paham:

```text
Bagaimana user login.
Bagaimana user diarahkan ke dashboard.
Bagaimana role dicek.
```

### Tahap 3: Pahami Pelaut sebagai domain utama

Baca:

```text
app/Models/Pelaut.php
database/migrations/*create_pelauts_table.php
app/Http/Requests/PelautRequest.php
app/Http/Controllers/PelautController.php
```

Target paham:

```text
Kolom data pelaut.
Validasi data pelaut.
CRUD pelaut.
Filter pelaut.
```

### Tahap 4: Pahami pembatasan akses

Baca:

```text
app/Policies/PelautPolicy.php
app/Providers/AppServiceProvider.php
```

Target paham:

```text
Bedanya middleware role dan policy.
Kenapa operator hanya boleh edit data sendiri.
```

### Tahap 5: Pahami verifikasi

Baca:

```text
app/Http/Controllers/VerifikasiController.php
resources/views/verifikasi
```

Target paham:

```text
Kenapa verifikasi dipisahkan dari CRUD pelaut.
Kenapa verifikator hanya update status dan catatan.
```

### Tahap 6: Pahami dokumen

Baca:

```text
app/Http/Controllers/DokumenController.php
app/Models/Dokumen.php
app/Models/Pelaut.php
database/migrations/*create_dokumens_table.php
```

Target paham:

```text
Upload file disimpan di mana.
Record dokumen berhubungan ke pelaut lewat polymorphic relation.
```

### Tahap 7: Pahami laporan dan dashboard

Baca:

```text
app/Http/Controllers/DashboardController.php
app/Http/Controllers/LaporanController.php
resources/views/laporan
resources/views/admin/dashboard.blade.php
resources/views/pelaut/dashboard.blade.php
resources/views/verifikasi/dashboard.blade.php
```

Target paham:

```text
Data agregat dihitung dari mana.
Dashboard tiap role berbeda fokusnya apa.
```

---

## 27. Ringkasan Pola yang Berulang

Kalau sudah melihat beberapa fitur, kamu akan sadar repo ini mengulang pola berikut:

### 27.1 Route group berdasarkan role

```text
Route dibungkus auth dan role.
```

### 27.2 Controller method berdasarkan aksi

```text
index, create, store, show, edit, update, destroy
```

### 27.3 Validasi sebelum simpan

```text
FormRequest atau $request->validate()
```

### 27.4 Model relationship

```text
belongsTo, hasMany, morphMany, morphTo
```

### 27.5 Query filter

```text
when(), scopeFilter(), withQueryString()
```

### 27.6 Eager loading

```text
with(), load()
```

### 27.7 Audit log

```text
AktivitasLog::catat()
```

### 27.8 Authorization dua lapis

```text
Middleware role untuk akses modul.
Policy untuk akses data spesifik.
```

---

## 28. Cara Mengetes Pemahamanmu

Kalau kamu bisa menjawab pertanyaan ini tanpa buka catatan terlalu banyak, berarti logic
repo ini mulai kebaca.

### Pertanyaan dasar

```text
1. Setelah login, siapa yang menentukan user masuk dashboard mana?
2. File apa yang mengecek role user?
3. Apa bedanya RoleMiddleware dan PelautPolicy?
4. Kenapa status_verifikasi data baru selalu pending?
5. Kenapa VerifikasiController tidak memakai PelautRequest?
6. Kenapa verifikator tidak bisa mengubah NIK?
7. Bagaimana sistem tahu pelaut milik operator siapa?
8. Kenapa wilayah yang masih dipakai pelaut tidak boleh dihapus?
9. Dokumen pelaut disimpan sebagai file di mana dan record DB di tabel apa?
10. Kenapa Pelaut model memakai SoftDeletes?
```

### Pertanyaan menengah

```text
1. Kenapa scopeFilter ditaruh di model, bukan di controller?
2. Apa masalah yang diselesaikan oleh eager loading?
3. Kenapa keyword filter memakai where(function...)?
4. Kenapa import memakai pendekatan sebagian berhasil sebagian gagal?
5. Kenapa export harus mengikuti filter aktif?
6. Apa bedanya auth web session dan auth API Sanctum?
```

### Pertanyaan lanjutan

```text
1. Kalau operator A mencoba edit pelaut milik operator B, alur blokirnya terjadi di mana?
2. Kalau akun user dinonaktifkan saat masih punya session aktif, siapa yang mengeluarkan dia?
3. Kalau verifikator menolak data tanpa catatan, logic mana yang mencegah?
4. Kalau halaman list pelaut lambat, file mana yang pertama dicek?
5. Kalau data laporan salah hitung, controller mana dan query mana yang dicek?
```

---

## 29. Latihan Praktik 1 Jam

Kalau mau benar-benar paham, lakukan latihan ini.

### Menit 0-10: Route

Jalankan:

```bash
php artisan route:list --path=pelaut
```

Tulis route CRUD pelaut di kertas atau file catatan.

### Menit 10-25: Tambah pelaut

Telusuri:

```text
pelaut.create
pelaut.store
PelautController::create()
PelautController::store()
PelautRequest
Pelaut model
```

Target:

```text
Paham kenapa data baru statusnya pending.
```

### Menit 25-40: Verifikasi pelaut

Telusuri:

```text
verifikasi.index
verifikasi.show
verifikasi.pelaut.update
VerifikasiController
```

Target:

```text
Paham kenapa verifikator hanya bisa update status dan catatan.
```

### Menit 40-50: Policy

Telusuri:

```text
PelautController::edit()
PelautController::update()
PelautController::destroy()
PelautPolicy::update()
PelautPolicy::delete()
```

Target:

```text
Paham kenapa operator tidak boleh edit data orang lain.
```

### Menit 50-60: View

Telusuri:

```text
resources/views/pelaut/index.blade.php
resources/views/pelaut/_form.blade.php
resources/views/verifikasi/show.blade.php
```

Target:

```text
Paham form mengirim data ke route mana.
```

---

## 30. Kesimpulan Mental Model

Simpan gambaran ini:

```text
Aplikasi ini bukan kumpulan file acak.

Aplikasi ini adalah satu sistem data pelaut dengan 4 sudut pandang:

1. Admin mengatur user dan wilayah.
2. Operator membuat dan mengelola data pelaut.
3. Verifikator mengecek dan memberi status.
4. Viewer membaca laporan.

Semua logic lewat pola Laravel:

Route
  -> Middleware
  -> Controller
  -> Request validation
  -> Model/query
  -> View/redirect
  -> Audit log
```

Kalau bingung saat membaca file, kembali ke pertanyaan ini:

```text
File ini berada di bagian mana dari alur request?
Apakah file ini membuka pintu, menjaga akses, memvalidasi input, menjalankan logic,
mengambil data, menyimpan data, atau menampilkan tampilan?
```

Begitu kamu bisa menjawab itu, codebase ini akan jauh lebih mudah dipahami.

