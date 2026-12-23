@extends('layouts.app')

@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $kolom = App\Support\Tampilan::kolomDaftar($res);
    $slugModul = $res['slug'] ?? '';

    // Pengelompokan baris menjadi panel Drill-Down agar mudah dilihat dan dicari
    $koleksi = $rows->getCollection();
    $grupDrill = $koleksi->groupBy(function ($baris) use ($slugModul, $res, $kolom) {
        if ($slugModul === 'kelas') {
            $namaKls = (string) ($baris->nama ?? '');
            if (preg_match('/\b(1[0-2]|[7-9])\s*([A-D])?\b/i', $namaKls, $m)) {
                $tk = (int) $m[1];
                $jj = $tk <= 9 ? 'SMP' : 'SMA';
                return "Kelas {$tk} ({$jj}) — Rombel A, B, C, D";
            }
            return 'Kelas Lainnya';
        }
        if ($slugModul === 'siswa') {
            return 'Jenjang: ' . ($baris->jenjang?->nama ?? 'Belum Ditentukan');
        }
        if ($slugModul === 'pengajar') {
            return 'Pendidikan: ' . ($baris->pendidikan_terakhir ?: 'Umum');
        }
        if ($slugModul === 'jenjang') {
            return 'Tahap ' . ($baris->urutan ?? '-') . ' — ' . ($baris->nama ?? 'Jenjang');
        }
        if ($slugModul === 'mapel') {
            return 'Jenjang: ' . ($baris->jenjang?->nama ?? 'Umum');
        }
        if ($slugModul === 'materi') {
            $babJudul = $baris->topik?->bab?->judul;
            $topikJudul = $baris->topik?->judul ?? 'Topik Umum';
            return ($babJudul ? $babJudul . ' · ' : '') . $topikJudul;
        }
        if ($slugModul === 'bab') {
            return 'Mata Pelajaran: ' . ($baris->mataPelajaran?->nama ?? 'Umum');
        }
        if ($slugModul === 'topik') {
            return 'Bab: ' . ($baris->bab?->judul ?? 'Umum');
        }
        if ($slugModul === 'tugas') {
            return 'Kelas: ' . ($baris->kelasRelasi?->nama ?? ($baris->kelas ? 'Kelas ' . $baris->kelas : 'Semua Kelas'));
        }
        if ($slugModul === 'absensi') {
            return 'Status Kehadiran: ' . ucfirst((string) ($baris->status ?? 'Hadir'));
        }
        if ($slugModul === 'forum') {
            return 'Status Diskusi: ' . ucfirst((string) ($baris->status ?? 'Buka'));
        }
        if ($slugModul === 'pengumuman') {
            return 'Sasaran: ' . ucfirst((string) ($baris->peran_sasaran ?? 'Semua')) . ' · Status: ' . ucfirst((string) ($baris->status ?? 'Tayang'));
        }

        // Fallback generik untuk modul lain (notifikasi, audit, dll.)
        foreach ($kolom as $c) {
            if (str_contains($c, '.')) {
                $val = App\Support\Tampilan::nilai($baris, $c);
                if ($val && $val !== '—') {
                    return App\Support\Tampilan::label($c) . ': ' . $val;
                }
            }
        }
        if (isset($baris->tipe)) {
            return 'Kategori: ' . strtoupper((string) $baris->tipe);
        }
        if (isset($baris->aksi)) {
            return 'Aksi: ' . ucfirst((string) $baris->aksi);
        }

        return $res['label'];
    });

    if ($slugModul === 'kelas') {
        $grupDrill = $grupDrill->sortBy(function ($items, $key) {
            if (preg_match('/Kelas (\d+)/', $key, $m)) {
                return (int) $m[1];
            }
            return 99;
        });
    }

    // Khusus Konten Pembelajaran (PBI-08 & PBI-07): Susun hierarki 3-Level: Bab ➔ Topik ➔ Materi Belajar
    $pohonBabKonten = collect();
    if ($slugModul === 'materi') {
        $materiByTopik = $koleksi->groupBy(fn ($m) => $m->id_topik ?? 0);

        if (auth()->check() && ! auth()->user()->isSiswa() && $cari === '') {
            // Untuk Pengajar & Admin: tampilkan seluruh Bab & Topik (termasuk yang baru dibuat & belum ada materi)
            $semuaBab = App\Models\Bab::with(['mataPelajaran', 'topik' => fn ($q) => $q->orderBy('urutan')])
                ->orderBy('id_mapel')
                ->orderBy('urutan')
                ->get();

            $pohonBabKonten = $semuaBab->mapWithKeys(function ($babObj) use ($materiByTopik) {
                $topikGrup = $babObj->topik->mapWithKeys(function ($topikObj) use ($materiByTopik) {
                    return [
                        $topikObj->id_topik => [
                            'topik' => $topikObj,
                            'materi' => $materiByTopik->get($topikObj->id_topik, collect()),
                        ],
                    ];
                });

                return [
                    $babObj->id_bab => [
                        'bab' => $babObj,
                        'topik_list' => $topikGrup,
                    ],
                ];
            });
        } else {
            // Untuk Siswa (atau saat mode pencarian): hanya tampilkan Bab ➔ Topik ➔ Materi dari hasil yang berhak dilihat siswa
            $pohonBabKonten = $koleksi->groupBy(fn ($m) => $m->topik?->bab?->id_bab ?? 0)
                ->map(function ($materiPerBab) {
                    $babObj = $materiPerBab->first()?->topik?->bab;
                    $topikGrup = $materiPerBab->groupBy(fn ($m) => $m->id_topik ?? 0)
                        ->map(function ($materiPerTopik) {
                            return [
                                'topik' => $materiPerTopik->first()?->topik,
                                'materi' => $materiPerTopik,
                            ];
                        })
                        ->sortBy(fn ($t) => (int) ($t['topik']->urutan ?? 99));

                    return [
                        'bab' => $babObj,
                        'topik_list' => $topikGrup,
                    ];
                })
                ->sortBy(fn ($b) => (int) ($b['bab']->urutan ?? 99));
        }
    }
