<?php

namespace App\Http\Controllers;

use App\Models\AktivitasLog;
use App\Models\Dokumen;
use App\Models\Pelaut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    public function storePelaut(Request $request, Pelaut $pelaut)
    {
        $data = $request->validate([
            'jenis_dokumen' => ['required', 'string', 'max:100'],
            'file'          => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $file = $request->file('file');
        $path = $file->store('dokumen/pelaut', 'public');

        $pelaut->dokumens()->create([
            'jenis_dokumen'  => $data['jenis_dokumen'],
            'nama_file'      => $file->getClientOriginalName(),
            'path_file'      => $path,
            'status_dokumen' => 'pending',
        ]);

        AktivitasLog::catat('upload_dokumen', 'pelaut', $pelaut->id);

        return back()->with('success', 'Dokumen berhasil diupload.');
    }

    public function destroy(Dokumen $dokumen)
    {
        if ($dokumen->path_file && Storage::disk('public')->exists($dokumen->path_file)) {
            Storage::disk('public')->delete($dokumen->path_file);
        }

        $refId = $dokumen->documentable_id;
        $dokumen->delete();
        AktivitasLog::catat('hapus_dokumen', 'pelaut', $refId);

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
