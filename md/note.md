claude --resume 32d0a7c7-2c09-422a-a792-1e929b64168a


# Penjelasan Logic Programming — Sistem Manajemen Pelaut (Laravel 12)

## 🧭 Gambaran Besar

Sistem Manajemen Pelaut berbasis Laravel 12. Intinya: mendata pelaut, mengupload
dokumen mereka, lalu diverifikasi petugas, dan dilaporkan ke pimpinan. Semua akses
dibatasi berdasarkan **role** user.

Ada **4 role**: `super_admin`, `operator_pelaut`, `verifikator`, `viewer`.

Alur besar:

```
Operator input Pelaut  →  Upload Dokumen  →  Verifikator cek & set status  →  Viewer lihat Laporan
        (super_admin bisa akses semua modul di atas)
```

---

## 🗺️ Peta File (Ringkasan Lokasi)

| Bagian | File |
|---|---|
| Routing web | `routes/web.php` |
| Routing API | `routes/api.php` |
| Pendaftaran middleware & routing | `bootstrap/app.php` |
| Login / Logout | `app/Http/Controllers/Auth/LoginController.php` |
| Penjaga role | `app/Http/Middleware/RoleMiddleware.php` |
| Model User | `app/Models/User.php` |
| Model Pelaut | `app/Models/Pelaut.php` |
| Model Wilayah | `app/Models/Wilayah.php` |
| Model Dokumen | `app/Models/Dokumen.php` |
| Model AktivitasLog | `app/Models/AktivitasLog.php` |
| CRUD Pelaut | `app/Http/Controllers/PelautController.php` |
| Validasi Pelaut | `app/Http/Requests/PelautRequest.php` |
| Upload/Hapus Dokumen | `app/Http/Controllers/DokumenController.php` |
| Verifikasi | `app/Http/Controllers/VerifikasiController.php` |
| CRUD User | `app/Http/Controllers/Admin/UserController.php` |
| CRUD Wilayah | `app/Http/Controllers/WilayahController.php` |
| Validasi Wilayah | `app/Http/Requests/WilayahRequest.php` |
| Dashboard (admin/pelaut/verifikasi) | `app/Http/Controllers/DashboardController.php` |
| Laporan (viewer) | `app/Http/Controllers/LaporanController.php` |
| Policy hak akses data | `app/Policies/PelautPolicy.php` |
| Pendaftaran Policy & Gate | `app/Providers/AppServiceProvider.php` |
| Base controller (trait authorize) | `app/Http/Controllers/Controller.php` |
| Export Excel | `app/Exports/PelautExport.php` |
| Import Excel/CSV | `app/Imports/PelautImport.php` |
| API Login/Logout | `app/Http/Controllers/Api/AuthController.php` |
| API Pelaut | `app/Http/Controllers/Api/PelautApiController.php` |

---

## 📖 Cara Membaca Codebase Ini (Baca Ini Dulu)

Dokumen ini panjang, tapi **jangan dibaca dari atas ke bawah sekaligus**. Codebase Laravel
ini cuma mengulang **satu pola** berkali-kali. Kalau paham 1 fitur secara utuh, sisanya
tinggal "oh, ini pola yang itu lagi". Ikuti 4 langkah ini:

### Langkah 1 — Hafalkan "jalur request"
Setiap fitur mengikuti alur yang **sama persis**:
```
routes/web.php  →  RoleMiddleware  →  Controller  →  Model (query)  →  view Blade
        (siapa boleh masuk?)      (logic)      (ambil/simpan data)   (tampilan)
```
Ini kerangka berpikir Laravel. Begitu jalur ini nempel, semua fitur cuma variasi darinya.

### Langkah 2 — Telusuri SATU fitur dari ujung ke ujung
Jangan baca file acak. Ambil alur **"tambah pelaut"**, ikuti berurutan:

| # | File | Tanya ke diri sendiri |
|---|---|---|
| 1 | `routes/web.php` (cari `pelaut`) | route mana → method controller mana? |
| 2 | `app/Http/Middleware/RoleMiddleware.php` | role apa yang lolos masuk? |
| 3 | `PelautController::store()` | data diapain sebelum disimpan? |
| 4 | `app/Http/Requests/PelautRequest.php` | aturan validasi apa yang dicek? |
| 5 | `app/Models/Pelaut.php` | kolom apa yang boleh diisi (`$fillable`)? relasinya apa? |
| 6 | `PelautController::store()` (redirect) | balik ke view apa? |

Lalu ulangi untuk **"verifikasi pelaut"** (`VerifikasiController`). Kamu akan langsung *ngeh*
kenapa ada 2 controller untuk 1 tabel `pelauts` — ini pelajaran desain terpenting di app ini
(lihat **bab 5**).

