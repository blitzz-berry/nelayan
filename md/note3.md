# Note 3 - Penjelasan Detail Logic Codebase Sistem Manajemen Pelaut

Dokumen ini dibuat untuk persiapan kalau kamu dites logic dari codebase repo ini.
Fokusnya bukan menghafal semua syntax, tapi bisa menjelaskan:

1. alur request dari URL sampai database,
2. alasan setiap file ada,
3. hubungan antar model,
4. pembatasan akses user,
5. validasi data,
6. upload dokumen,
7. verifikasi,
8. laporan,
9. import/export,
10. API token,
11. audit log.

Catatan konsepnya disesuaikan dengan dokumentasi Laravel 12, terutama bagian:

- Eloquent Relationships
- Eloquent Model
- Validation dan Form Request
- Authorization, Gate, dan Policy
- Sanctum API Token

---

## 1. Gambaran Besar Aplikasi

Repo ini adalah aplikasi Laravel 12 untuk mengelola data pelaut.

Data yang dikelola:

- user login,
- role dan status akun,
- wilayah,
- data pelaut,
- dokumen pelaut,
- status verifikasi,
- laporan,
- token API,
- log aktivitas.

Fitur utama:

- login dan logout,
- redirect dashboard sesuai role,
- CRUD user,
- CRUD wilayah,
- CRUD pelaut,
- upload dokumen,
- hapus dokumen,
- verifikasi data pelaut,
- laporan dengan filter,
- import Excel/CSV,
- export Excel,
- API dengan token Sanctum,
- audit log.

File utama untuk memahami gambaran besar:

- `README.md`
- `routes/web.php`
- `routes/api.php`
- `app/Models/User.php`
- `app/Models/Pelaut.php`
- `app/Models/Wilayah.php`
- `app/Models/Dokumen.php`
- `app/Models/AktivitasLog.php`

Cara menjelaskan saat ditanya:

```text
Aplikasi ini adalah sistem manajemen pelaut. User login sesuai role.
Setiap role punya akses berbeda. Data utama adalah pelaut, wilayah, dan dokumen.
Pelaut bisa dibuat operator atau super admin, lalu diverifikasi oleh verifikator.
Data yang sudah masuk bisa difilter, dilaporkan, diekspor, dan diakses lewat API.
```

---

## 2. Role dan Hak Akses

Role yang dipakai:

- `super_admin`
- `operator_pelaut`
- `verifikator`
- `viewer`

Makna tiap role:

### `super_admin`

Role paling tinggi.

Bisa mengakses:

- dashboard admin,
- manajemen user,
- wilayah,
- data pelaut,
- dokumen,
- verifikasi,
- laporan.

File terkait:

- `routes/web.php`
- `app/Http/Middleware/RoleMiddleware.php`
- `app/Models/User.php`
- `database/seeders/UserSeeder.php`

### `operator_pelaut`

Role untuk mengelola data pelaut.

Bisa mengakses:

- dashboard pelaut,
- daftar pelaut,
- tambah pelaut,
- edit pelaut tertentu,
- hapus pelaut tertentu,
- upload dokumen,
- import/export pelaut.

Catatan penting:

Operator tidak selalu bebas mengubah semua data. Di policy, operator hanya boleh
update/delete data pelaut miliknya sendiri.

File terkait:

- `routes/web.php`
- `app/Policies/PelautPolicy.php`
- `app/Http/Controllers/PelautController.php`

### `verifikator`

Role untuk mengecek data.

Bisa mengakses:

- dashboard verifikasi,
- daftar data yang perlu diverifikasi,
- detail pelaut,
- ubah status verifikasi,
- isi catatan verifikasi.

Tidak boleh mengubah data inti pelaut seperti NIK, nama, nomor buku pelaut,
alamat, dan wilayah.

File terkait:

- `routes/web.php`
- `app/Http/Controllers/VerifikasiController.php`
- `resources/views/verifikasi/show.blade.php`

### `viewer`

Role pembaca laporan.

Bisa mengakses:

- dashboard laporan,
- halaman laporan,
- filter laporan.

Tidak punya akses CRUD data inti.

File terkait:

- `routes/web.php`
- `app/Http/Controllers/LaporanController.php`

Cara menjelaskan saat ditanya:

```text
Role disimpan di kolom role pada tabel users. Route web membatasi akses dengan
middleware role. Kalau user bukan role yang sesuai, akses ditolak. Selain itu,
untuk data pelaut ada policy yang membatasi aksi sampai level data.
```

---

## 3. Alur Request Laravel di Repo Ini

Alur umum aplikasi web:

```text
User buka URL
-> routes/web.php
-> middleware auth dan role
-> controller
-> request validation jika ada
-> model Eloquent
-> database
-> view Blade
-> response HTML ke browser
```

Alur umum API:

```text
Client hit endpoint API
-> routes/api.php
-> middleware auth:sanctum jika protected
-> controller API
-> model Eloquent
-> response JSON
```

Contoh web:

```text
GET /pelaut
-> routes/web.php
-> PelautController@index
-> Pelaut::with(...)->filter(...)->paginate(...)
-> resources/views/pelaut/index.blade.php
```

Contoh API:

```text
GET /api/pelaut
-> routes/api.php
-> auth:sanctum
-> PelautApiController@index
-> Pelaut::with('wilayah')->filter(...)->paginate(15)
-> JSON
```

File terkait:

- `routes/web.php`
- `routes/api.php`
- `app/Http/Controllers/PelautController.php`
- `app/Http/Controllers/Api/PelautApiController.php`

---

## 4. Route Web

Route web ada di:

- `routes/web.php`

Route web dipakai untuk halaman browser yang mengembalikan view Blade.

Bagian penting:

```php
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route(Auth::user()->dashboardRoute())
        : redirect()->route('login');
});
```

Artinya:

- kalau user sudah login, arahkan ke dashboard sesuai role,
- kalau belum login, arahkan ke login.

Route auth:

```php
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
```

Artinya:

- `GET /login` untuk menampilkan form,
- `POST /login` untuk memproses login,
- `POST /logout` untuk logout dan wajib sudah login.

Route admin:

```php
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');
    Route::resource('users', UserController::class)->names('admin.users')->except('show');
    Route::resource('wilayah', WilayahController::class)->except('show');
});
```

Artinya:

- semua route di grup ini wajib login,
- semua route di grup ini hanya untuk `super_admin`,
- URL diawali `/admin`,
- resource user dan wilayah dibuat otomatis.

Route pelaut:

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

Artinya:

- hanya `super_admin` dan `operator_pelaut`,
- ada route khusus export,
- ada route khusus import,
- ada route upload dokumen,
- ada route hapus dokumen,
- `Route::resource('pelaut', ...)` membuat route CRUD otomatis.

`Route::resource()` membuat route seperti:

```text
GET /pelaut             -> index
GET /pelaut/create      -> create
POST /pelaut            -> store
GET /pelaut/{pelaut}    -> show
GET /pelaut/{pelaut}/edit -> edit
PUT/PATCH /pelaut/{pelaut} -> update
DELETE /pelaut/{pelaut} -> destroy
```

