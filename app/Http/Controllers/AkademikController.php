<?php

namespace App\Http\Controllers;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\View\View;

class AkademikController extends Controller
{
    /**
     * Tampilkan halaman Dashboard Akademik.
     */
    public function index(): View
    {
        $jenjangList = JenjangPendidikan::withCount('mataPelajaran')
            ->orderBy('urutan')
            ->get();

        $mapelList = MataPelajaran::with('jenjang')
            ->orderBy('nama')
            ->get();

        $kelasList = Kelas::with(['mataPelajaran.jenjang', 'pengajar'])
            ->orderBy('nama')
            ->get();

        $pengajarList = User::orderBy('name')->get();

        return view('akademik', compact('jenjangList', 'mapelList', 'kelasList', 'pengajarList'));
    }
}

