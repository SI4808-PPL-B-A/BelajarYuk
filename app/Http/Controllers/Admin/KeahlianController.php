<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KeahlianPengajar;
use App\Models\Pengajar;
use Illuminate\Http\Request;

class KeahlianController extends Controller
{
    public function index(Request $request)
    {
        $data = KeahlianPengajar::withCount('pengajar')
            ->orderBy('nama_bidang')
            ->get();

        $pengajar = Pengajar::with('pengguna', 'keahlian')
            ->when($request->filled('keahlian'), function ($query) use ($request) {
                $query->whereHas('keahlian', function ($q) use ($request) {
                    $q->where('keahlian_pengajar.id_keahlian', $request->keahlian);
                });
            })
            ->get();

        return view('admin.keahlian.index', compact('data', 'pengajar'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:255|unique:keahlian_pengajar,kode',
            'nama_bidang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        KeahlianPengajar::create($validated);

        return back()->with('success', 'Keahlian berhasil ditambahkan.');
    }
}