Cara menjelaskan saat ditanya:

```text
Route adalah pintu masuk aplikasi. File web.php menentukan URL mana masuk ke
controller mana. Di repo ini route juga langsung diberi middleware auth dan role,
jadi sebelum controller jalan, Laravel memastikan user sudah login dan role-nya
cocok.
```

---

## 5. Route API

Route API ada di:

- `routes/api.php`

Isi penting:

```php
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/pelaut', [PelautApiController::class, 'index']);
    Route::get('/pelaut/{pelaut}', [PelautApiController::class, 'show']);
});
```

Artinya:

- `POST /api/login` bebas token karena dipakai untuk mendapatkan token,
- endpoint di dalam `auth:sanctum` wajib membawa Bearer token,
- API mengembalikan JSON, bukan halaman Blade.

Cara menjelaskan:

```text
API tidak memakai form session browser. Client login lewat /api/login,
mendapat token Sanctum, lalu token itu dikirim sebagai Authorization: Bearer ...
untuk endpoint protected seperti /api/pelaut.
```

File terkait:

- `routes/api.php`
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/PelautApiController.php`

---

## 6. Login, Logout, dan Session

File utama:

- `app/Http/Controllers/Auth/LoginController.php`
- `app/Models/User.php`
- `resources/views/auth/login.blade.php`

### `showLoginForm()`

Method ini menampilkan form login.

Logic:

```php
if (Auth::check()) {
    return redirect()->route(Auth::user()->dashboardRoute());
}

return view('auth.login');
```

Artinya:

- kalau user sudah login, tidak perlu lihat login lagi,
- langsung redirect ke dashboard sesuai role,
- kalau belum login, tampilkan view login.

### `login()`

Logic utama:

1. validasi email dan password,
2. coba login dengan `Auth::attempt()`,
3. kalau gagal, kirim error,
4. kalau akun tidak active, logout lagi,
5. regenerate session,
6. catat audit log login,
7. redirect ke dashboard sesuai role.

Kenapa session regenerate penting?

Saat login berhasil, session id diganti untuk mengurangi risiko session fixation.
Jadi session lama tidak dipakai terus.

### `logout()`

Logic utama:

1. catat aktivitas logout,
2. `Auth::logout()`,
3. invalidate session,
4. regenerate CSRF token,
5. redirect ke login.

Cara menjelaskan:

```text
Login web memakai session Laravel. Setelah email dan password valid, Laravel
membuat session login. Lalu aplikasi memanggil dashboardRoute() dari model User
untuk menentukan dashboard mana yang sesuai role.
```

---

## 7. Model `User`

File:

- `app/Models/User.php`

Model `User` mewakili tabel `users`.

Bagian penting:

```php
use HasApiTokens, HasFactory, Notifiable;
```

Artinya:

- `HasApiTokens`: user bisa membuat token Sanctum,
- `HasFactory`: user bisa dibuat lewat factory saat testing/seeding,
- `Notifiable`: user bisa menerima notifikasi Laravel.

### `$fillable`

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'role',
    'status',
];
```

`$fillable` adalah daftar field yang boleh diisi mass assignment.

Mass assignment contohnya:

```php
User::create($data);
```

Tanpa `$fillable`, Laravel mencegah field sembarang masuk ke database. Ini
melindungi aplikasi dari input yang tidak sengaja atau berbahaya.

### `$hidden`

```php
protected $hidden = [
    'password',
    'remember_token',
];
```

Artinya field ini disembunyikan saat model diubah menjadi array/JSON.
Password tidak boleh ikut muncul di response.

### `casts()`

```php
'password' => 'hashed',
```

Artinya saat password disimpan lewat model, Laravel otomatis melakukan hashing.

### Relasi `pelauts()`

```php
public function pelauts(): HasMany
{
    return $this->hasMany(Pelaut::class);
}
```

Artinya satu user bisa memiliki banyak data pelaut.

Contoh di repo:

- operator membuat data pelaut,
- `PelautController@store` menyimpan `user_id = Auth::id()`,
- dari user bisa diakses semua pelaut miliknya.

Contoh konsep:

```php
$user = User::find(1);
$pelauts = $user->pelauts;
```

### Relasi `aktivitasLogs()`

```php
public function aktivitasLogs(): HasMany
{
    return $this->hasMany(AktivitasLog::class);
}
```

Artinya satu user bisa punya banyak catatan aktivitas.

### `hasRole()`

```php
public function hasRole(string|array $roles): bool
{
    return in_array($this->role, (array) $roles, true);
}
```

Method ini mengecek apakah role user cocok.

Contoh:

```php
$user->hasRole('super_admin');
$user->hasRole(['super_admin', 'operator_pelaut']);
```

### `dashboardRoute()`

Method ini menentukan dashboard sesuai role.

Mapping:

```text
super_admin     -> admin.dashboard
operator_pelaut -> pelaut.dashboard
verifikator     -> verifikasi.dashboard
viewer          -> laporan.dashboard
```

Cara menjelaskan:

```text
User model bukan cuma menyimpan data akun. Di repo ini User juga punya logic
kecil untuk mengecek role dan menentukan dashboard setelah login.
```

---

## 8. Apa Itu Eloquent Relationship?

Dalam Laravel 12, relationship adalah method pada model Eloquent untuk
menjelaskan hubungan antar tabel.

Contoh hubungan:

```text
User punya banyak Pelaut
Pelaut dimiliki oleh User
Wilayah punya banyak Pelaut
Pelaut dimiliki oleh Wilayah
Pelaut punya banyak Dokumen
Dokumen dimiliki oleh model documentable
```

Kenapa relationship penting?

Karena dengan relationship, kita tidak perlu menulis join manual terus-menerus.
Laravel bisa mengambil data terkait dengan cara yang rapi.

Contoh:

```php
$pelaut = Pelaut::with('wilayah')->first();
echo $pelaut->wilayah->nama_wilayah;
```

Tanpa relationship, kita harus query wilayah secara manual berdasarkan
`wilayah_id`.

File relationship di repo:

- `app/Models/User.php`
- `app/Models/Wilayah.php`
- `app/Models/Pelaut.php`
- `app/Models/Dokumen.php`
- `app/Models/AktivitasLog.php`

---

## 9. Apa Itu `hasMany`?

`hasMany` dipakai saat satu data induk punya banyak data anak.

Pola database:

```text
parents.id = children.parent_id
```

Contoh umum:

```text
Satu User punya banyak Pelaut.
Satu Wilayah punya banyak Pelaut.
Satu User punya banyak AktivitasLog.
```

Di repo ini:

```php
// app/Models/User.php
public function pelauts(): HasMany
{
    return $this->hasMany(Pelaut::class);
}
```

Artinya:

```text
users.id dicocokkan dengan pelauts.user_id
```

Contoh:

```php
$user = User::find(1);
$dataPelautMilikUser = $user->pelauts;
```

Relasi lain:

```php
// app/Models/Wilayah.php
public function pelauts(): HasMany
{
    return $this->hasMany(Pelaut::class);
}
```