@endphp

@section('judul', $res['label'])
@section('sub', $res['kelompok'])
@section('kelas-body', 'hal-daftar')

@section('aksi')
    <form class="cari" method="get" action="{{ route($s.'.index') }}">
        <input type="search" name="q" value="{{ $cari }}" placeholder="Cari {{ strtolower($res['label']) }}…">
        <button class="tombol tombol-halus" type="submit">Cari</button>
    </form>
    @if($canManage)
        @if($slugModul === 'materi')
            <a class="tombol tombol-halus" href="{{ route('bab.create') }}">+ 1. Bab</a>
            <a class="tombol tombol-halus" href="{{ route('topik.create') }}">+ 2. Topik</a>
            <a class="tombol tombol-utama" href="{{ route('materi.create') }}">+ 3. Materi Belajar</a>
        @else
            <a class="tombol tombol-utama" href="{{ route($s.'.create') }}">+ Tambah {{ $res['satu'] }}</a>
        @endif
    @endif
@endsection

@section('isi')
<div class="baris-aksi">
    <span class="chip chip-sorot">{{ $res['kelompok'] }}</span>
    <span class="chip">Menampilkan <b>{{ $rows->total() }}</b> baris</span>
    @if($cari !== '')<span class="chip chip-sorot">Kata kunci: “{{ $cari }}” · <a href="{{ route($s.'.index') }}">bersihkan</a></span>@endif
    @if($canManage)
        <span class="chip chip-hijau">Peran Anda dapat mengubah data</span>
    @else
        <span class="chip chip-abu">Peran Anda hanya dapat melihat</span>
    @endif
</div>