### Langkah 3 — Buktikan dengan menjalankan, bukan cuma baca
- **`dd($data);`** — taruh di tengah `store()` → lihat isi data sungguhan sebelum disimpan.
- **Query logger** (sudah terpasang di `AppServiceProvider`, lihat **bab 10.11**) → jalankan
  `tail -f storage/logs/laravel.log`, lalu klik-klik di browser. Kamu **lihat langsung** query
  apa yang jalan tiap halaman → bikin bab 10 jadi "hidup".
- **`php artisan route:list`** — semua route + controller + middleware dalam satu tabel.

### Langkah 4 — Baru kenali pola yang berulang
Setelah 2–3 fitur, baca **"🔑 Pola Desain yang Berulang"** (dekat akhir dokumen). App ini
mengulang 7 pola yang sama (scope `filter()`, `AktivitasLog::catat()`, FormRequest, Route
Model Binding, authorization 2 lapis, dll). Paham 7 ini → sisa file baca jadi cepat.

### Urutan baca file yang disarankan
```
1. routes/web.php           ← peta semua "pintu"
2. bootstrap/app.php        ← middleware didaftarkan di sini (Laravel 12, gak ada Kernel.php)
3. RoleMiddleware.php       ← penjaga gerbang
4. PelautController.php     ← fitur inti, contoh pola CRUD lengkap
5. Pelaut.php (model)       ← relasi + scopeFilter
6. VerifikasiController.php ← bandingkan dengan PelautController (aha moment)
7. PelautPolicy.php         ← lapis authorization ke-2 (kepemilikan data)
```

> **Aturan emas:** paham **1 fitur secara utuh** > baca **semua file sekilas**.
> Sisanya cuma pola yang sama diulang.

---

## 1. Autentikasi & Pengaturan Role

### `bootstrap/app.php` — pendaftaran middleware
> 📁 **`bootstrap/app.php`**

Di Laravel 12 tidak ada `Kernel.php` lagi. Semua konfigurasi middleware dilakukan di
sini. Baris pentingnya:
```php
$middleware->alias(['role' => \App\Http\Middleware\RoleMiddleware::class]);
```
Ini bikin kamu bisa nulis `->middleware('role:super_admin')` di route. Juga di sini
web + api routing didaftarkan.

### `LoginController` — logika login
> 📁 **`app/Http/Controllers/Auth/LoginController.php`** · route di `routes/web.php`

Alur `login()`:
1. Validasi email & password wajib ada.
2. `Auth::attempt()` — cek kredensial ke DB. Kalau gagal → lempar `ValidationException`
   "Email atau password salah".
3. **Cek status akun**: kalau `status !== 'active'` → langsung logout lagi + pesan
   "Akun tidak aktif". Jadi admin bisa "membekukan" user tanpa menghapusnya.
4. `session()->regenerate()` — mencegah **session fixation attack** (praktik keamanan
   wajib setelah login).
5. Catat aktivitas login ke audit log.
6. Redirect ke dashboard sesuai role.

`logout()` melakukan kebalikannya: catat log, `Auth::logout()`, lalu invalidate +
regenerate token CSRF.

### `User::dashboardRoute()` — redirect cerdas per role
> 📁 **`app/Models/User.php`**

```php
$route = match ($this->role) {
    'super_admin'     => 'admin.dashboard',
    'operator_pelaut' => 'pelaut.dashboard',
    'verifikator'     => 'verifikasi.dashboard',
    'viewer'          => 'laporan.dashboard',
    default           => 'login',
};
return Route::has($route) ? $route : 'coming-soon';
```
Ini **satu sumber kebenaran** untuk "user ini habis login dilempar ke mana". Bagian
jenius-nya adalah `Route::has($route)`: kalau route-nya belum ada (misal modul belum
dibuat), otomatis fallback ke `coming-soon` **daripada error 500**. Dipakai di 3 tempat:
route `/` (`routes/web.php`), `showLoginForm`, dan setelah `login()`.

### `RoleMiddleware` — penjaga gerbang
> 📁 **`app/Http/Middleware/RoleMiddleware.php`** · alias didaftarkan di `bootstrap/app.php`

Ini otak dari authorization berbasis route. Tiap request yang masuk ke route ber-`role:`:
1. Belum login → tendang ke `/login`.
2. Status bukan `active` → paksa logout (jaga-jaga kalau akun dinonaktifkan **saat sesi
   masih hidup**).
3. **Inti**: `->middleware('role:super_admin,operator_pelaut')` mengirim
   `$roles = ['super_admin','operator_pelaut']`. Kalau role user tidak ada di daftar →
   `abort(403)`.

Perhatikan pola di route: `super_admin` selalu dimasukkan di setiap grup, makanya dia
bisa akses semua modul.

---

## 2. Struktur Data (Models & Relasi)
> 📁 Semua di folder **`app/Models/`**