Artinya:

```text
wilayahs.id dicocokkan dengan pelauts.wilayah_id
```

Contoh:

```php
$wilayah = Wilayah::find(1);
$pelautDiWilayahIni = $wilayah->pelauts;
```

Relasi audit:

```php
// app/Models/User.php
public function aktivitasLogs(): HasMany
{
    return $this->hasMany(AktivitasLog::class);
}
```

Artinya:

```text
users.id dicocokkan dengan aktivitas_logs.user_id
```

Cara menjelaskan:

```text
hasMany dipakai di model induk. Kalau satu user bisa membuat banyak pelaut,
maka User hasMany Pelaut. Foreign key-nya ada di tabel anak, yaitu pelauts.user_id.
```

---

## 10. Apa Itu `belongsTo`?

`belongsTo` adalah kebalikan dari `hasMany`.

Dipakai saat model anak menunjuk ke satu model induk.

Pola database:

```text
children.parent_id -> parents.id
```

Di repo ini:

```php
// app/Models/Pelaut.php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
```

Artinya:

```text
pelauts.user_id menunjuk ke users.id
```

Contoh:

```php
$pelaut = Pelaut::find(1);
$pembuat = $pelaut->user;
```

Relasi wilayah:

```php
// app/Models/Pelaut.php
public function wilayah(): BelongsTo
{
    return $this->belongsTo(Wilayah::class);
}
```

Artinya:

```text
pelauts.wilayah_id menunjuk ke wilayahs.id
```

Contoh:

```php
$pelaut = Pelaut::with('wilayah')->find(1);
echo $pelaut->wilayah->nama_wilayah;
```

Relasi audit log:

```php
// app/Models/AktivitasLog.php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
```

Artinya:

```text
aktivitas_logs.user_id menunjuk ke users.id
```

Cara menjelaskan:

```text
belongsTo dipakai di model yang menyimpan foreign key. Pelaut punya kolom
user_id dan wilayah_id, jadi Pelaut belongsTo User dan belongsTo Wilayah.
```

---

## 11. Perbedaan `hasMany` dan `belongsTo`

Perbandingan:

```text
hasMany:
- ditulis di model induk
- artinya satu induk punya banyak anak
- foreign key ada di tabel anak

belongsTo:
- ditulis di model anak
- artinya anak dimiliki satu induk
- foreign key ada di tabel model ini sendiri
```

Contoh di repo:

```text
User hasMany Pelaut
Pelaut belongsTo User

Wilayah hasMany Pelaut
Pelaut belongsTo Wilayah
```

Kalau ditanya bedanya:

```text
hasMany menjawab: data ini punya anak apa saja?
belongsTo menjawab: data ini milik siapa?
```

Contoh:

```php
$user->pelauts;     // hasMany, semua pelaut milik user
$pelaut->user;      // belongsTo, user pemilik/pembuat pelaut ini
$wilayah->pelauts;  // hasMany, semua pelaut di wilayah ini
$pelaut->wilayah;   // belongsTo, wilayah pelaut ini
```

---

## 12. Apa Itu Polymorphic Relationship?

Polymorphic relationship adalah relasi yang membuat satu tabel bisa dimiliki
oleh lebih dari satu jenis model.

Di repo ini contohnya tabel `dokumens`.

Migration:

```php
$table->morphs('documentable');
```

Laravel membuat dua kolom:

```text
documentable_id
documentable_type
```

Maknanya:

- `documentable_id`: id data pemilik dokumen,
- `documentable_type`: nama class model pemilik dokumen.

Saat ini dokumen dipakai untuk pelaut.

Contoh data kira-kira:

```text
id: 1
documentable_id: 5
documentable_type: App\Models\Pelaut
jenis_dokumen: KTP
path_file: dokumen/pelaut/xxx.pdf
```

Artinya:

```text
Dokumen ini milik Pelaut dengan id 5.
```

Kenapa tidak pakai `pelaut_id` saja?

Karena polymorphic lebih fleksibel. Kalau nanti sistem punya entitas lain,
misalnya kapal atau perusahaan, tabel `dokumens` tetap bisa dipakai tanpa
membuat tabel dokumen baru.

Cara menjelaskan:

```text
Polymorphic dipakai ketika satu model seperti Dokumen bisa dimiliki oleh banyak
jenis model. Di repo ini dokumen sekarang milik Pelaut, tapi struktur morphs
membuat dokumen bisa dipakai ulang untuk model lain di masa depan.
```

File terkait:

- `database/migrations/2026_07_08_000005_create_dokumens_table.php`
- `app/Models/Pelaut.php`
- `app/Models/Dokumen.php`
- `app/Http/Controllers/DokumenController.php`

---

## 13. Apa Itu `morphMany`?

`morphMany` dipakai di model pemilik yang bisa punya banyak data polymorphic.

Di repo ini:

```php
// app/Models/Pelaut.php
public function dokumens(): MorphMany
{
    return $this->morphMany(Dokumen::class, 'documentable');
}
```

Artinya:

```text
Satu Pelaut bisa punya banyak Dokumen.
Relasinya memakai kolom documentable_id dan documentable_type.
```

Contoh:

```php
$pelaut = Pelaut::find(1);
$dokumens = $pelaut->dokumens;
```

Saat upload dokumen:

```php
$pelaut->dokumens()->create([
    'jenis_dokumen'  => $data['jenis_dokumen'],
    'nama_file'      => $file->getClientOriginalName(),
    'path_file'      => $path,
    'status_dokumen' => 'pending',
]);
```

Laravel otomatis mengisi:

```text
documentable_id = id pelaut
documentable_type = App\Models\Pelaut
```

Cara menjelaskan:

```text
morphMany mirip hasMany, tapi foreign key-nya polymorphic. Pelaut punya banyak
dokumen, dan Laravel tahu dokumen itu milik Pelaut lewat documentable_id dan
documentable_type.
```

---

## 14. Apa Itu `morphTo`?

`morphTo` dipakai di model polymorphic yang ingin kembali ke pemiliknya.

Di repo ini:

```php
// app/Models/Dokumen.php
public function documentable(): MorphTo
{
    return $this->morphTo();
}
```

Artinya:

```text
Dokumen bisa mencari siapa pemiliknya berdasarkan documentable_type dan
documentable_id.
```

Contoh:

```php
$dokumen = Dokumen::find(1);
$pemilik = $dokumen->documentable;
```

Kalau `documentable_type` bernilai `App\Models\Pelaut`, maka `$pemilik` adalah
object `Pelaut`.

Cara menjelaskan:

```text
morphTo adalah sisi kebalikan dari morphMany. Kalau Pelaut memakai morphMany
untuk mengambil dokumennya, Dokumen memakai morphTo untuk mengambil pemiliknya.
```

---

## 15. Relasi Lengkap di Repo Ini

Peta relasi:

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

Versi database:

```text
users.id -> pelauts.user_id
users.id -> aktivitas_logs.user_id
wilayahs.id -> pelauts.wilayah_id
pelauts.id + App\Models\Pelaut -> dokumens.documentable_id + dokumens.documentable_type
```

