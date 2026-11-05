<?php

namespace App\Http\Controllers;

use App\Models\JenjangPendidikan;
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

        return view('akademik', compact('jenjangList'));
    }
}

