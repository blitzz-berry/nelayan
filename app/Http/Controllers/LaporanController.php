<?php

namespace App\Http\Controllers;

use App\Models\Pelaut;
use App\Models\Wilayah;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Dashboard ringkas untuk Viewer/Pimpinan.
     */
    public function dashboard()
    {
        $stats = [
            'total_pelaut'  => Pelaut::count(),
            'pending'       => Pelaut::where('status_verifikasi', 'pending')->count(),
            'valid'         => Pelaut::where('status_verifikasi', 'valid')->count(),
            'ditolak'       => Pelaut::where('status_verifikasi', 'ditolak')->count(),
            'wilayah_aktif' => Wilayah::where('status', 'active')->count(),
        ];

        $pelautPerWilayah = Pelaut::selectRaw('wilayah_id, COUNT(*) as total')
            ->groupBy('wilayah_id')->with('wilayah')->get();

        return view('laporan.dashboard', compact('stats', 'pelautPerWilayah'));
    }

    /**
     * Laporan pelaut dengan filter wilayah, status, dan periode tanggal.
     * /laporan?wilayah_id=1&status_verifikasi=valid&tanggal_awal=2026-01-01&tanggal_akhir=2026-12-31
     */
    public function index(Request $request)
    {
        $filters = $request->only(['wilayah_id', 'status_verifikasi', 'tanggal_awal', 'tanggal_akhir']);

        $query = Pelaut::with('wilayah')
            ->when($filters['wilayah_id'] ?? null, fn ($q, $v) => $q->where('wilayah_id', $v))
            ->when($filters['status_verifikasi'] ?? null, fn ($q, $v) => $q->where('status_verifikasi', $v))
            ->when($filters['tanggal_awal'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['tanggal_akhir'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        $pelauts  = (clone $query)->latest()->paginate(15)->withQueryString();
        $total    = (clone $query)->count();
        $wilayahs = Wilayah::orderBy('nama_wilayah')->get();

        return view('laporan.index', compact('pelauts', 'total', 'wilayahs', 'filters'));
    }
}