Kalau ditanya relasi:

```text
Data pelaut punya pembuat yaitu user, punya wilayah, dan punya banyak dokumen.
User bisa membuat banyak pelaut dan banyak aktivitas log. Wilayah bisa memiliki
banyak pelaut. Dokumen dibuat polymorphic supaya bisa dimiliki Pelaut dan
potensial model lain.
```

---

## 16. Eager Loading dan Masalah N+1

Eager loading berarti mengambil data relasi dari awal memakai `with()`.

Contoh:

```php
$pelauts = Pelaut::with(['wilayah', 'dokumens'])
    ->filter($filters)
    ->latest()
    ->paginate(10);
```

File:

- `app/Http/Controllers/PelautController.php`

Kenapa ini penting?

Tanpa eager loading:

```text
Query 1: ambil 10 pelaut
Query 2: ambil wilayah pelaut 1
Query 3: ambil wilayah pelaut 2
Query 4: ambil wilayah pelaut 3
...
```

Ini disebut masalah N+1.

Dengan eager loading:

```text
Query 1: ambil 10 pelaut
Query 2: ambil semua wilayah yang dibutuhkan
Query 3: ambil semua dokumen yang dibutuhkan
```

Lebih efisien.

Cara menjelaskan:

```text
with() dipakai supaya relasi diambil di awal. Di list pelaut, controller butuh
wilayah dan dokumen, jadi dipakai eager loading untuk menghindari query berulang
saat view melakukan looping.
```

---

## 17. Dynamic Relationship Property vs Relationship Method

Di Laravel, relasi bisa diakses dua cara.

### Sebagai property

```php
$pelaut->wilayah;
```

Ini mengambil object wilayah.

### Sebagai method/query builder

```php
$pelaut->dokumens()->where('status_dokumen', 'pending')->get();
```

Ini dipakai kalau ingin menambah kondisi query.

Contoh di repo:

```php
$pelaut->dokumens()->create([...]);
```

Kenapa pakai method `dokumens()` saat create?

Karena Laravel perlu membuat record baru melalui relasi. Dengan begitu Laravel
otomatis mengisi field relasi polymorphic.

Cara menjelaskan:

```text
Kalau hanya mengambil data, bisa pakai property seperti $pelaut->wilayah.
Kalau ingin membangun query atau create lewat relasi, pakai method seperti
$pelaut->dokumens()->create().
```

---

## 18. Model `Pelaut`

File:

- `app/Models/Pelaut.php`

Model ini mewakili tabel `pelauts`.

Trait:

```php
use HasFactory, SoftDeletes;
```

Artinya:

- `HasFactory`: bisa dibuat lewat factory,
- `SoftDeletes`: data tidak langsung dihapus permanen.

### `$fillable`

Field yang boleh diisi:

```text
user_id
wilayah_id
nama_lengkap
nik
nomor_buku_pelaut
tanggal_lahir
jenis_kelamin
alamat
keahlian
status_kerja
status_verifikasi
catatan_verifikasi
```

Kenapa penting?

Karena controller memakai:

```php
Pelaut::create($data);
```

Laravel hanya mengizinkan field yang ada di `$fillable` masuk ke database.

### `$casts`

```php
protected $casts = [
    'tanggal_lahir' => 'date',
];
```

Artinya field `tanggal_lahir` otomatis diperlakukan sebagai object date oleh
Laravel, sehingga bisa diformat dengan mudah.

### `scopeFilter()`

```php
public function scopeFilter($query, array $filters)
```

Ini local scope Eloquent.

Local scope adalah method query reusable. Di Laravel, nama method diawali
`scope`, tapi saat dipanggil cukup pakai nama setelah `scope`.

Contoh:

```php
Pelaut::filter($filters)->get();
```

Bukan:

```php
Pelaut::scopeFilter($filters)->get();
```

Filter yang didukung:

- `keyword`
- `wilayah_id`
- `status_verifikasi`
- `status_kerja`

Logic keyword:

```text
cari keyword pada nama_lengkap, nik, atau nomor_buku_pelaut
```

Cara menjelaskan:

```text
Pelaut adalah model utama. Di dalamnya ada fillable untuk mass assignment,
casts untuk tanggal lahir, soft delete, relasi user, wilayah, dokumen, dan scope
filter supaya query list bisa dipakai ulang oleh web dan API.
```

---

## 19. Soft Delete

Soft delete berarti data tidak langsung dihapus permanen.

Di migration:

```php
$table->softDeletes();
```

Ini menambahkan kolom:

```text
deleted_at
```

Di model:

```php
use SoftDeletes;
```

Saat controller memanggil:

```php
$pelaut->delete();
```

Laravel mengisi `deleted_at`, bukan menghapus row secara fisik.

Keuntungan:

- data bisa dipulihkan,
- riwayat tidak langsung hilang,
- aman untuk data penting.

Efeknya:

Query normal:

```php
Pelaut::all();
```

tidak menampilkan data yang soft deleted.

Kalau ingin termasuk data terhapus:

```php
Pelaut::withTrashed()->get();
```

Di repo ini `withTrashed()` dipakai saat import untuk memastikan NIK atau nomor
buku pelaut tidak duplikat bahkan dengan data yang pernah dihapus.

File terkait:

- `app/Models/Pelaut.php`
- `database/migrations/2026_07_08_000003_create_pelauts_table.php`
- `app/Imports/PelautImport.php`

Cara menjelaskan:

```text
Soft delete membuat data pelaut tidak langsung hilang. Saat delete, Laravel
mengisi deleted_at. Ini cocok untuk data penting karena masih bisa dilacak atau
dipulihkan.
```

---

## 20. Migration dan Struktur Tabel

Migration adalah file yang mendefinisikan struktur database.

Tabel penting:

### `users`

Menyimpan akun login.

Kolom tambahan:

- `role`
- `status`

File:

- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/2026_07_08_000001_add_role_status_to_users_table.php`

### `wilayahs`

Menyimpan data wilayah.

Kolom:

- `kode_wilayah`
- `nama_wilayah`
- `provinsi`
- `kabupaten_kota`
- `status`

File:

- `database/migrations/2026_07_08_000002_create_wilayahs_table.php`

### `pelauts`

Menyimpan data utama pelaut.

Kolom penting:

- `user_id`
- `wilayah_id`
- `nama_lengkap`
- `nik`
- `nomor_buku_pelaut`
- `tanggal_lahir`
- `jenis_kelamin`
- `alamat`
- `keahlian`
- `status_kerja`
- `status_verifikasi`
- `catatan_verifikasi`
- `deleted_at`

File:

- `database/migrations/2026_07_08_000003_create_pelauts_table.php`

### `dokumens`

Menyimpan metadata dokumen.

Kolom:

- `documentable_id`
- `documentable_type`
- `jenis_dokumen`
- `nama_file`
- `path_file`
- `status_dokumen`

File:

- `database/migrations/2026_07_08_000005_create_dokumens_table.php`

### `aktivitas_logs`

Menyimpan audit log.

Kolom:

- `user_id`
- `aktivitas`
- `modul`
- `data_id`
- `ip_address`

File:

- `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`

### `personal_access_tokens`

Menyimpan token API Sanctum.

File:

- `database/migrations/2026_07_08_032545_create_personal_access_tokens_table.php`

Cara menjelaskan:

```text
Migration adalah blueprint database. Dari migration kita bisa tahu struktur
tabel, foreign key, enum, unique constraint, nullable field, dan soft delete.
```

---

## 21. Foreign Key dan Constraint

Foreign key adalah kolom yang menghubungkan satu tabel ke tabel lain.

Contoh di tabel `pelauts`:

```php
$table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('wilayah_id')->constrained('wilayahs')->cascadeOnDelete();
```

Makna `user_id`:

- boleh `null`,
- menunjuk ke `users.id`,
- kalau user dihapus, `user_id` menjadi `null`.

Makna `wilayah_id`:

- wajib ada,
- menunjuk ke `wilayahs.id`,
- kalau wilayah dihapus, pelaut ikut terhapus secara cascade.

Catatan:

Controller wilayah tetap punya proteksi agar wilayah yang masih dipakai tidak
sembarang dihapus. Jadi meski database punya aturan cascade, aplikasi mencoba
mencegah hapus wilayah yang masih punya pelaut.

File:

- `database/migrations/2026_07_08_000003_create_pelauts_table.php`
- `app/Http/Controllers/WilayahController.php`

Cara menjelaskan:

```text
Foreign key menjaga relasi antar tabel. Pelaut punya user_id untuk pembuat dan
wilayah_id untuk lokasi wilayah. Constraint memastikan data tidak menunjuk ke
record yang tidak ada.
```

---

## 22. Form Request

Form Request adalah class khusus Laravel untuk validasi request.

Di repo ini:

- `app/Http/Requests/PelautRequest.php`
- `app/Http/Requests/WilayahRequest.php`

Kenapa tidak validasi langsung di controller?

Supaya controller lebih bersih. Controller fokus ke alur fitur, Form Request
fokus ke aturan input.

### `PelautRequest`

Validasi penting:

```text
nama_lengkap: required, string, min 3, max 150
nik: required, 16 digit, unique
nomor_buku_pelaut: required, unique
tanggal_lahir: required, date, tidak boleh masa depan
jenis_kelamin: L atau P
alamat: required
wilayah_id: wajib ada di tabel wilayahs
status_kerja: aktif, tidak_aktif, mencari_kerja, kontrak
```

Kenapa NIK harus 16 digit?

Karena NIK Indonesia berjumlah 16 digit. Validasi ini mencegah data identitas
yang tidak valid.

Kenapa nomor buku pelaut unique?

Karena nomor buku adalah identitas dokumen pelaut. Satu nomor tidak boleh
dipakai dua pelaut.

Kenapa tanggal lahir tidak boleh masa depan?

Karena tanggal lahir adalah tanggal historis. Kalau di masa depan, data tidak
logis.

### `WilayahRequest`

Validasi penting:

```text
nama_wilayah: required
kode_wilayah: required, unique
provinsi: required
kabupaten_kota: required
status: active atau inactive
```

Cara menjelaskan:

```text
Form Request memisahkan validasi dari controller. Saat PelautController menerima
PelautRequest, data yang dipakai controller sudah melewati rules seperti NIK 16
digit, nomor buku unik, dan wilayah harus ada.
```

---

## 23. Controller

Controller adalah tempat logic alur fitur.

Controller tidak seharusnya menyimpan semua konsep aplikasi, tapi mengatur:

- ambil request,
- validasi,
- panggil model,
- simpan data,
- redirect,
- kirim response.

Controller utama:

- `LoginController`
- `UserController`
- `WilayahController`
- `PelautController`
- `DokumenController`
- `VerifikasiController`
- `DashboardController`
- `LaporanController`
- `Api/AuthController`
- `Api/PelautApiController`

Cara menjelaskan:

```text
Route menentukan controller mana yang jalan. Controller lalu mengatur alur fitur:
validasi input, query model, simpan database, catat log, dan mengembalikan view
atau JSON.
```

---

## 24. CRUD Pelaut End-to-End

File utama:

- `routes/web.php`
- `app/Http/Controllers/PelautController.php`
- `app/Http/Requests/PelautRequest.php`
- `app/Models/Pelaut.php`
- `resources/views/pelaut/index.blade.php`
- `resources/views/pelaut/create.blade.php`
- `resources/views/pelaut/edit.blade.php`
- `resources/views/pelaut/show.blade.php`
- `resources/views/pelaut/_form.blade.php`

### List pelaut

Alur:

```text
GET /pelaut
-> PelautController@index
-> ambil filter dari query parameter
-> Pelaut::with(['wilayah', 'dokumens'])
-> filter()
-> latest()
-> paginate(10)
-> view pelaut.index
```

Filter:

- `keyword`
- `wilayah_id`
- `status_verifikasi`
- `status_kerja`

### Tambah pelaut

Alur:

```text
GET /pelaut/create
-> PelautController@create
-> authorize create
-> ambil wilayah active
-> tampilkan form
```

Saat submit:

```text
POST /pelaut
-> PelautController@store
-> authorize create
-> validasi PelautRequest
-> tambah user_id dari Auth::id()
-> status_verifikasi = pending
-> Pelaut::create($data)
-> AktivitasLog::catat('create', 'pelaut', ...)
-> redirect pelaut.index
```

### Edit pelaut

Alur:

```text
GET /pelaut/{pelaut}/edit
-> authorize update
-> tampilkan form edit
```

Saat submit:

```text
PUT/PATCH /pelaut/{pelaut}
-> validasi PelautRequest
-> authorize update
-> update data
-> catat audit log
-> redirect
```

### Hapus pelaut

Alur:

```text
DELETE /pelaut/{pelaut}
-> authorize delete
-> soft delete
-> catat audit log
-> redirect
```

Cara menjelaskan:

```text
CRUD Pelaut adalah fitur inti. Route resource mengarahkan request ke
PelautController. Create dan update divalidasi oleh PelautRequest. Data disimpan
lewat model Pelaut, relasi wilayah dan dokumen di-load dengan eager loading, dan
setiap aksi penting dicatat ke AktivitasLog.
```

---

## 25. Upload Dokumen End-to-End

File utama:

- `routes/web.php`
- `app/Http/Controllers/DokumenController.php`
- `app/Models/Pelaut.php`
- `app/Models/Dokumen.php`
- `resources/views/pelaut/show.blade.php`

Alur:

```text
User buka detail pelaut
-> pilih jenis dokumen
-> pilih file
-> submit form
-> POST /pelaut/{pelaut}/dokumen
-> DokumenController@storePelaut
-> validasi jenis_dokumen dan file
-> file disimpan ke disk public folder dokumen/pelaut
-> metadata disimpan lewat $pelaut->dokumens()->create()
-> audit log dicatat
-> kembali ke halaman detail
```

Validasi:

```text
jenis_dokumen: required, string, max 100
file: required, pdf/jpg/jpeg/png, max 2048 KB
```

Kenapa pakai `$pelaut->dokumens()->create()`?

Karena dokumen adalah relasi polymorphic. Dengan create lewat relasi, Laravel
otomatis mengisi `documentable_id` dan `documentable_type`.

Hapus dokumen:

```text
DELETE /dokumen/{dokumen}
-> cek file fisik di storage public
-> delete file kalau ada
-> delete record dokumen
-> catat audit log
```

Cara menjelaskan:

```text
Upload dokumen tidak hanya menyimpan file. Sistem juga menyimpan metadata file
ke tabel dokumens. Karena relasinya polymorphic, dokumen tahu pemiliknya lewat
documentable_id dan documentable_type.
```

---

## 26. Verifikasi Pelaut End-to-End

File:

- `routes/web.php`
- `app/Http/Controllers/VerifikasiController.php`
- `resources/views/verifikasi/index.blade.php`
- `resources/views/verifikasi/show.blade.php`
- `app/Models/Pelaut.php`

Alur list:

```text
GET /verifikasi
-> VerifikasiController@index
-> default status_verifikasi pending
-> filter keyword/wilayah/status
-> paginate
-> tampilkan daftar
```

Alur update status:

```text
PATCH /verifikasi/pelaut/{pelaut}
-> VerifikasiController@updatePelaut
-> validasi status_verifikasi dan catatan
-> kalau ditolak/perlu_perbaikan, catatan wajib
-> update status_verifikasi dan catatan_verifikasi
-> catat audit log
-> redirect
```

Status:

- `pending`
- `valid`
- `ditolak`
- `perlu_perbaikan`

Kenapa verifikator tidak edit data inti?

Karena tugas verifikator hanya validasi, bukan menjadi pemilik input data. Ini
membuat tanggung jawab jelas:

```text
Operator: input dan perbaiki data
Verifikator: cek dan beri status
Super admin: bisa akses semua
```

Cara menjelaskan:

```text
Verifikasi hanya mengubah status_verifikasi dan catatan_verifikasi. Jika status
ditolak atau perlu_perbaikan, catatan wajib agar operator tahu alasan data tidak
valid.
```

---

## 27. Dashboard dan Laporan

File:

- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/LaporanController.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/pelaut/dashboard.blade.php`
- `resources/views/verifikasi/dashboard.blade.php`
- `resources/views/laporan/dashboard.blade.php`
- `resources/views/laporan/index.blade.php`