@if($slugModul === 'absensi')
    <div class="panel mb-4 p-3" role="note">
        Riwayat dari alur absensi lama tetap tersimpan dan hanya-baca di
        <a href="{{ route('attendance.index') }}" style="text-decoration:underline;">Arsip Presensi Lama</a>.
        <a class="tombol tombol-utama ml-3" href="{{ route('absensi.bulk.index') }}">Isi Presensi Satu Kelas</a>
    </div>
    <section class="panel panel-tabel mb-4 p-4">
        <form method="get" action="{{ route($s.'.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-6">
            <input type="hidden" name="q" value="{{ $cari }}">
            <label class="grid gap-1">
                <span class="kecil font-semibold">Kelas</span>
                <select name="id_kelas" class="rounded border p-2">
                    <option value="">Semua kelas yang dapat diakses</option>
                    @foreach($classOptions as $kelas)
                        <option value="{{ $kelas->id_kelas }}" @selected((string) ($filters['id_kelas'] ?? '') === (string) $kelas->id_kelas)>
                            {{ $kelas->nama }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1">
                <span class="kecil font-semibold">Sesi</span>
                <select name="id_sesi" class="rounded border p-2">
                    <option value="">Semua sesi</option>
                    @foreach($sessionOptions as $sesi)
                        <option value="{{ $sesi->id_sesi }}" @selected((string) ($filters['id_sesi'] ?? '') === (string) $sesi->id_sesi)>
                            {{ $sesi->nama }} · {{ $sesi->tanggal_pertemuan->format('d M Y') }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1">
                <span class="kecil font-semibold">Dari tanggal</span>
                <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] ?? '' }}" class="rounded border p-2">
            </label>
            <label class="grid gap-1">
                <span class="kecil font-semibold">Sampai tanggal</span>
                <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] ?? '' }}" class="rounded border p-2">
            </label>
            <label class="grid gap-1">
                <span class="kecil font-semibold">Status</span>
                <select name="status" class="rounded border p-2">
                    <option value="">Semua status</option>
                    @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'] as $nilaiStatus => $labelStatus)
                        <option value="{{ $nilaiStatus }}" @selected(($filters['status'] ?? '') === $nilaiStatus)>{{ $labelStatus }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-2">
                <button class="tombol tombol-utama" type="submit">Terapkan</button>
                <a class="tombol tombol-halus" href="{{ route($s.'.index') }}">Reset</a>
                @if($canManage || auth()->user()->isAdmin())
                    <a class="tombol tombol-halus" href="{{ route('absensi.export', request()->query()) }}">Ekspor CSV</a>
                @endif
            </div>
        </form>
    </section>

    <section class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="Rekapitulasi presensi">
        <div class="panel p-3"><div class="kecil">Total catatan</div><strong>{{ $rekapPresensi->total }}</strong></div>
        <div class="panel p-3"><div class="kecil">Hadir</div><strong>{{ $rekapPresensi->hadir }}</strong></div>
        <div class="panel p-3"><div class="kecil">Izin</div><strong>{{ $rekapPresensi->izin }}</strong></div>
        <div class="panel p-3"><div class="kecil">Sakit</div><strong>{{ $rekapPresensi->sakit }}</strong></div>
        <div class="panel p-3"><div class="kecil">Alpa</div><strong>{{ $rekapPresensi->alpa }}</strong></div>
        <div class="panel p-3"><div class="kecil">Persentase hadir</div><strong>{{ number_format($rekapPresensi->persentase_hadir, 1, ',', '.') }}%</strong></div>
    </section>
@endif

@if(in_array($slugModul, ['kelas', 'tugas'], true))
    <div class="kelas-filter-bar" aria-label="Filter Drill-Down Kelas 7A sampai 12D">
        <a href="{{ route($s.'.index') }}" class="rombel-pil {{ $cari === '' ? 'aktif' : '' }}" style="padding:4px 10px;">Semua Kelas</a>
        @foreach([7, 8, 9, 10, 11, 12] as $tk)
            <div class="kelas-filter-grup">
                <a href="{{ route($s.'.index', ['q' => 'Kelas '.$tk]) }}"
                   class="kelas-filter-label {{ $cari === 'Kelas '.$tk ? ' underline' : '' }}">Kelas {{ $tk }}:</a>
                @foreach(['A', 'B', 'C', 'D'] as $hrf)
                    @php
                        $kueriKls = $slugModul === 'kelas' ? "Kelas {$tk}{$hrf}" : "{$tk}{$hrf}";
                    @endphp
                    <a href="{{ route($s.'.index', ['q' => $kueriKls]) }}"
                       class="rombel-pil {{ $cari === $kueriKls || $cari === "Kelas {$tk}{$hrf}" ? 'aktif' : '' }}">{{ $tk }}{{ $hrf }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
@endif

@if($slugModul === 'materi')
    <div class="alur-konten-bar">
        <div class="alur-langkah">
            <span>Alur Konten Pembelajaran:</span>
            <span class="alur-tahap"><b>1</b> Bab</span>
            <span class="alur-panah">➔</span>
            <span class="alur-tahap"><b>2</b> Topik</span>
            <span class="alur-panah">➔</span>
            <span class="alur-tahap"><b>3</b> Materi Belajar</span>
        </div>
    </div>
@endif

@if(!$rows->isEmpty())
    <div class="drill-toolbar">
        <div class="drill-toolbar-kiri">
            <input type="search" id="saring-instan-modul" class="drill-input-instan" placeholder="Ketik untuk saring cepat {{ $slugModul === 'materi' ? 'bab, topik, atau materi belajar' : 'baris & grup' }} di halaman ini…" autocomplete="off">
            <span id="status-saring-instan" class="chip" style="display:none;"></span>
        </div>
    </div>
@endif

@if($rows->isEmpty())
    <div class="panel panel-tabel">
        <p class="kosong" style="padding:18px 20px;">Belum ada data pada modul ini.
            @if($canManage) Klik <b>Tambah {{ $res['satu'] }}</b> untuk mengisi data pertama.@endif
        </p>
    </div>
@elseif($slugModul === 'materi')
    {{-- TAMPILAN GABUNGAN 3-LEVEL: BAB ➔ TOPIK ➔ MATERI BELAJAR --}}
    <div class="drill-daftar" id="wadah-drill-modul">
        @foreach($pohonBabKonten as $idBabKey => $itemBab)
            @php
                $babObj = $itemBab['bab'];
                $namaBab = $babObj ? ('Bab ' . ($babObj->urutan ?? '') . ': ' . $babObj->judul) : 'Bab Umum';
                $namaMapelBab = $babObj?->mataPelajaran?->nama ?? 'Mata Pelajaran';
            @endphp
            <details class="drill-panel" open data-drill-grup="{{ strtolower($namaBab.' '.$namaMapelBab) }}">
                <summary class="drill-kepala">
                    <div class="drill-kepala-kiri">
                        <span class="drill-sublencana" style="background:#111; color:#fff;">BAB</span>
                        <span>{{ $namaBab }}</span>
                        <span class="drill-sublencana">{{ $namaMapelBab }}</span>
                    </div>
                    <div class="drill-kepala-kanan">
                        @if($canManage && $babObj)
                            <span class="drill-aksi-cepat" onclick="event.stopPropagation();">
                                <a class="tautan-aksi" href="{{ route('topik.create', ['id_bab' => $babObj->id_bab]) }}">+ Topik</a>
                                <a class="tautan-aksi" href="{{ route('bab.show', $babObj->id_bab) }}">Detail Bab</a>
                                <a class="tautan-aksi" href="{{ route('bab.edit', $babObj->id_bab) }}">Ubah Bab</a>
                            </span>
                        @endif
                        @if(request()->is('forum*'))<span class="drill-panah fm-chevron-btn" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></span>@else<span class="drill-panah" aria-hidden="true">▾</span>@endif
                    </div>
                </summary>
                <div class="drill-topik-wadah">
                    @forelse($itemBab['topik_list'] as $idTopikKey => $itemTopik)
                        @php
                            $topikObj = $itemTopik['topik'];
                            $namaTopik = $topikObj ? ('Topik ' . ($topikObj->urutan ?? '') . ': ' . $topikObj->judul) : 'Topik Umum';
                        @endphp
                        <details class="drill-subpanel" open data-drill-topik="{{ strtolower($namaTopik) }}">
                            <summary class="drill-subkepala">
                                <div class="drill-kepala-kiri">
                                    <span class="drill-sublencana">TOPIK</span>
                                    <span>{{ $namaTopik }}</span>
                                </div>
                                <div class="drill-kepala-kanan">
                                    @if($canManage && $topikObj)
                                        <span class="drill-aksi-cepat" onclick="event.stopPropagation();">
                                            <a class="tautan-aksi" href="{{ route('materi.create', ['id_topik' => $topikObj->id_topik]) }}">+ Materi</a>
                                            <a class="tautan-aksi" href="{{ route('topik.show', $topikObj->id_topik) }}">Detail Topik</a>
                                            <a class="tautan-aksi" href="{{ route('topik.edit', $topikObj->id_topik) }}">Ubah Topik</a>
                                        </span>
                                    @endif
                                    @if(request()->is('forum*'))<span class="drill-panah fm-chevron-btn" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></span>@else<span class="drill-panah" aria-hidden="true">▾</span>@endif
                                </div>
                            </summary>
                            <div class="drill-isi panel-tabel">
                                @if($itemTopik['materi']->isEmpty())
                                    <p class="kosong" style="padding:12px 16px;">
                                        Belum ada materi pada topik ini.
                                        @if($canManage && $topikObj)
                                            <a href="{{ route('materi.create', ['id_topik' => $topikObj->id_topik]) }}" style="text-decoration:underline; font-weight:800;">+ Tambah Materi Belajar</a>
                                        @endif
                                    </p>
                                @else
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Materi Belajar</th>
                                            <th>Tipe</th>
                                            <th>Unggah Pada</th>
                                            <th class="kanan">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($itemTopik['materi'] as $baris)
                                            @php $id = $baris->{$baris->getKeyName()}; @endphp
                                            <tr class="baris-data-drill">
                                                <td>
                                                    <strong>{{ $baris->judul }}</strong>
                                                    @if($baris->isi_teks)
                                                        <div class="kecil" style="margin-top:2px;">{{ \Illuminate\Support\Str::limit($baris->isi_teks, 95) }}</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="chip">{{ App\Support\Tampilan::pilihan($res, 'tipe', App\Support\Tampilan::nilai($baris, 'tipe')) }}</span>
                                                    @if($url = App\Support\Tampilan::urlBerkas($baris, 'path_berkas'))
                                                        <a class="berkas-tautan" href="{{ $url }}" target="_blank" rel="noopener">Berkas</a>
                                                    @endif
                                                </td>
                                                <td>{{ App\Support\Tampilan::nilai($baris, 'unggah_pada') }}</td>
                                                <td class="kanan aksi-baris">
                                                    <a class="tautan-aksi" href="{{ route($s.'.show', $id) }}">Lihat</a>
                                                    @if(($canModerate ?? $canManage) || ($canManage && isset($baris->id_pembuat) && (int) $baris->id_pembuat === (int) auth()->id()))
                                                        <a class="tautan-aksi" href="{{ route($s.'.edit', $id) }}">Ubah</a>
                                                        <form method="post" action="{{ request()->is('forum*') ? route('forum.destroy', $id) : route($s.'.destroy', $id) }}"
                                                              @if(request()->is('forum*')) data-forum-judul="{{ $baris->judul ?? $res['satu'] }}" onsubmit="return fmResourceOpenDeleteModal(this)" @else data-konfirmasi="Hapus {{ $res['satu'] }} ini?" @endif>
                                                            @csrf @method('DELETE')@if(request()->is('forum*'))<input type="hidden" name="_asal" value="resource">@endif
                                                            <button class="tautan-aksi tautan-bahaya" type="submit">Hapus</button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @endif
                            </div>
                        </details>
                    @empty
                        <p class="kosong" style="padding:8px 4px;">
                            Belum ada topik pada bab ini.
                            @if($canManage && $babObj)
                                <a href="{{ route('topik.create', ['id_bab' => $babObj->id_bab]) }}" style="text-decoration:underline; font-weight:800;">+ Tambah Topik Pertama</a>
                            @endif
                        </p>
                    @endforelse
                </div>
            </details>
        @endforeach
    </div>
    <p id="pesan-saring-kosong" class="panel kosong" style="display:none; text-align:center; padding:18px;">
        Tidak ada bab, topik, atau materi yang cocok dengan kata kunci pencarian cepat Anda.
    </p>
@else
    <div class="drill-daftar" id="wadah-drill-modul">
        @foreach($grupDrill as $judulGrup => $daftarBaris)
            <details class="drill-panel" open data-drill-grup="{{ strtolower($judulGrup) }}">
                <summary class="drill-kepala">
                    <div class="drill-kepala-kiri">
                        <span>{{ $judulGrup }}</span>
                        @if($slugModul === 'kelas' && preg_match('/Kelas (\d+)/', $judulGrup, $mTk))
                            @php $noTk = (int) $mTk[1]; @endphp
                            @foreach(['A', 'B', 'C', 'D'] as $hrf)
                                <span class="drill-sublencana">{{ $noTk }}{{ $hrf }}</span>
                            @endforeach
                        @endif
                    </div>
                    <div class="drill-kepala-kanan">
                        @if(request()->is('forum*'))<span class="drill-panah fm-chevron-btn" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></span>@else<span class="drill-panah" aria-hidden="true">▾</span>@endif
                    </div>
                </summary>
                <div class="drill-isi panel-tabel">
                    <table>
                        <thead>
                            <tr>
                                @foreach($kolom as $c)
                                    <th>{{ $res['column_labels'][$c] ?? App\Support\Tampilan::label($c) }}</th>
                                @endforeach
                                <th class="kanan">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($daftarBaris as $baris)
                            @php $id = $baris->{$baris->getKeyName()}; @endphp
                            <tr class="baris-data-drill">
                                @foreach($kolom as $c)
                                    <td>
                                        @if(str_contains($c, '.'))
                                            <span class="relasi">{{ App\Support\Tampilan::nilai($baris, $c) }}</span>
                                        @else
                                            {{ App\Support\Tampilan::pilihan($res, $c, App\Support\Tampilan::nilai($baris, $c)) }}
                                            @if($url = App\Support\Tampilan::urlBerkas($baris, $c))
                                                <a class="berkas-tautan" href="{{ $url }}" target="_blank" rel="noopener">Berkas</a>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                                <td class="kanan aksi-baris">
                                    <a class="tautan-aksi" href="{{ route($s.'.show', $id) }}">Lihat</a>
                                    @if(($canModerate ?? $canManage) || ($canManage && isset($baris->id_pembuat) && (int) $baris->id_pembuat === (int) auth()->id()))
                                        <a class="tautan-aksi" href="{{ route($s.'.edit', $id) }}">Ubah</a>
                                        <form method="post" action="{{ request()->is('forum*') ? route('forum.destroy', $id) : route($s.'.destroy', $id) }}"
                                              @if(request()->is('forum*')) data-forum-judul="{{ $baris->judul ?? $res['satu'] }}" onsubmit="return fmResourceOpenDeleteModal(this)" @else data-konfirmasi="Hapus {{ $res['satu'] }} ini?" @endif>
                                            @csrf @method('DELETE')@if(request()->is('forum*'))<input type="hidden" name="_asal" value="resource">@endif
                                            <button class="tautan-aksi tautan-bahaya" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endforeach
    </div>
    <p id="pesan-saring-kosong" class="panel kosong" style="display:none; text-align:center; padding:18px;">
        Tidak ada baris yang cocok dengan kata kunci pencarian cepat Anda.
    </p>
@endif

<div class="paging">{{ $rows->links() }}</div>

@push('skrip')
<script>
    (function () {
        const input = document.getElementById('saring-instan-modul');
        const wadah = document.getElementById('wadah-drill-modul');
        const statusChip = document.getElementById('status-saring-instan');
        const pesanKosong = document.getElementById('pesan-saring-kosong');
        const btnBuka = document.getElementById('btn-drill-buka');
        const btnTutup = document.getElementById('btn-drill-tutup');
        if (!wadah) return;

        const panels = Array.from(wadah.querySelectorAll('details.drill-panel'));

        btnBuka?.addEventListener('click', function () {
            panels.forEach(function (p) { p.open = true; });
        });
        btnTutup?.addEventListener('click', function () {
            panels.forEach(function (p) { p.open = false; });
        });

        let tingkatAktif = '';
        let rombelAktif = '';

        function terapkanSaring() {
            const q = (input?.value || '').trim().toLowerCase();
            let totalBarisTampil = 0;

            panels.forEach(function (panel, idx) {
                const judulGrup = (panel.dataset.drillGrup || '').toLowerCase();
                const subPanels = Array.from(panel.querySelectorAll('details.drill-subpanel'));
                let hitungGrup = 0;

                if (subPanels.length > 0) {
                    subPanels.forEach(function (sub) {
                        const judulTopik = (sub.dataset.drillTopik || '').toLowerCase();
                        const rows = Array.from(sub.querySelectorAll('tr.baris-data-drill'));
                        let hitungSub = 0;
                        rows.forEach(function (tr) {
                            const teks = (tr.textContent + ' ' + judulGrup + ' ' + judulTopik).toLowerCase();
                            const cocok = !q || teks.includes(q);
                            tr.style.display = cocok ? '' : 'none';
                            if (cocok) {
                                hitungSub++;
                                hitungGrup++;
                                totalBarisTampil++;
                            }
                        });
                        sub.style.display = (hitungSub > 0 || !q) ? '' : 'none';
                        if (q && hitungSub > 0) sub.open = true;
                    });
                } else {
                    const rows = Array.from(panel.querySelectorAll('tr.baris-data-drill'));
                    rows.forEach(function (tr) {
                        const teksBaris = tr.textContent.toLowerCase();
                        const teks = (teksBaris + ' ' + judulGrup).toLowerCase();
                        const cocokQ = !q || teks.includes(q);
                        const cocokTk = !tingkatAktif || judulGrup.includes(tingkatAktif) || teksBaris.includes(tingkatAktif);
                        let cocokRb = true;
                        if (rombelAktif) {
                            const polaRb = new RegExp('\\b(1[0-2]|[7-9])\\s*' + rombelAktif + '\\b', 'i');
                            cocokRb = polaRb.test(teksBaris);
                        }
                        const cocok = cocokQ && cocokTk && cocokRb;
                        tr.style.display = cocok ? '' : 'none';
                        if (cocok) {
                            hitungGrup++;
                            totalBarisTampil++;
                        }
                    });
                }

                panel.style.display = hitungGrup > 0 ? '' : 'none';
                if ((q || tingkatAktif || rombelAktif) && hitungGrup > 0) {
                    panel.open = true;
                } else if (!q && !tingkatAktif && !rombelAktif) {
                    panel.open = idx === 0;
                }
            });

            if (statusChip) {
                if (q || tingkatAktif || rombelAktif) {
                    statusChip.style.display = 'inline-flex';
                    statusChip.textContent = 'Ditampilkan: ' + totalBarisTampil + ' baris';
                } else {
                    statusChip.style.display = 'none';
                }
            }
            if (pesanKosong) {
                pesanKosong.style.display = totalBarisTampil === 0 ? 'block' : 'none';
            }
        }

        input?.addEventListener('input', terapkanSaring);

        document.querySelectorAll('[data-filter-tingkat]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                tingkatAktif = btn.getAttribute('data-filter-tingkat') || '';
                document.querySelectorAll('[data-filter-tingkat]').forEach(function (b) {
                    b.classList.toggle('aktif', b === btn);
                });
                terapkanSaring();
            });
        });

        document.querySelectorAll('[data-filter-rombel]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                rombelAktif = btn.getAttribute('data-filter-rombel') || '';
                document.querySelectorAll('[data-filter-rombel]').forEach(function (b) {
                    b.classList.toggle('aktif', b === btn);
                });
                terapkanSaring();
            });
        });
    })();