| Model | File | Relasi | Catatan |
|---|---|---|---|
| **User** | `app/Models/User.php` | `hasMany(Pelaut)`, `hasMany(AktivitasLog)` | punya `hasRole()`, `dashboardRoute()`, trait `HasApiTokens` (Sanctum) |
| **Pelaut** | `app/Models/Pelaut.php` | `belongsTo(User)`, `belongsTo(Wilayah)`, `morphMany(Dokumen)` | `SoftDeletes` + scope `filter()` |
| **Wilayah** | `app/Models/Wilayah.php` | `hasMany(Pelaut)` | master data lokasi |
| **Dokumen** | `app/Models/Dokumen.php` | `morphTo(documentable)` | **polymorphic** |
| **AktivitasLog** | `app/Models/AktivitasLog.php` | `belongsTo(User)` | punya static `catat()` |

### Konsep penting #1: Polymorphic Relationship (Dokumen)
> 📁 **`app/Models/Dokumen.php`** + **`app/Models/Pelaut.php`**

`Dokumen` pakai `morphTo`, dan `Pelaut` pakai `morphMany(Dokumen::class, 'documentable')`.
Artinya tabel `dokumens` punya 2 kolom: `documentable_id` + `documentable_type`.

**Kenapa?** Supaya dokumen bisa "nempel" ke model apa pun di masa depan (misal nanti ada
model `KapalNelayan` yang juga butuh dokumen), tanpa mengubah struktur tabel. Sekarang
`documentable_type` isinya `App\Models\Pelaut`.

### Konsep penting #2: Query Scope `filter()`
> 📁 **`app/Models/Pelaut.php`** (method `scopeFilter`)

```php
public function scopeFilter($query, array $filters) {
    $query->when($filters['keyword'] ?? null, function ($q, $keyword) {
        $q->where(fn($sub) => $sub->where('nama_lengkap','like',"%$keyword%")
                                  ->orWhere('nik','like',"%$keyword%")
                                  ->orWhere('nomor_buku_pelaut','like',"%$keyword%"));
    });
    $query->when($filters['wilayah_id'] ?? null, fn($q,$v)=>$q->where('wilayah_id',$v));
    // ...dst
}
```
`when()` = "kalau nilai ini ada, baru terapkan where-nya". Jadi filter kosong = diabaikan.
Ini dipakai berulang di **PelautController, VerifikasiController, PelautExport, dan API**
— satu logic filter, dipakai di banyak tempat (DRY). Perhatikan `keyword` dibungkus closure
`where(function...)` supaya `OR`-nya ter-group dengan benar (tidak bocor mengubah where lain).

### Konsep penting #3: Audit Log
> 📁 **`app/Models/AktivitasLog.php`** (method static `catat`)

`AktivitasLog::catat('create', 'pelaut', $id)` — helper static yang otomatis ambil
`Auth::id()` dan `Request::ip()`. Dipanggil di **hampir setiap aksi tulis** (login, logout,
create/update/delete pelaut/user/wilayah, upload/hapus dokumen, verifikasi, export, import).
Ini jejak audit "siapa melakukan apa, kapan, dari IP mana".

---

## 3. Modul Pelaut (CRUD inti)
> 📁 **`app/Http/Controllers/PelautController.php`** · route di `routes/web.php`

Ini jantung aplikasi. Beberapa pola penting:

**`index()`** — list dengan filter + `paginate(10)` + `withQueryString()` (biar filter
kebawa saat pindah halaman) + **eager loading** `with(['wilayah','dokumens'])` untuk
menghindari **N+1 query problem**.

**`store()`** — logika kunci:
```php
$this->authorize('create', Pelaut::class);  // cek Policy
$data = $request->validated();               // data sudah tervalidasi PelautRequest
$data['user_id'] = Auth::id();               // otomatis tandai pemilik
$data['status_verifikasi'] = 'pending';      // data baru SELALU pending
```
Poin penting: **status verifikasi dipaksa `pending` dari server**, bukan dari input user.
Operator tidak bisa curang bikin data langsung "valid". Dan `user_id` diisi otomatis = pemilik data.

**`show()`** — `load(['wilayah','dokumens','user'])`. Menariknya `show` **tidak** ada
`authorize()` — sengaja, semua role yang boleh masuk modul boleh lihat detail.

**`update()` / `destroy()`** — dijaga `$this->authorize('update'/'delete', $pelaut)`. Di
sini Policy jalan: operator hanya bisa edit/hapus data **miliknya sendiri** (lihat bagian Policy).

**Route Model Binding**: parameter `Pelaut $pelaut` di method otomatis di-fetch dari DB
berdasarkan `{pelaut}` di URL. Kalau tidak ada → otomatis 404. Kamu tidak nulis
`Pelaut::find()` manual.

### `PelautRequest` — validasi terpusat
> 📁 **`app/Http/Requests/PelautRequest.php`**