### Dashboard admin

Menghitung:

- total pelaut,
- pending,
- valid,
- ditolak,
- wilayah aktif,
- pelaut per wilayah.

### Dashboard operator pelaut

Menghitung data milik user login:

- total pelaut miliknya,
- pending miliknya,
- valid miliknya,
- data terbaru miliknya.

### Dashboard verifikator

Fokus ke:

- jumlah pending,
- daftar pending terbaru.

### Dashboard laporan/viewer

Fokus ke ringkasan laporan.

### Laporan

Filter:

- `wilayah_id`
- `status_verifikasi`
- `tanggal_awal`
- `tanggal_akhir`

Alur:

```text
GET /laporan
-> LaporanController@index
-> ambil query parameter
-> build query Pelaut::with('wilayah')
-> apply filter wilayah/status/tanggal
-> paginate
-> hitung total
-> tampilkan view
```

Cara menjelaskan:

```text
Dashboard adalah ringkasan cepat. Laporan lebih detail karena bisa difilter
berdasarkan wilayah, status verifikasi, dan periode tanggal.
```

---

## 28. Import dan Export Excel

Package:

- `maatwebsite/excel`

File:

- `app/Http/Controllers/PelautController.php`
- `app/Exports/PelautExport.php`
- `app/Imports/PelautImport.php`
- `resources/views/pelaut/index.blade.php`

### Export

Alur:

```text
User klik export
-> GET /pelaut/export
-> PelautController@export
-> ambil filter aktif dari request
-> AktivitasLog::catat('export_excel', 'pelaut')
-> Excel::download(new PelautExport($filters), ...)
```

`PelautExport` memakai:

- `FromQuery`
- `WithHeadings`
- `WithMapping`

Artinya:

- data export berasal dari query,
- file punya heading,
- setiap row dipetakan manual.

Kenapa export mengikuti filter?

Karena filter dari request dikirim ke `PelautExport`, lalu export menjalankan:

```php
Pelaut::query()->with('wilayah')->filter($this->filters)->latest();
```

### Import

Alur:

```text
User upload file Excel/CSV
-> POST /pelaut/import
-> validasi file xlsx/xls/csv/txt max 5120 KB
-> Excel::import(new PelautImport(), file)
-> baca row berdasarkan heading
-> validasi manual per baris
-> baris valid disimpan
-> baris invalid masuk daftar gagal
```

Kolom heading:

```text
nama_lengkap
nik
nomor_buku_pelaut
tanggal_lahir
jenis_kelamin
alamat
kode_wilayah
keahlian
status_kerja
```

Validasi import:

- nama dan NIK tidak boleh kosong,
- NIK harus 16 digit,
- NIK tidak boleh duplikat di file,
- NIK tidak boleh sudah ada di database,
- nomor buku tidak boleh duplikat,
- kode wilayah harus ditemukan,
- status kerja harus valid, kalau tidak pakai default.

Cara menjelaskan:

```text
Export mengambil data pelaut berdasarkan filter aktif lalu membuat file xlsx.
Import membaca Excel/CSV per baris, memvalidasi NIK, nomor buku, dan kode
wilayah, lalu menyimpan baris valid dan melaporkan baris gagal.
```

---

## 29. Middleware

Middleware adalah lapisan yang berjalan sebelum request masuk controller.

Di repo ini middleware penting:

- `auth`
- `role`

`auth` adalah middleware Laravel untuk memastikan user sudah login.

`role` adalah middleware custom:

- `app/Http/Middleware/RoleMiddleware.php`

Logic:

1. ambil user login,
2. kalau tidak ada, redirect login,
3. kalau status user bukan active, logout dan redirect login,
4. kalau role tidak ada dalam daftar yang diizinkan, abort 403,
5. kalau lolos, lanjut ke controller.

Contoh route:

```php
Route::middleware(['auth', 'role:super_admin,operator_pelaut'])->group(...)
```

Artinya:

```text
Harus login dan role harus super_admin atau operator_pelaut.
```

Cara menjelaskan:

```text
Middleware role membatasi akses sebelum controller jalan. Jadi controller tidak
perlu mengecek role dasar berulang-ulang untuk setiap route.
```

---

## 30. Policy dan Gate

Authorization di Laravel bisa memakai Gate dan Policy.

Di repo ini:

- `app/Policies/PelautPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/PelautController.php`

### Gate

Gate sederhana:

```php
Gate::define('kelola-user', fn ($user) => $user->hasRole('super_admin'));
```

Artinya hanya super admin boleh mengelola user.

### Policy

