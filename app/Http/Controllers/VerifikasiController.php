<?php

namespace App\Http\Controllers;

use App\Models\AktivitasLog;
use App\Models\Pelaut;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VerifikasiController extends Controller
{
    /**
     * Daftar data pelaut untuk diverifikasi (default menampilkan yang pending).
     */
    public function index(Request $request)
    {
        $filters = $request->only(['keyword', 'wilayah_id', 'status_verifikasi']);
        $filters['status_verifikasi'] = $filters['status_verifikasi'] ?? 'pending';

        $pelauts = Pelaut::with('wilayah')
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $wilayahs = Wilayah::orderBy('nama_wilayah')->get();

        return view('verifikasi.index', compact('pelauts', 'wilayahs', 'filters'));
    }

    public function show(Pelaut $pelaut)
    {
        $pelaut->load(['wilayah', 'dokumens']);

        return view('verifikasi.show', compact('pelaut'));
    }

    /**
     * Verifikator HANYA boleh mengubah status_verifikasi dan catatan_verifikasi.
     * Data inti (NIK, nama, nomor buku pelaut) tidak boleh diubah di sini.
     */
    public function updatePelaut(Request $request, Pelaut $pelaut)
    {
        $data = $request->validate([
            'status_verifikasi'  => ['required', Rule::in(['pending', 'valid', 'ditolak', 'perlu_perbaikan'])],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        // Catatan wajib jika status ditolak atau perlu_perbaikan.
        if (in_array($data['status_verifikasi'], ['ditolak', 'perlu_perbaikan'], true)
            && blank($data['catatan_verifikasi'] ?? null)) {
            return back()->withErrors([
                'catatan_verifikasi' => 'Catatan verifikasi wajib diisi jika status ditolak atau perlu perbaikan.',
            ])->withInput();
        }

        $pelaut->update([
            'status_verifikasi'  => $data['status_verifikasi'],
            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
        ]);

        AktivitasLog::catat('verifikasi:' . $data['status_verifikasi'], 'pelaut', $pelaut->id);

        return redirect()->route('verifikasi.index')
            ->with('success', 'Status verifikasi pelaut berhasil diperbarui.');
    }
}
