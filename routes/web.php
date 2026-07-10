<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PelautController;
use App\Http\Controllers\VerifikasiController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route(Auth::user()->dashboardRoute())
        : redirect()->route('login');
});

// ---------- Authentication ----------
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/coming-soon', fn () => view('coming-soon'))->middleware('auth')->name('coming-soon');

// ---------- Super Admin: user & wilayah ----------
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');
    Route::resource('users', UserController::class)->names('admin.users')->except('show');
    Route::resource('wilayah', WilayahController::class)->except('show'); // URL /admin/wilayah, name wilayah.*
});

// ---------- Modul Pelaut + Dokumen ----------
Route::middleware(['auth', 'role:super_admin,operator_pelaut'])->group(function () {
    Route::get('/pelaut/dashboard', [DashboardController::class, 'pelaut'])->name('pelaut.dashboard');
    Route::get('/pelaut/export', [PelautController::class, 'export'])->name('pelaut.export');
    Route::post('/pelaut/import', [PelautController::class, 'import'])->name('pelaut.import');
    Route::post('/pelaut/{pelaut}/dokumen', [DokumenController::class, 'storePelaut'])->name('pelaut.dokumen.store');
    Route::delete('/dokumen/{dokumen}', [DokumenController::class, 'destroy'])->name('dokumen.destroy');
    Route::resource('pelaut', PelautController::class);
});

// ---------- Verifikasi (Verifikator & Super Admin) ----------
Route::middleware(['auth', 'role:super_admin,verifikator'])->prefix('verifikasi')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'verifikasi'])->name('verifikasi.dashboard');
    Route::get('/', [VerifikasiController::class, 'index'])->name('verifikasi.index');
    Route::get('/pelaut/{pelaut}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
    Route::patch('/pelaut/{pelaut}', [VerifikasiController::class, 'updatePelaut'])->name('verifikasi.pelaut.update');
});

// ---------- Laporan (Viewer/Pimpinan & Super Admin) ----------
Route::middleware(['auth', 'role:super_admin,viewer'])->prefix('laporan')->group(function () {
    Route::get('/dashboard', [LaporanController::class, 'dashboard'])->name('laporan.dashboard');
    Route::get('/', [LaporanController::class, 'index'])->name('laporan.index');
});
