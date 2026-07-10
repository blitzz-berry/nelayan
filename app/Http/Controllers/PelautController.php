<?php

namespace App\Http\Controllers;

use App\Exports\PelautExport;
use App\Http\Requests\PelautRequest;
use App\Imports\PelautImport;
use App\Models\AktivitasLog;
use App\Models\Pelaut;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class PelautController extends Controller
{
    /**
     * List pelaut dengan filter query parameter + eager loading (hindari N+1).
     * /pelaut?keyword=Rizki&wilayah_id=1&status_verifikasi=pending&status_kerja=aktif
     */
    public function index(Request $request)
    {
        $filters = $request->only(['keyword', 'wilayah_id', 'status_verifikasi', 'status_kerja']);

        $pelauts = Pelaut::with(['wilayah', 'dokumens'])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $wilayahs = Wilayah::orderBy('nama_wilayah')->get();

        return view('pelaut.index', compact('pelauts', 'wilayahs', 'filters'));
    }

    public function create()
    {
        $this->authorize('create', Pelaut::class);
        $wilayahs = Wilayah::where('status', 'active')->orderBy('nama_wilayah')->get();

        return view('pelaut.create', compact('wilayahs'));
    }

    public function store(PelautRequest $request)
    {
        $this->authorize('create', Pelaut::class);
        $data = $request->validated();
        $data['user_id'] = Auth::id();
        $data['status_verifikasi'] = 'pending';

        $pelaut = Pelaut::create($data);
        AktivitasLog::catat('create', 'pelaut', $pelaut->id);

        return redirect()->route('pelaut.index')
            ->with('success', 'Data pelaut berhasil ditambahkan.');
    }

    public function show(Pelaut $pelaut)
    {
        $pelaut->load(['wilayah', 'dokumens', 'user']);

        return view('pelaut.show', compact('pelaut'));
    }

    public function edit(Pelaut $pelaut)
    {
        $this->authorize('update', $pelaut);
        $wilayahs = Wilayah::where('status', 'active')->orderBy('nama_wilayah')->get();

        return view('pelaut.edit', compact('pelaut', 'wilayahs'));
    }

    public function update(PelautRequest $request, Pelaut $pelaut)
    {
        $this->authorize('update', $pelaut);
        $pelaut->update($request->validated());
        AktivitasLog::catat('update', 'pelaut', $pelaut->id);

        return redirect()->route('pelaut.index')
            ->with('success', 'Data pelaut berhasil diperbarui.');
    }

    public function destroy(Pelaut $pelaut)
    {
        $this->authorize('delete', $pelaut);
        $pelaut->delete();
        AktivitasLog::catat('delete', 'pelaut', $pelaut->id);

        return redirect()->route('pelaut.index')
            ->with('success', 'Data pelaut berhasil dihapus.');
    }

    /**
     * Export data pelaut (mengikuti filter aktif) ke file Excel .xlsx.
     */
    public function export(Request $request)
    {
        $filters = $request->only(['keyword', 'wilayah_id', 'status_verifikasi', 'status_kerja']);
        AktivitasLog::catat('export_excel', 'pelaut');

        return Excel::download(new PelautExport($filters), 'data-pelaut-' . now()->format('Ymd_His') . '.xlsx');
    }

    /**
     * Import data pelaut dari file Excel/CSV.
     */
    public function import(Request $request)
    {
        $this->authorize('create', Pelaut::class);
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $import = new PelautImport();
        Excel::import($import, $request->file('file'));
        AktivitasLog::catat('import_excel', 'pelaut', $import->berhasil);

        $msg = "Import selesai: {$import->berhasil} data ditambahkan.";
        if (! empty($import->gagal)) {
            return redirect()->route('pelaut.index')
                ->with('success', $msg)
                ->with('error', 'Sebagian gagal: ' . implode(' | ', array_slice($import->gagal, 0, 10)));
        }

        return redirect()->route('pelaut.index')->with('success', $msg);
    }
}