Semua aturan validasi ditaruh di FormRequest terpisah (dipakai `store` & `update` sekaligus):
- `nik` → `digits:16` + `unique` (tapi `ignore($pelautId)` supaya saat edit, NIK sendiri
  tidak dianggap duplikat).
- Baris cerdas: `$pelautId = $this->route('pelaut')?->id ?? $this->route('pelaut')` —
  menangani kasus route model binding (objek) maupun ID mentah.
- `tanggal_lahir` → `before_or_equal:today` (tidak boleh masa depan).
- `attributes()` + `messages()` → bikin pesan error berbahasa Indonesia yang rapi.

---

## 4. Modul Dokumen
> 📁 **`app/Http/Controllers/DokumenController.php`** · route di `routes/web.php`

**`storePelaut()`** — upload file:
1. Validasi `mimes:pdf,jpg,jpeg,png` + `max:2048` (2 MB).
2. `$file->store('dokumen/pelaut', 'public')` — simpan ke `storage/app/public/dokumen/pelaut`,
   dapat path unik otomatis (hashed name, anti-tabrakan nama).
3. Buat record via **relasi**: `$pelaut->dokumens()->create([...])` — otomatis isi
   `documentable_id/type`. Simpan `nama_file` (nama asli) & `path_file` (lokasi fisik) terpisah.
4. Status dokumen default `pending`.

**`destroy()`** — hapus file fisik dulu (`Storage::disk('public')->delete()`, dengan
pengecekan `exists()` biar aman) **baru** hapus record DB. Urutan ini mencegah file yatim
(orphan) di storage.

> Catatan: file disajikan lewat `storage:link` (symlink `public/storage` → `storage/app/public`).

---

## 5. Modul Verifikasi
> 📁 **`app/Http/Controllers/VerifikasiController.php`** · route di `routes/web.php`

Ini implementasi **separation of concerns** yang bagus. Verifikator **TIDAK** boleh
mengubah data inti pelaut (NIK, nama, dll). Dia **hanya** boleh:

**`index()`** — default menampilkan yang `pending`:
```php
$filters['status_verifikasi'] = $filters['status_verifikasi'] ?? 'pending';
```
Jadi begitu masuk, verifikator langsung lihat "antrian kerja" (yang belum diproses).

**`updatePelaut()`** — logika inti verifikasi:
1. Validasi **hanya 2 field**: `status_verifikasi` (harus salah satu dari
   pending/valid/ditolak/perlu_perbaikan) + `catatan_verifikasi`.
2. **Aturan bisnis**: kalau status `ditolak` atau `perlu_perbaikan` → **catatan WAJIB diisi**:
   ```php
   if (in_array($status, ['ditolak','perlu_perbaikan']) && blank($catatan))
       return back()->withErrors([...])->withInput();
   ```
   Masuk akal: kamu tidak boleh menolak tanpa memberi alasan.
3. `$pelaut->update()` — **hanya** update 2 kolom itu. Field lain aman.
4. Catat log dengan aktivitas spesifik: `verifikasi:valid`, `verifikasi:ditolak`, dll.

Kunci desainnya: walau tabel `pelauts` sama, **controller yang berbeda punya kontrak
berbeda**. Operator pakai `PelautController` (ubah semua data), verifikator pakai
`VerifikasiController` (ubah status doang).

---

## 6. Modul Admin (Super Admin) — User & Wilayah

### `Admin\UserController` — CRUD user
> 📁 **`app/Http/Controllers/Admin/UserController.php`**

- Daftar role disimpan di properti `private array $roles` (satu sumber, dipakai validasi
  `Rule::in($this->roles)` + dropdown view).
- **`store`**: password `min:6` + `confirmed` (harus ada field `password_confirmation` yang
  cocok). Password otomatis di-hash karena model User punya cast `'password' => 'hashed'`.
- **`update`**: password `nullable` — kalau kosong, `unset($data['password'])` supaya password
  lama **tidak tertimpa jadi kosong**. Ini logika penting yang sering salah di aplikasi lain.
  Email `unique` juga `ignore($user->id)`.
- **`destroy`**: **proteksi anti bunuh diri** — `if ($user->id === Auth::id())` tidak boleh
  hapus akun sendiri.

### `WilayahController` — CRUD master data
> 📁 **`app/Http/Controllers/WilayahController.php`** · validasi di `app/Http/Requests/WilayahRequest.php`

- **`index`**: `withCount('pelauts')` — hitung jumlah pelaut per wilayah tanpa load semua record.
- **`destroy`**: **proteksi integritas referensial** — `if ($wilayah->pelauts()->exists())`
  tolak hapus wilayah yang masih dipakai pelaut. Mencegah data pelaut jadi "nyasar" tanpa wilayah.
- Validasi didelegasikan ke `WilayahRequest`.