Policy adalah class authorization untuk model tertentu.

Di repo ini:

```php
Gate::policy(Pelaut::class, PelautPolicy::class);
```

Artinya model `Pelaut` memakai aturan izin dari `PelautPolicy`.

Method policy:

- `viewAny`
- `view`
- `create`
- `update`
- `delete`
- `verify`

Contoh:

```php
public function create(User $user): bool
{
    return $user->hasRole(['super_admin', 'operator_pelaut']);
}
```

Artinya yang boleh membuat pelaut:

- `super_admin`
- `operator_pelaut`

Contoh update:

```php
if ($user->hasRole('super_admin')) {
    return true;
}

return $user->hasRole('operator_pelaut') && $pelaut->user_id === $user->id;
```

Artinya:

- super admin bebas update,
- operator hanya boleh update pelaut miliknya sendiri.

Di controller:

```php
$this->authorize('update', $pelaut);
```

Artinya Laravel akan memanggil:

```text
PelautPolicy@update
```

Cara menjelaskan:

```text
Middleware membatasi akses route. Policy membatasi aksi pada data tertentu.
Misalnya operator boleh masuk halaman pelaut, tapi policy tetap memastikan dia
hanya update atau hapus data miliknya sendiri.
```

---

## 31. API Sanctum

Sanctum dipakai untuk token API.

File:

- `composer.json`
- `routes/api.php`
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/PelautApiController.php`
- `app/Models/User.php`
- `database/migrations/2026_07_08_032545_create_personal_access_tokens_table.php`

Trait di User:

```php
use HasApiTokens;
```

Login API:

```php
$token = $user->createToken('api-token')->plainTextToken;
```

Artinya Laravel membuat token baru untuk user.

Response login:

```json
{
  "message": "Login berhasil.",
  "user": { "...": "..." },
  "token": "1|xxxx"
}
```

Client memakai token:

```text
Authorization: Bearer 1|xxxx
```

Endpoint protected:

```php
Route::middleware('auth:sanctum')->group(...)
```

Logout API:

```php
$request->user()->currentAccessToken()->delete();
```

Artinya token yang sedang dipakai dicabut.

Cara menjelaskan:

```text
Web login memakai session, sedangkan API memakai token. Sanctum menyimpan token
di personal_access_tokens. Setelah login API, client membawa Bearer token pada
setiap request protected.
```

---

## 32. Audit Log

Audit log mencatat aktivitas penting.

File:

- `app/Models/AktivitasLog.php`
- `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`

Kolom:

- `user_id`
- `aktivitas`
- `modul`
- `data_id`
- `ip_address`

Helper:

```php
public static function catat(string $aktivitas, string $modul, ?int $dataId = null): void
```

Isi helper:

```php
static::create([
    'user_id'    => Auth::id(),
    'aktivitas'  => $aktivitas,
    'modul'      => $modul,
    'data_id'    => $dataId,
    'ip_address' => Request::ip(),
]);
```

Aktivitas yang dicatat:

- login,
- logout,
- create user,
- update user,
- delete user,
- create wilayah,
- update wilayah,
- delete wilayah,
- create pelaut,
- update pelaut,
- delete pelaut,
- upload dokumen,
- hapus dokumen,
- export Excel,
- import Excel,
- verifikasi status.

Cara menjelaskan:

```text
Audit log berguna untuk melacak siapa melakukan aksi apa, di modul apa,
terhadap data mana, dari IP mana, dan kapan. Ini penting untuk keamanan,
debugging, dan pertanggungjawaban data.
```

---

## 33. Blade View

Blade adalah template engine Laravel.

File view utama:

- `resources/views/layouts/app.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/pelaut/index.blade.php`
- `resources/views/pelaut/_form.blade.php`
- `resources/views/pelaut/show.blade.php`
- `resources/views/verifikasi/show.blade.php`
- `resources/views/laporan/index.blade.php`

Konsep Blade:

### `@extends`

Memakai layout induk.

### `@section`

Mengisi bagian tertentu dari layout.

### `@yield`

Tempat layout menerima isi section.

### `@include`

Memasukkan partial Blade.

Contoh:

```text
create pelaut dan edit pelaut sama-sama memakai _form.blade.php
```

Kenapa partial penting?

Supaya form tidak duplikat di banyak file.

### `@csrf`

Token keamanan agar form POST/PUT/DELETE tidak mudah disalahgunakan.

### `@method('DELETE')`

HTML form hanya mendukung GET dan POST. Laravel memakai method spoofing supaya
form bisa dianggap sebagai DELETE atau PUT/PATCH.

Cara menjelaskan:

```text
Blade adalah layer tampilan. Controller mengirim data ke view. View menampilkan
data, form, error validasi, tombol aksi, flash message, dan pagination.
```

---

## 34. Flash Message

Flash message adalah pesan session sekali pakai.

Contoh controller:

```php
return redirect()->route('pelaut.index')
    ->with('success', 'Data pelaut berhasil ditambahkan.');
```

Artinya:

- redirect ke halaman daftar pelaut,
- simpan pesan `success` ke session,
- pesan ditampilkan satu kali di halaman berikutnya.

Dipakai untuk:

- sukses create,
- sukses update,
- sukses delete,
- error import,
- error hapus wilayah.

File:

- `resources/views/layouts/app.blade.php`
- semua controller CRUD.

Cara menjelaskan:

```text
Flash message dipakai untuk memberi feedback setelah redirect. Pesannya disimpan
sementara di session dan biasanya ditampilkan di layout utama.
```

---

## 35. Pagination

Pagination membagi data menjadi halaman.

Contoh:

```php
->paginate(10)
->withQueryString()
```

Makna:

- `paginate(10)`: tampilkan 10 data per halaman,
- `withQueryString()`: filter query parameter tetap dibawa saat pindah halaman.

Contoh:

```text
/pelaut?status_verifikasi=pending&page=2
```

File:

- `app/Http/Controllers/PelautController.php`
- `app/Http/Controllers/VerifikasiController.php`
- `app/Http/Controllers/LaporanController.php`

Cara menjelaskan:

```text
Pagination membuat daftar data lebih ringan dan mudah dibaca. withQueryString
menjaga filter tetap aktif saat user pindah halaman.
```

---

## 36. Query Builder `when()`

`when()` dipakai untuk menambahkan kondisi query hanya jika nilai filter ada.

Contoh:

```php
->when($filters['wilayah_id'] ?? null, fn ($q, $v) => $q->where('wilayah_id', $v))
```

Artinya:

```text
Kalau wilayah_id ada, tambahkan where wilayah_id.
Kalau tidak ada, query dibiarkan.
```

Dipakai di:

- `app/Models/Pelaut.php`
- `app/Http/Controllers/LaporanController.php`
- `app/Http/Controllers/Admin/UserController.php`

Cara menjelaskan:

```text
when membuat query filter lebih rapi karena kondisi where hanya dipasang kalau
input filternya ada.
```

---

## 37. Testing

Testing dipakai untuk memastikan fitur tidak rusak.

File:

- `phpunit.xml`
- `tests/Feature/DokumenUploadTest.php`
- `tests/Feature/BonusFeatureTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Unit/ExampleTest.php`

README menyebut test memakai SQLite in-memory.

Artinya:

- test tidak memakai database development,
- database dibuat sementara di memory,
- selesai test data hilang.

Yang dites:

- upload dokumen,
- validasi tipe file,
- import Excel,
- export Excel,
- API token,
- policy.

Cara menjelaskan:

```text
Testing memastikan logic penting tetap berjalan. Misalnya kalau validasi upload
diubah, test dokumen bisa memberi tahu apakah file invalid masih tertolak.
```

---

## 38. Jawaban Lisan Kalau Diminta Jelaskan Fitur Tambah Pelaut

Pakai jawaban ini:

```text
Fitur tambah pelaut dimulai dari route resource di routes/web.php. User membuka
/pelaut/create, lalu request masuk ke PelautController@create. Di situ controller
mengecek authorization create lewat policy, mengambil wilayah aktif, lalu
menampilkan form Blade.

