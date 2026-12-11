
@extends('layouts.app')

@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $pk = $row->getKeyName();
    $id = $row->{$pk};
    $kolom = App\Support\Tampilan::kolomDaftar($res);
@endphp

@section('judul', (!empty($res['pbi']) ? $res['pbi'].' · ' : '').$res['satu'].' · '.\Illuminate\Support\Str::limit(App\Support\Tampilan::nilai($row, $kolom[0] ?? $pk), 60))
@section('sub', $res['kelompok'].(!empty($res['cakupan_modul']) ? ' ('.$res['cakupan_modul'].')' : '').(!empty($res['pic']) ? ' · Penanggung Jawab: '.$res['pic'].' (Sprint 1)' : ''))
@section('kelas-body', 'hal-detail')

@section('navigasi')
    @if(in_array($res['slug'] ?? '', ['bab', 'topik', 'materi'], true))
        <a class="kembali" href="{{ route('materi.index') }}">← Kembali ke Alur Bab ➔ Topik ➔ Materi Belajar</a>
    @else
        <a class="kembali" href="{{ route($s.'.index') }}">← Kembali ke daftar {{ strtolower($res['label']) }}</a>
    @endif
@endsection

@section('aksi')
    @if($canModerateRow ?? $canModerate ?? $canManage)
        @if(($res['slug'] ?? '') === 'bab')
            <a class="tombol tombol-utama" href="{{ route('topik.create', ['id_bab' => $id]) }}">+ Lanjut: Tambah Topik di Bab Ini</a>
        @elseif(($res['slug'] ?? '') === 'topik')
            <a class="tombol tombol-utama" href="{{ route('materi.create', ['id_topik' => $id]) }}">+ Lanjut: Tambah Materi di Topik Ini</a>
        @endif
        <a class="tombol" href="{{ route($s.'.edit', $id) }}">Ubah data</a>
    @endif
@endsection