---

## 7. Dashboard & Laporan

### `DashboardController` — 3 dashboard berbeda
> 📁 **`app/Http/Controllers/DashboardController.php`**

- **`admin()`** — statistik **global**: total pelaut, pending, valid, ditolak, wilayah aktif
  + data agregat `pelautPerWilayah` (pakai `selectRaw + groupBy`) untuk chart.
- **`pelaut()`** — statistik **hanya milik user login** (`where('user_id', Auth::id())`).
  Operator cuma lihat data sendiri.
- **`verifikasi()`** — fokus ke antrian: jumlah pending + 10 pelaut pending terbaru.

### `LaporanController` — untuk Viewer/Pimpinan
> 📁 **`app/Http/Controllers/LaporanController.php`**

- **`dashboard()`** — mirip admin (statistik + chart).
- **`index()`** — laporan dengan filter **wilayah + status + rentang tanggal**
  (`whereDate('created_at','>=',...)`). Trik `(clone $query)`: query dasar di-clone dua kali
  — satu untuk `paginate` (data halaman), satu untuk `count()` (total keseluruhan) — supaya
  paginasi tidak merusak perhitungan total.

---

## 8. Authorization berlapis: Middleware + Policy + Gate

Sistem ini punya **2 lapis** proteksi:

**Lapis 1 — Middleware `role:`** (di route `routes/web.php`): "role apa yang boleh masuk
pintu ini". Kasar/luas. Logika-nya di `app/Http/Middleware/RoleMiddleware.php`.

**Lapis 2 — `PelautPolicy`** (di controller via `$this->authorize()`): aturan **kepemilikan
data** yang lebih halus.
> 📁 **`app/Policies/PelautPolicy.php`**

```php
public function update(User $user, Pelaut $pelaut): bool {
    if ($user->hasRole('super_admin')) return true;           // admin bebas
    return $user->hasRole('operator_pelaut')
        && $pelaut->user_id === $user->id;                    // operator: HANYA data sendiri
}
public function delete(...) => $this->update(...);            // hapus = aturan sama
```
Jadi walau 2 operator sama-sama boleh masuk modul pelaut (lolos middleware), operator A
**tidak bisa** edit/hapus data operator B (diblokir Policy → 403).

Policy didaftarkan di `app/Providers/AppServiceProvider.php` (method `boot`) via
`Gate::policy(Pelaut::class, PelautPolicy::class)`. Ada juga **Gate** sederhana `kelola-user`
(hanya super_admin) di file yang sama.

> Agar `$this->authorize()` bekerja di Laravel 12, base `app/Http/Controllers/Controller.php`
> ditambah trait `AuthorizesRequests`.

---

## 9. Fitur Bonus

### Export Excel — `PelautExport`
> 📁 **`app/Exports/PelautExport.php`** · dipanggil di `PelautController::export`

Implement `FromQuery` (hemat memori untuk data besar) + `WithHeadings` + `WithMapping`.
`query()` **memakai scope `filter()` yang sama** → export ikut filter yang aktif di layar.
Trik menarik di `map()`: NIK diberi prefix `'` (`"'" . $pelaut->nik`) supaya Excel
memperlakukannya sebagai **teks**, bukan angka (kalau angka, 16 digit NIK akan jadi notasi
ilmiah / kehilangan digit).

### Import Excel/CSV — `PelautImport`
> 📁 **`app/Imports/PelautImport.php`** · dipanggil di `PelautController::import`

Implement `ToCollection` + `WithHeadingRow` (baris 1 = nama kolom). Logikanya **defensif**:
- Menghitung `$berhasil` dan mengumpulkan `$gagal[]` per baris dengan **alasan spesifik**
  ("Baris 5: NIK harus 16 digit").
- Validasi per baris: nama/NIK kosong → skip; NIK bukan 16 digit → skip; NIK duplikat → skip;
  `kode_wilayah` tidak ada → skip.
- `Wilayah::pluck('id','kode_wilayah')` dipanggil **sekali** di awal (bukan query per baris)
  → efisien.
- Field opsional diberi **default** (mis. `status_kerja` default `mencari_kerja`,
  `jenis_kelamin` default `L`).
- Baris valid tetap masuk walau baris lain gagal (partial import). Controller menampilkan
  ringkasan sukses + daftar 10 kegagalan pertama.

### REST API + Sanctum
> 📁 **`app/Http/Controllers/Api/AuthController.php`**, **`app/Http/Controllers/Api/PelautApiController.php`**
> · route di **`routes/api.php`**

- **`Api\AuthController::login`**: cek manual `Hash::check()` + status aktif → keluarkan token
  `createToken('api-token')->plainTextToken`. Ini stateless, cocok untuk mobile/pihak ketiga.
