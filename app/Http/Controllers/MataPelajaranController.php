<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MataPelajaranController extends Controller
{
    /**
     * Tampilkan daftar seluruh mata pelajaran beserta jenjangnya.
     *
     * GET /mapel
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'id_jenjang' => ['nullable', 'integer', 'exists:jenjang_pendidikan,id_jenjang'],
            'jenjang' => ['nullable', 'integer', 'exists:jenjang_pendidikan,id_jenjang'],
        ]);

        $query = MataPelajaran::with('jenjang')->orderBy('nama');

        if ($request->filled('id_jenjang')) {
            $query->where('id_jenjang', $request->query('id_jenjang'));
        } elseif ($request->filled('jenjang')) {
            $query->where('id_jenjang', $request->query('jenjang'));
        }

        $mapel = $query->get();

        return response()->json($mapel);
    }

    /**
     * Simpan mata pelajaran baru.
     *
     * POST /mapel
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode'       => ['required', 'string', 'max:50', 'unique:mata_pelajaran,kode'],
            'nama'       => ['required', 'string', 'max:255'],
            'id_jenjang' => ['required', 'integer', 'exists:jenjang_pendidikan,id_jenjang'],
        ]);

        $mapel = MataPelajaran::create($validated);
        $mapel->load('jenjang');

        return response()->json($mapel, 201);
    }

    /**
     * Tampilkan detail satu mata pelajaran beserta jenjangnya.
     *
     * GET /mapel/{id}
     */
    public function show(int $id): JsonResponse
    {
        $mapel = MataPelajaran::with('jenjang')->findOrFail($id);

        return response()->json($mapel);
    }

    /**
     * Perbarui seluruh kolom mata pelajaran.
     *
     * PUT /mapel/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $mapel = MataPelajaran::findOrFail($id);

        $validated = $request->validate([
            'kode'       => ['required', 'string', 'max:50', 'unique:mata_pelajaran,kode,' . $id . ',id_mapel'],
            'nama'       => ['required', 'string', 'max:255'],
            'id_jenjang' => ['required', 'integer', 'exists:jenjang_pendidikan,id_jenjang'],
        ]);

        $mapel->update($validated);
        $mapel->load('jenjang');

        return response()->json($mapel);
    }

    /**
     * Hapus mata pelajaran.
     * Ditolak bila masih memiliki kelas terkait.
     *
     * DELETE /mapel/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $mapel = MataPelajaran::findOrFail($id);

        if ($mapel->kelas()->exists()) {
            return response()->json([
                'message' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki kelas terkait.',
            ], 422);
        }

        if ($mapel->bab()->exists()) {
            return response()->json([
                'message' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki bab terkait.',
            ], 422);
        }

        if ($mapel->soal()->exists()) {
            return response()->json([
                'message' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki soal terkait.',
            ], 422);
        }

        $mapel->delete();

        return response()->json(['message' => 'Mata pelajaran berhasil dihapus.']);
    }
}

