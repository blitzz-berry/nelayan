<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelaut;
use Illuminate\Http\Request;

class PelautApiController extends Controller
{
    /**
     * GET /api/pelaut — list pelaut (butuh token), mendukung filter query param.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['keyword', 'wilayah_id', 'status_verifikasi', 'status_kerja']);

        $pelauts = Pelaut::with('wilayah:id,nama_wilayah,kode_wilayah')
            ->filter($filters)
            ->latest()
            ->paginate(15);

        return response()->json($pelauts);
    }

    /**
     * GET /api/pelaut/{pelaut} — detail satu pelaut beserta dokumennya.
     */
    public function show(Pelaut $pelaut)
    {
        return response()->json($pelaut->load(['wilayah', 'dokumens']));
    }
}
