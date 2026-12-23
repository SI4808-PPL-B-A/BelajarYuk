<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MateriBelajarService
{
    public function namaMataPelajaran(?int $idMapel): string
    {
        if ($idMapel && Schema::hasTable('mata_pelajaran')) {
            $namaDb = DB::table('mata_pelajaran')->where('id_mapel', $idMapel)->value('nama');
            if ($namaDb) {
                return (string) $namaDb;
            }
        }

        return 'Mapel #' . ($idMapel ?? '-');
    }

    public function ekstrakYoutubeEmbed(string $url): ?string
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
    }

    public function cariIdPengajar(Request $request)
    {
        $user = $request->user();
        if (! $user || ! Schema::hasTable('pengajar')) {
            return null;
        }

        if (Schema::hasColumn('pengajar', 'user_id')) {
            return DB::table('pengajar')->where('user_id', $user->id)->value('id_pengajar');
        }

        if (! Schema::hasColumn('pengajar', 'id_pengguna')) {
            return null;
        }

        $idPengguna = $this->cariIdPenggunaPengajar($user);

        return $idPengguna
            ? DB::table('pengajar')->where('id_pengguna', $idPengguna)->value('id_pengajar')
            : null;
    }

    private function cariIdPenggunaPengajar($user)
    {
        if (isset($user->id_pengguna) && $user->id_pengguna) {
            return $user->id_pengguna;
        }

        if (! Schema::hasTable('pengguna')) {
            return $user->id ?? null;
        }

        return DB::table('pengguna')->where('id_pengguna', $user->id)->value('id_pengguna')
            ?? ($user->email ? DB::table('pengguna')->where('email', $user->email)->value('id_pengguna') : null);
    }

    public function susunPayloadSesuaiTipe(Request $request, array $data, ?Materi $materi = null): array
    {
        $pathLama = $materi?->path_berkas;
        $hasil = [
            'id_topik' => $data['id_topik'],
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'isi_teks' => $data['tipe'] === 'teks' ? $data['isi_teks'] : null,
            'tautan' => $data['tipe'] === 'video' ? $data['tautan'] : null,
            'path_berkas' => null,
        ];

        if ($data['tipe'] !== 'pdf') {
            $this->hapusBerkasJikaAda($pathLama);

            return $hasil;
        }

        if ($request->hasFile('berkas')) {
            $hasil['path_berkas'] = $request->file('berkas')->store('materi', 'public');
            $this->hapusBerkasJikaAda($pathLama);
        } else {
            $hasil['path_berkas'] = $pathLama;
        }

        return $hasil;
    }

    public function hapusBerkasJikaAda(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