@section('isi')
<div class="detail-kemasan">
    <div class="kolom-utama">

        <div class="panel">
            <h3>Rincian data</h3>

            <dl class="definisi">
                @if(($res['slug'] ?? '') === 'pengajar')

                    <dt>Nama lengkap</dt>
                    <dd>{{ $row->pengguna?->nama ?? '-' }}</dd>

                    @if(auth()->user()->isAdmin())
                        <dt>Email</dt>
                        <dd>{{ $row->pengguna?->email ?? '-' }}</dd>
                    @endif

                    @if(in_array(auth()->user()->peran, ['admin', 'pengajar'], true))
                        <dt>NIDN</dt>
                        <dd>{{ $row->nidn ?? '-' }}</dd>
                    @endif

                    <dt>Pendidikan terakhir</dt>
                    <dd>{{ $row->pendidikan_terakhir ?? '-' }}</dd>

                    <dt>Biografi</dt>
                    <dd style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $row->biografi ?: 'Belum ada biografi.' }}</dd>

                @else

                    @foreach(App\Support\Tampilan::kolomDetail($res, $row) as $d)
                        <dt>{{ $d['label'] }}</dt>
                        <dd>
                            {{ is_array($d['nilai']) ? implode(', ', $d['nilai']) : $d['nilai'] }}
                            @if(! empty($d['tautan']))
                                <a class="berkas-tautan" href="{{ $d['tautan'] }}" target="_blank" rel="noopener">Unduh berkas</a>
                            @endif
                        </dd>
                    @endforeach

                @endif
            </dl>
        </div>

        {{-- PATCH: Ubah biografi khusus PBI-02 --}}
        @if(($res['slug'] ?? '') === 'pengajar' && $canManage && auth()->user()->isAdmin())
            <div class="panel">
                <h3>Ubah Biografi</h3>

                <p class="lesak">
                    Perbarui biografi pengajar tanpa mengubah nama,
                    email, NIDN, atau pendidikan terakhir.
                </p>

                <form method="post" action="{{ route($s.'.partial', $id) }}">
                    @csrf
                    @method('PATCH')

                    <div style="margin-bottom: 16px;">
                        <label for="biografi-patch">
                            <strong>Biografi</strong>
                        </label>

                        <textarea
                            id="biografi-patch"
                            name="biografi"
                            rows="5"
                            style="width: 100%; box-sizing: border-box; margin-top: 8px; padding: 12px; border: 1.5px solid #222; border-radius: 8px; font: inherit; resize: vertical;"
                        >{{ old('biografi', $row->biografi) }}</textarea>

                        @error('biografi')
                            <p style="color: #dc2626;">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <button class="tombol tombol-utama" type="submit">
                        Simpan Biografi
                    </button>
                </form>
            </div>
        @endif

        @if(($canModerate ?? $canManage) && $statusMedan)
            @php $status = $statusMedan; @endphp
            <div class="panel">
                <h3>{{ $status['label'] }}</h3>
                <p class="lesak">Pilih salah satu untuk memperbarui tanpa menyentuh kolom lain.</p>
                <div class="baris-tombol">
                    @foreach($status['options'] as $k => $v)
                        <form method="post" action="{{ route($s.'.partial', $id) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="{{ $status['name'] }}" value="{{ $k }}">
                            <button class="tombol tombol-kecil {{ (string) $row->{$status['name']} === (string) $k ? 'tombol-aktif' : '' }}"
                                    type="submit">{{ $v }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        @if($res['pivot'] ?? null)
            @php $p = $res['pivot']; @endphp
            <div class="panel">
                <h3>{{ $p['other_label'] }}</h3>
                <p class="lesak">Daftar {{ strtolower($p['other_label']) }} yang terhubung pada data ini.</p>

                @if($tautan->isEmpty())
                    <p class="kosong">Belum ada tautan.</p>
                @else
                    <ul class="daftar-tautan">
                        @foreach($tautan as $t)
                            <li>
                                <span>{{ $t['label'] }}</span>
                                @if($canManage)
                                    <form method="post" action="{{ route($s.'.detach', $id) }}"
                                          data-konfirmasi="Lepas tautan ini?">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="target" value="{{ $t['id'] }}">
                                        <button class="tautan-aksi tautan-bahaya" type="submit">Lepas</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if($canManage)
                    <form class="form-sebaris" method="post" action="{{ route($s.'.attach', $id) }}">
                        @csrf
                        <select name="target" required>
                            <option value="">— pilih {{ strtolower($p['other_label']) }} —</option>
                            @foreach($tautanOpsi as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                        <button class="tombol tombol-utama" type="submit">Tautkan</button>
                    </form>
                @endif
            </div>
        @endif

        @if($res['child'] ?? null)
            @php
                $c = $res['child'];
                $modelAnak = $c['model'];
                $tabelAnak = (new $modelAnak)->getTable();
                $kolomAnak = collect(Illuminate\Support\Facades\Schema::getColumnListing($tabelAnak))
                    ->reject(fn ($k) => in_array($k, [$c['fk'], (new $modelAnak)->getKeyName()], true))
                    ->take(6)->all();
                $bisaAnak = $canManage && ! ($c['readonly'] ?? false);
                $kandidatPemilik = collect(['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'])
                    ->first(fn ($k) => in_array($k, $kolomAnak, true));
            @endphp

            <div class="panel">
                <h3>{{ $c['label'] }} <span class="hitung">{{ $anak->count() }}</span></h3>
                <p class="lesak">
                    @if($c['readonly'] ?? false)
                        Entri dinilai melalui modul terkait, bukan dari halaman ini.
                    @else
                        Entri dapat ditambahkan, diperbarui, dan dihapus langsung dari halaman ini.
                    @endif
                </p>

                @if($anak->isEmpty())
                    <p class="kosong">Belum ada {{ strtolower($c['label']) }}.</p>
                @else
                    <div class="anak-daftar">
                    @foreach($anak as $a)
                        @php
                            $aid = $a->{$a->getKeyName()};
                            $bolehHapus = $bisaAnak && (! $kandidatPemilik || auth()->user()->isAdmin()
                                || (int) ($kandidatPemilik ? $a->{$kandidatPemilik} : 0) === (int) auth()->id());
                        @endphp

                        <div class="anak-baris">
                            <div class="anak-isi">
                                @foreach($kolomAnak as $k)
                                    <span class="anak-kolom">
                                        <b>{{ App\Support\Tampilan::label($k) }}:</b>
                                        {{ App\Support\Tampilan::nilai($a, $k) }}
                                    </span>
                                @endforeach
                            </div>

                            <div class="anak-aksi">
                                @if($bisaAnak && in_array('diterima_sebagai_jawaban_utama', $kolomAnak, true))
                                    <form method="post" action="{{ route($s.'.anak.ubah', ['id' => $id, 'anak' => $aid]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="diterima_sebagai_jawaban_utama"
                                               value="{{ $a->diterima_sebagai_jawaban_utama ? '0' : '1' }}">
                                        <button class="tombol tombol-kecil {{ $a->diterima_sebagai_jawaban_utama ? 'tombol-aktif' : '' }}"
                                                type="submit">{{ $a->diterima_sebagai_jawaban_utama ? 'Batalkan jawaban utama' : 'Tetapkan jawaban utama' }}</button>
                                    </form>
                                @endif

                                @if($bisaAnak && in_array('dibaca_pada', $kolomAnak, true) && ! $a->dibaca_pada)
                                    <form method="post" action="{{ route($s.'.anak.ubah', ['id' => $id, 'anak' => $aid]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="dibaca_pada" value="">
                                        <button class="tombol tombol-kecil" type="submit">Tandai dibaca</button>
                                    </form>
                                @endif

                                @if($bolehHapus)
                                    <form method="post" action="{{ route($s.'.anak.hapus', ['id' => $id, 'anak' => $aid]) }}"
                                          data-konfirmasi="Hapus entri ini?">
                                        @csrf @method('DELETE')
                                        <button class="tautan-aksi tautan-bahaya" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    </div>
                @endif

                @if($bisaAnak && $anakFields)
                    <form class="panel-form-kecil" method="post" action="{{ route($s.'.anak.store', $id) }}">
                        @csrf
                        <h4>Tambah {{ strtolower($c['label']) }}</h4>
                        <div class="form-grid">
                            @foreach($anakFields as $f)
                                @include('resource._medan', ['f' => $f, 'opsi' => $opsiAnak ?? [], 'row' => null])
                            @endforeach
                        </div>
                        <button class="tombol tombol-utama" type="submit">Kirim</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <aside class="kolom-samping">
        @if($canModerateRow ?? $canModerate ?? $canManage)
            <div class="panel panel-bahaya">
                <h3>Hapus data</h3>
                <p class="lesak">Data yang masih dipakai entri lain tidak dapat dihapus.</p>
                <form method="post" action="{{ route($s.'.destroy', $id) }}"
                      data-konfirmasi="Hapus {{ $res['satu'] }} ini secara permanen?">
                    @csrf @method('DELETE')
                    <button class="tombol tombol-bahaya" type="submit">Hapus permanen</button>
                </form>
            </div>
        @endif
    </aside>
</div>
@endsection