</script>
@endpush
@if(request()->is('forum*'))
<style>
  .fm-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 23, 42, 0.55);
  }
  .fm-modal-backdrop.show {
    display: flex;
  }
  .fm-modal {
    width: 100%;
    max-width: 500px;
    background: #ffffff;
    color: #0f172a;
    border: 1.5px solid #0f172a;
    border-radius: 18px;
    padding: 24px 26px;
    box-shadow: 4px 6px 0 #0f172a;
  }
  .fm-modal-title {
    margin: 0 0 10px;
    font-size: 1.25rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
  }
  .fm-modal-desc {
    margin: 0 0 22px;
    font-size: 0.95rem;
    line-height: 1.55;
    color: #475569;
  }
  .fm-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }
  .fm-btn {
    padding: 9px 18px;
    border-radius: 10px;
    font-size: 0.92rem;
    font-weight: 600;
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    cursor: pointer;
  }
  .fm-btn:hover {
    background: #f8fafc;
  }
  .fm-btn-danger {
    background: #dc2626;
    color: #ffffff;
    border: 1.5px solid #0f172a;
    font-weight: 700;
  }
  .fm-btn-danger:hover {
    background: #b91c1c;
  }
</style>

<div class="fm-modal-backdrop" id="fmResourceDeleteModal" onclick="if (event.target === this) fmResourceCloseDeleteModal()">
  <div class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fmResourceDeleteTitle">
    <h3 class="fm-modal-title" id="fmResourceDeleteTitle">Hapus topik diskusi secara permanen?</h3>
    <p class="fm-modal-desc" id="fmResourceDeleteDesc">Topik diskusi beserta seluruh balasannya akan dihapus permanen dan tidak dapat dikembalikan.</p>
    <div class="fm-modal-actions">
      <button type="button" class="fm-btn" onclick="fmResourceCloseDeleteModal()">Batal</button>
      <button type="button" class="fm-btn fm-btn-danger" id="fmResourceConfirmDeleteBtn">Ya, Hapus Permanen</button>
    </div>
  </div>
