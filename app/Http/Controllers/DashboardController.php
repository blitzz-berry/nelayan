<?php

namespace App\Http\Controllers;

use App\Models\Pelaut;
use App\Models\Wilayah;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function admin()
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

        return view('admin.dashboard', compact('stats', 'pelautPerWilayah'));
    }

    public function pelaut()
    {
        $userId = Auth::id();
        $stats = [
            'total'   => Pelaut::where('user_id', $userId)->count(),
            'pending' => Pelaut::where('user_id', $userId)->where('status_verifikasi', 'pending')->count(),
            'valid'   => Pelaut::where('user_id', $userId)->where('status_verifikasi', 'valid')->count(),
        ];
        $terbaru = Pelaut::where('user_id', $userId)->with('wilayah')->latest()->take(10)->get();

        return view('pelaut.dashboard', compact('stats', 'terbaru'));
    }

    public function verifikasi()
    {
        $stats = [
            'pending_pelaut' => Pelaut::where('status_verifikasi', 'pending')->count(),
        ];
        $pelautPending = Pelaut::where('status_verifikasi', 'pending')->with('wilayah')->latest()->take(10)->get();

        return view('verifikasi.dashboard', compact('stats', 'pelautPending'));
    }
}