- **`logout`**: `currentAccessToken()->delete()` — cabut token yang sedang dipakai saja.
- Route API: `/api/login` publik; `/api/pelaut`, `/api/pelaut/{id}`, `/api/logout`, `/api/user`
  dijaga `auth:sanctum`. Tanpa token → 401.
- `PelautApiController` mengembalikan JSON (`paginate(15)`), memakai scope `filter()` yang sama,
  dan `wilayah:id,nama_wilayah,kode_wilayah` (select kolom spesifik → payload ramping).

---

## 🔑 Pola Desain yang Berulang (mental model)

1. **Scope `filter()`** (`app/Models/Pelaut.php`) — satu logic pencarian, dipakai di
   web/verifikasi/export/API.
2. **`AktivitasLog::catat()`** (`app/Models/AktivitasLog.php`) — dipanggil di tiap aksi tulis (audit).
3. **FormRequest** (`app/Http/Requests/`) — validasi keluar dari controller, dipakai ulang store+update.
4. **Route Model Binding** — `Pelaut $pelaut` = auto-fetch + auto-404.
5. **Authorization 2 lapis** — middleware role (luas) + Policy (kepemilikan data).
6. **Server yang menentukan data sensitif** — `status_verifikasi='pending'` & `user_id=Auth::id()`
   selalu dari server, bukan input user.
7. **Proteksi aksi berbahaya** — tidak bisa hapus diri sendiri, tidak bisa hapus wilayah
   terpakai, tolak verifikasi wajib beralasan.

---

## 🔎 10. Penjelasan Query Database (Eloquent)

Bagian ini fokus ke **bagaimana data diambil dari DB**. Aplikasi ini nyaris tidak pernah
menulis SQL mentah — semua lewat **Query Builder / Eloquent**. Ada beberapa pola inti yang
diputar berulang.

### 10.1 Pola dasar: `when()` = filter kondisional
> 📁 **`app/Models/Pelaut.php`** (`scopeFilter`), **`app/Http/Controllers/LaporanController.php`**, **`WilayahController.php`**

`when($nilai, $callback)` artinya: *"kalau `$nilai` truthy, baru jalankan `$callback`; kalau
tidak, query dilewati apa adanya."* Ini pengganti `if` yang rapi supaya bisa **method
chaining**. Filter kosong = klausa `where`-nya tidak ikut ditempel.

```php
$query->when($filters['wilayah_id'] ?? null, fn ($q, $v) => $q->where('wilayah_id', $v));
```
- Argumen ke-2 callback (`$v`) = **nilai** yang dicek tadi — jadi tidak perlu ambil ulang.
- `?? null` penting: kalau key tidak ada di array, jangan sampai error, anggap null (falsy).

### 10.2 Scope `filter()` — satu query, dipakai 4 tempat
> 📁 **`app/Models/Pelaut.php`** → dipakai di `PelautController`, `VerifikasiController`, `PelautExport`, `PelautApiController`

`scopeFilter` bikin kamu bisa nulis `Pelaut::filter($filters)` (prefix `scope` dibuang
Laravel). Isinya 4 filter: `keyword`, `wilayah_id`, `status_verifikasi`, `status_kerja`.

**Bagian paling penting — pengelompokan OR:**
```php
$query->when($filters['keyword'] ?? null, function ($q, $keyword) {
    $q->where(function ($sub) use ($keyword) {              // ← dibungkus closure
        $sub->where('nama_lengkap', 'like', "%{$keyword}%")
            ->orWhere('nik', 'like', "%{$keyword}%")
            ->orWhere('nomor_buku_pelaut', 'like', "%{$keyword}%");
    });
});
```
Kenapa `orWhere` dibungkus `where(function...)`? Supaya SQL-nya jadi:
```sql
WHERE (nama LIKE ? OR nik LIKE ? OR nomor LIKE ?) AND wilayah_id = ? AND status = ?
```
**Kalau tidak dibungkus**, `OR`-nya bocor dan mengubah arti seluruh query jadi:
```sql
WHERE nama LIKE ? OR nik LIKE ? OR nomor LIKE ? AND wilayah_id = ?   -- ❌ SALAH
```
(filter wilayah/status jadi tidak efektif karena kalah presedensi dengan OR).

### 10.3 Eager Loading — melawan N+1 query
> 📁 **`PelautController::index/show`**, **`DashboardController`**, **`PelautApiController`**

**N+1 problem**: kalau ambil 10 pelaut lalu di view akses `$pelaut->wilayah->nama_wilayah`,
tanpa eager loading Laravel jalankan **1 query pelaut + 10 query wilayah = 11 query**.

Solusinya `with()`:
```php
Pelaut::with(['wilayah', 'dokumens'])->paginate(10);   // 3 query saja, apa pun jumlah barisnya
```
- `with()` di **list** (`index`) → pre-load sebelum loop.
- `load()` di **detail** (`show`) → objek sudah ada, tinggal muat relasinya:
  `$pelaut->load(['wilayah', 'dokumens', 'user'])`.