Saat form disubmit, request masuk ke PelautController@store. Data divalidasi
oleh PelautRequest, misalnya NIK wajib 16 digit dan unik, nomor buku pelaut unik,
tanggal lahir tidak boleh masa depan, wilayah harus ada, dan status kerja harus
valid.

Kalau valid, controller menambahkan user_id dari user login dan mengatur
status_verifikasi menjadi pending. Setelah itu data disimpan lewat Pelaut::create.
Karena Pelaut punya fillable, hanya field yang diizinkan yang masuk database.
Setelah berhasil, sistem mencatat audit log create pelaut dan redirect ke daftar
pelaut dengan flash message sukses.
```

---

## 39. Jawaban Lisan Kalau Diminta Jelaskan Relasi

Pakai jawaban ini:

```text
Relasi utama di repo ini adalah User hasMany Pelaut, Wilayah hasMany Pelaut,
Pelaut belongsTo User, Pelaut belongsTo Wilayah, Pelaut morphMany Dokumen, dan
Dokumen morphTo documentable.

hasMany berarti satu data induk punya banyak data anak. Contohnya satu wilayah
bisa punya banyak pelaut. belongsTo berarti data anak menunjuk ke induk lewat
foreign key. Contohnya pelaut punya wilayah_id, jadi Pelaut belongsTo Wilayah.

Untuk dokumen dipakai polymorphic relationship. Pelaut morphMany Dokumen,
sedangkan Dokumen morphTo documentable. Jadi dokumen tahu pemiliknya lewat
documentable_id dan documentable_type. Struktur ini fleksibel karena tabel
dokumens bisa dipakai untuk model lain juga, bukan cuma Pelaut.
```

---

## 40. Jawaban Lisan Kalau Diminta Jelaskan Middleware vs Policy

Pakai jawaban ini:

```text
Middleware membatasi akses di level route. Misalnya route pelaut hanya bisa
dibuka oleh super_admin dan operator_pelaut. Jadi sebelum controller jalan,
middleware memastikan user sudah login, aktif, dan role-nya cocok.

Policy membatasi aksi di level data. Misalnya operator boleh masuk modul pelaut,
tapi policy memastikan operator hanya bisa update atau delete data pelaut yang
dia buat sendiri. Super admin bebas. Jadi middleware itu pintu masuk, policy itu
izin aksi terhadap model tertentu.
```

---

## 41. Jawaban Lisan Kalau Diminta Jelaskan API Token

Pakai jawaban ini:

```text
API memakai Laravel Sanctum. Client login lewat POST /api/login dengan email dan
password. Kalau valid dan akun active, AuthController membuat token dengan
createToken. Token dikirim balik ke client. Untuk endpoint protected seperti
/api/pelaut, client harus mengirim header Authorization: Bearer token.

Route API protected dibungkus middleware auth:sanctum. Logout API menghapus token
yang sedang dipakai lewat currentAccessToken()->delete().
```

---

## 42. Checklist Yang Harus Bisa Kamu Jelaskan

Pastikan kamu bisa menjawab ini:

- aplikasi ini mengelola data apa,
- role apa saja dan aksesnya apa,
- alur request dari route ke controller,
- beda route web dan route API,
- beda session login dan token API,
- kenapa `User` punya `dashboardRoute()`,
- apa itu middleware `auth`,
- apa itu middleware `role`,
- apa itu `hasMany`,
- apa itu `belongsTo`,
- apa itu `morphMany`,
- apa itu `morphTo`,
- kenapa dokumen dibuat polymorphic,
- apa itu `$fillable`,
- apa itu `$casts`,
- apa itu Form Request,
- apa itu soft delete,
- apa itu eager loading,
- apa itu N+1 query,
- apa itu local scope `filter`,
- apa itu pagination,
- apa itu flash message,
- apa itu policy,
- apa beda middleware dan policy,
- bagaimana tambah pelaut berjalan dari route sampai database,
- bagaimana upload dokumen berjalan,
- bagaimana verifikasi berjalan,
- bagaimana laporan difilter,
- bagaimana import Excel berjalan,
- bagaimana export Excel berjalan,
- bagaimana API Sanctum berjalan,
- kenapa audit log penting.

---

## 43. File Yang Paling Wajib Dibuka Saat Belajar

Urutan buka:

1. `README.md`
2. `routes/web.php`
3. `routes/api.php`
4. `app/Models/User.php`
5. `app/Models/Wilayah.php`
6. `app/Models/Pelaut.php`
7. `app/Models/Dokumen.php`
8. `app/Models/AktivitasLog.php`
9. `app/Http/Controllers/Auth/LoginController.php`
10. `app/Http/Middleware/RoleMiddleware.php`
11. `app/Http/Controllers/PelautController.php`
12. `app/Http/Requests/PelautRequest.php`
13. `app/Http/Controllers/DokumenController.php`
14. `app/Http/Controllers/VerifikasiController.php`
15. `app/Http/Controllers/LaporanController.php`
16. `app/Policies/PelautPolicy.php`
17. `app/Providers/AppServiceProvider.php`
18. `app/Imports/PelautImport.php`
19. `app/Exports/PelautExport.php`
20. `app/Http/Controllers/Api/AuthController.php`
21. `app/Http/Controllers/Api/PelautApiController.php`
22. `database/migrations/2026_07_08_000003_create_pelauts_table.php`
23. `database/migrations/2026_07_08_000005_create_dokumens_table.php`
24. `database/migrations/2026_07_08_000006_create_aktivitas_logs_table.php`

---

## 44. Resource Laravel 12 Official Docs

Gunakan docs resmi ini kalau ingin mencocokkan istilah:

- Eloquent Relationships: `https://laravel.com/docs/12.x/eloquent-relationships`
- Eloquent Model: `https://laravel.com/docs/12.x/eloquent`
- Validation dan Form Request: `https://laravel.com/docs/12.x/validation`
- Authorization, Gate, Policy: `https://laravel.com/docs/12.x/authorization`
- Sanctum: `https://laravel.com/docs/12.x/sanctum`

