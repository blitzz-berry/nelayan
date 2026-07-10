<?php

namespace App\Http\Controllers;

use App\Http\Requests\WilayahRequest;
use App\Models\AktivitasLog;
use App\Models\Wilayah;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function index(Request $request)
    {
        $wilayahs = Wilayah::withCount('pelauts')
            ->when($request->keyword, function ($q, $keyword) {
                $q->where('nama_wilayah', 'like', "%{$keyword}%")
                  ->orWhere('kode_wilayah', 'like', "%{$keyword}%");
            })
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('wilayah.index', compact('wilayahs'));
    }

    public function create()
    {
        return view('wilayah.create');
    }

    public function store(WilayahRequest $request)
    {
        $wilayah = Wilayah::create($request->validated());
        AktivitasLog::catat('create', 'wilayah', $wilayah->id);

        return redirect()->route('wilayah.index')->with('success', 'Wilayah berhasil ditambahkan.');
    }

    public function edit(Wilayah $wilayah)
    {
        return view('wilayah.edit', compact('wilayah'));
    }

    public function update(WilayahRequest $request, Wilayah $wilayah)
    {
        $wilayah->update($request->validated());
        AktivitasLog::catat('update', 'wilayah', $wilayah->id);

        return redirect()->route('wilayah.index')->with('success', 'Wilayah berhasil diperbarui.');
    }

    public function destroy(Wilayah $wilayah)
    {
        if ($wilayah->pelauts()->exists()) {
            return redirect()->route('wilayah.index')
                ->with('error', 'Wilayah tidak dapat dihapus karena masih dipakai data pelaut.');
        }

        $wilayah->delete();
        AktivitasLog::catat('delete', 'wilayah', $wilayah->id);

        return redirect()->route('wilayah.index')->with('success', 'Wilayah berhasil dihapus.');
    }
}