- **Select kolom spesifik** di API biar payload ramping:
  `with('wilayah:id,nama_wilayah,kode_wilayah')` — wajib ikutkan `id` (kunci relasi), kalau
  tidak relasinya gagal ke-match.

### 10.4 Paginasi + `withQueryString()`
> 📁 **`PelautController`, `VerifikasiController`, `WilayahController`, `LaporanController`**

```php
->latest()->paginate(10)->withQueryString();
```
- `latest()` = `orderBy('created_at', 'desc')` — data terbaru di atas.
- `paginate(10)` = ambil 10 per halaman **+ otomatis hitung total** untuk link halaman.
- `withQueryString()` = **bawa semua query param** (filter) ke link halaman 2, 3, dst. Tanpa
  ini, pindah halaman = filter hilang.

### 10.5 Agregasi: `count()`, `selectRaw + groupBy`, `withCount()`
> 📁 **`DashboardController`, `LaporanController`, `WilayahController`**

**Hitung sederhana** (tidak load record, hanya `SELECT COUNT(*)`):
```php
Pelaut::where('status_verifikasi', 'pending')->count();
```

**Agregat per grup** untuk chart (jumlah pelaut per wilayah):
```php
Pelaut::selectRaw('wilayah_id, COUNT(*) as total')
    ->groupBy('wilayah_id')->with('wilayah')->get();
```
`selectRaw` dipakai karena `COUNT(*)` fungsi SQL. Hasil tetap objek Eloquent, jadi
`->with('wilayah')` masih bisa buat ambil nama wilayahnya. Tiap baris punya atribut `total`.

**`withCount()`** — hitung relasi tanpa load record anaknya:
```php
Wilayah::withCount('pelauts')->get();   // tiap wilayah dapat atribut ->pelauts_count
```
Ini jauh lebih hemat daripada `Wilayah::with('pelauts')` lalu `count()` di PHP.

### 10.6 Trik `(clone $query)` — 1 query dasar, 2 hasil beda
> 📁 **`LaporanController::index`**

```php
$query = Pelaut::with('wilayah')->when(...)->when(...);  // query DASAR (belum dieksekusi)

$pelauts = (clone $query)->latest()->paginate(15)->withQueryString();  // data 1 halaman
$total   = (clone $query)->count();                                     // total semua baris
```
Query Builder itu **mutable** — kalau `paginate()` dipanggil langsung di `$query`, dia
mengubah state internal (limit/offset/select) sehingga `count()` sesudahnya bisa salah.
`clone` bikin salinan segar tiap pemakaian → filter sama, hasil independen.

### 10.7 `exists()` — cek keberadaan tanpa ambil data
> 📁 **`WilayahController::destroy`**, **`PelautImport`**

```php
if ($wilayah->pelauts()->exists()) { ... }        // proteksi integritas referensial
if (Pelaut::where('nik', $nik)->exists()) { ... } // cek duplikat NIK saat import
```
`exists()` menghasilkan `SELECT EXISTS(...)` → cuma balikin boolean, tidak menarik row.
Lebih ringan daripada `->count() > 0` atau `->first()`.

### 10.8 `pluck()` — bikin lookup map sekali jalan (hindari query dalam loop)
> 📁 **`PelautImport::collection`**

```php
$wilayahByKode = Wilayah::pluck('id', 'kode_wilayah');  // ['ACH'=>1, 'JKT'=>2, ...]
// di dalam loop ratusan baris:
$wilayahByKode[$kode]   // lookup di memori, BUKAN query DB per baris
```
`pluck('nilai', 'kunci')` bikin map `kode → id`. Dipanggil **sekali** sebelum loop, jadi
import 500 baris tetap 1 query wilayah, bukan 500. Ini kunci performa import.

### 10.9 Query milik-sendiri (data scoping per user)
> 📁 **`DashboardController::pelaut`**

Operator hanya boleh lihat data sendiri, jadi semua query dashboard-nya diberi filter:
```php
Pelaut::where('user_id', Auth::id())->count();
```
Ini pembatasan di **level query** (beda dengan Policy yang di level aksi tulis). Dua-duanya
saling melengkapi.

### 10.10 Query yang "tak terlihat": Route Model Binding & Soft Delete
- **Route Model Binding** — parameter `Pelaut $pelaut` di controller = Laravel diam-diam
  jalankan `Pelaut::findOrFail($id)` dari `{pelaut}` di URL. Tidak ketemu → **404 otomatis**.
- **Soft Delete** (`use SoftDeletes` di `Pelaut`) — `->delete()` sebenarnya hanya mengisi
  kolom `deleted_at`, bukan hapus fisik. Dan **semua** query di atas otomatis diberi
  `WHERE deleted_at IS NULL` tanpa kamu tulis. Data "terhapus" jadi tak muncul tapi masih ada.