</div>

<script>
  let fmPendingDeleteForm = null;

  function fmResourceOpenDeleteModal(form) {
    if (form.dataset.fmConfirmed === '1') {
      return true;
    }
    fmPendingDeleteForm = form;
    const judul = form.getAttribute('data-forum-judul') || 'topik diskusi ini';
    const desc = document.getElementById('fmResourceDeleteDesc');
    if (desc) {
      desc.textContent = 'Topik "' + judul + '" beserta seluruh balasannya akan dihapus permanen dan tidak dapat dikembalikan.';
    }
    const modal = document.getElementById('fmResourceDeleteModal');
    if (modal) modal.classList.add('show');
    return false;
  }

  function fmResourceCloseDeleteModal() {
    const modal = document.getElementById('fmResourceDeleteModal');
    if (modal) modal.classList.remove('show');
    fmPendingDeleteForm = null;
  }

  document.getElementById('fmResourceConfirmDeleteBtn')?.addEventListener('click', function () {
    if (!fmPendingDeleteForm) return;
    fmPendingDeleteForm.dataset.fmConfirmed = '1';
    fmPendingDeleteForm.submit();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') fmResourceCloseDeleteModal();
  });
</script>
@endif

@if(request()->is('forum*'))
<style>
    .fm-chevron-btn { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1.5px solid #18181b; border-radius: 8px; background: #fff; color: #18181b; transition: transform 0.18s ease, background 0.15s ease; }
    .fm-chevron-btn:hover { background: #f4f4f5; }
    .drill-grup.terlipat .fm-chevron-btn svg,
    .terlipat .fm-chevron-btn svg { transform: rotate(-90deg); }
    main table { table-layout: fixed !important; width: 100% !important; }
    main table th:nth-child(1), main table td:nth-child(1) { width: 39%; white-space: normal; overflow-wrap: break-word; }
    main table th:nth-child(2), main table td:nth-child(2) { width: 18%; }
    main table th:nth-child(3), main table td:nth-child(3) { width: 10%; }
    main table th:nth-child(4), main table td:nth-child(4) { width: 17%; white-space: nowrap; }
    main table th:nth-child(5), main table td:nth-child(5) { width: 16%; white-space: nowrap; }
</style>
@endif
@endsection