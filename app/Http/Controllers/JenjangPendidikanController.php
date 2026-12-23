<?php

namespace App\Http\Controllers;

use App\Models\JenjangPendidikan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class JenjangPendidikanController extends Controller
{
    /**
     * Tampilkan daftar seluruh jenjang pendidikan.
     *
     * GET /jenjang
     */
    public function index(): JsonResponse
    {
        $jenjang = JenjangPendidikan::withCount('mataPelajaran')->orderBy('urutan')->get();

        return response()->json($jenjang);
    }

    /**
     * Simpan jenjang pendidikan baru.
     *
     * POST /jenjang
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama'      => ['required', 'string', 'max:255', 'unique:jenjang_pendidikan,nama'],
            'deskripsi' => ['nullable', 'string'],
            'urutan'    => ['required', 'integer', 'min:1'],
        ]);

        $jenjang = JenjangPendidikan::create($validated);

        return response()->json($jenjang, 201);
    }

    /**
     * Tampilkan detail satu jenjang pendidikan.
     *
     * GET /jenjang/{id}
     */
    public function show(int $id): JsonResponse
    {
        $jenjang = JenjangPendidikan::findOrFail($id);

        return response()->json($jenjang);
    }

    /**
     * Perbarui seluruh kolom jenjang pendidikan.
     *
     * PUT /jenjang/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $jenjang = JenjangPendidikan::findOrFail($id);

        $validated = $request->validate([
            'nama'      => [
                'required',
                'string',
                'max:255',
                Rule::unique('jenjang_pendidikan', 'nama')->ignore($jenjang->id_jenjang, 'id_jenjang'),
            ],
            'deskripsi' => ['nullable', 'string'],
            'urutan'    => ['required', 'integer', 'min:1'],
        ]);

        $jenjang->update($validated);

        return response()->json($jenjang);
    }

    /**
     * Hapus jenjang pendidikan.
     * Ditolak bila masih memiliki mata pelajaran terkait.
     *
     * DELETE /jenjang/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $jenjang = JenjangPendidikan::findOrFail($id);

        if ($jenjang->mataPelajaran()->exists()) {
            return response()->json([
                'message' => 'Jenjang pendidikan tidak dapat dihapus karena masih memiliki mata pelajaran terkait.',
            ], 422);
        }

        if ($jenjang->siswa()->exists()) {
            return response()->json([
                'message' => 'Jenjang pendidikan tidak dapat dihapus karena masih digunakan oleh siswa terdaftar.',
            ], 422);
        }

        $jenjang->delete();

        return response()->json(['message' => 'Jenjang pendidikan berhasil dihapus.']);
    }
}

