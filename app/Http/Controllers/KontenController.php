<?php

namespace App\Http\Controllers;

class KontenController extends Controller
{
    /**
     * Halaman pilihan Konten Pembelajaran: menuju Bab dan Topik (PBI-08)
     * atau Materi Belajar (PBI-07).
     */
    public function index()
    {
        return view('konten.index');
    }
}