### 10.11 Cara Melihat SQL yang Dihasilkan (Query Logging)
> 📁 **`app/Providers/AppServiceProvider.php`** (method `boot`)

Semua query di atas ditulis pakai Eloquent, bukan SQL mentah. Kadang kita perlu **mengintip
SQL asli** yang jadi — buat debug hasil aneh atau berburu **N+1**. Ada 3 cara, dari yang
sekali-pakai sampai yang otomatis:

**Cara 1 — Tinker (sekali intip, tanpa ngedit file):**
```bash
php artisan tinker --execute="echo App\Models\Pelaut::filter(['keyword'=>'Budi'])->toRawSql();"
```
`toRawSql()` = SQL + nilainya sudah terisi (Laravel 12). Cocok buat cek 1 query cepat.
**Batasnya**: cuma query utama; query eager-load `with(...)` tidak ikut kelihatan.

**Cara 2 — `->dd()` di controller (saat app jalan di browser):**
```php
$pelauts = Pelaut::with(['wilayah','dokumens'])->filter($filters)->dd();
```
Buka halamannya → SQL langsung tampil, halaman berhenti di situ. Pakai `->dump()` kalau mau
lanjut, bukan berhenti.

**Cara 3 — Query Logging otomatis ke `laravel.log` (paling ampuh buat N+1):**
Ini yang dipasang di `AppServiceProvider::boot()`:
```php
if (config('app.debug')) {                    // hanya jalan saat APP_DEBUG=true
    DB::listen(function ($query) {
        Log::info('SQL', [
            'sql'      => $query->sql,         // SQL dengan tanda ?
            'bindings' => $query->bindings,    // nilai pengganti tiap ?
            'time'     => $query->time . 'ms', // durasi eksekusi
        ]);
    });
}
```
Logika tiap barisnya:
- **`DB::listen(...)`** — dipanggil Laravel **setiap kali** ada query dieksekusi (event
  global), jadi **semua** query ke-log otomatis, **termasuk** eager-load `with(...)` yang
  tak terlihat di `toRawSql()`. Inilah kenapa cara ini paling pas buat menghitung N+1.
- **`$query->sql` vs `$query->bindings`** — Laravel menyimpannya terpisah: `sql` masih pakai
  `?`, `bindings` isi nilainya. Ini format standar (aman dari SQL injection saat log).
- **`$query->time`** — durasi query dalam ms; berguna cari query lambat.
- **`if (config('app.debug'))`** — **wajib**. Di production tiap request bisa puluhan query;
  kalau tidak dijaga, `laravel.log` membengkak + app melambat. `APP_DEBUG=false` → otomatis mati.

Cara pakainya: buka halaman/aksi apa pun, lalu pantau realtime:
```bash
tail -f storage/logs/laravel.log
```
Contoh baris yang muncul:
```
[2026-07-08 04:28:57] local.INFO: SQL {"sql":"select count(*) as aggregate from `pelauts`
  where `status_verifikasi` = ? and `pelauts`.`deleted_at` is null","bindings":["pending"],"time":"19.69ms"}
```
Kalau dalam **satu** request muncul 11+ baris `SQL` untuk data yang mirip, itu tanda **N+1** —
berarti ada `with()` yang kelupaan.

| Cara | Kapan dipakai | Lihat query relasi `with()`? |
|---|---|---|
| `toRawSql()` (tinker) | intip 1 query cepat | ❌ hanya query utama |
| `->dd()` / `->dump()` | debug di tengah alur controller | ❌ hanya query utama |
| `DB::listen` → log | audit semua query, berburu N+1 | ✅ semua query ke-log |

### 📋 Ringkasan cepat (kapan pakai apa)

| Kebutuhan | Cara | Contoh lokasi |
|---|---|---|
| Filter opsional | `->when($v, fn)` | `scopeFilter`, `LaporanController` |
| OR aman dari kebocoran | bungkus `->where(fn)` | `scopeFilter` keyword |
| Hindari N+1 (list) | `->with([...])` | `PelautController::index` |
| Hindari N+1 (detail) | `->load([...])` | `PelautController::show` |
| Filter kebawa saat paging | `->withQueryString()` | semua `index` |
| Hitung tanpa load | `->count()` / `->exists()` | Dashboard, Wilayah |
| Hitung relasi | `->withCount('rel')` | `WilayahController::index` |
| Agregat + chart | `selectRaw + groupBy` | Dashboard |
| 1 query dasar, banyak hasil | `(clone $query)` | `LaporanController::index` |
| Lookup di loop | `->pluck('id','kode')` | `PelautImport` |
| Payload API ramping | `with('rel:id,kolom')` | `PelautApiController` |
