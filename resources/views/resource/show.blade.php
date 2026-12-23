
@extends('layouts.app')

@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $pk = $row->getKeyName();
    $id = $row->{$pk};
    $kolom = App\Support\Tampilan::kolomDaftar($res);
@endphp

@section('judul', $res['satu'].' · '.\Illuminate\Support\Str::limit(App\Support\Tampilan::nilai($row, $kolom[0] ?? $pk), 60))
@section('sub', $res['kelompok'])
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
@if(request()->is('forum/*'))
@php
    $daftarBalasan = $anak ?? collect();
    $forumUserIds = collect([$row->id_pembuat ?? null])
        ->merge($daftarBalasan->pluck('id_penulis'))
        ->filter()
        ->unique()
        ->values();
    $forumUsers = \Illuminate\Support\Facades\DB::table('pengguna')
        ->whereIn('id_pengguna', $forumUserIds)
        ->get()
        ->keyBy('id_pengguna');

    $pembuat = $forumUsers->get($row->id_pembuat ?? null);
    $namaPembuat = $pembuat->nama ?? ('Pengguna #'.($row->id_pembuat ?? '-'));
    $peranPembuat = strtolower((string) ($pembuat->peran ?? 'siswa'));
    $inisialPembuat = strtoupper(mb_substr(trim($namaPembuat), 0, 1) ?: 'S');

    $forumKelasNama = null;
    if (! empty($row->id_kelas)) {
        foreach (['kelas_pembelajaran', 'kelas'] as $tblKelas) {
            if (\Illuminate\Support\Facades\Schema::hasTable($tblKelas)) {
                $pkKelas = \Illuminate\Support\Facades\Schema::hasColumn($tblKelas, 'id_kelas') ? 'id_kelas' : 'id';
                $kRow = \Illuminate\Support\Facades\DB::table($tblKelas)->where($pkKelas, $row->id_kelas)->first();
                if ($kRow) {
                    $forumKelasNama = $kRow->nama_kelas ?? $kRow->nama ?? $kRow->kode_kelas ?? null;
                    break;
                }
            }
        }
    }
    $forumKelasLabel = $forumKelasNama ?: (! empty($row->id_kelas) ? 'Kelas #'.$row->id_kelas : null);

    $isiTopik = $row->isi ?? $row->isi_pertanyaan ?? $row->konten ?? '';
    $statusRaw = strtolower((string) ($row->status ?? 'buka'));
    $isTerbuka = in_array($statusRaw, ['buka', 'terbuka'], true);
    $statusLabel = ucfirst((string) App\Support\Tampilan::nilai($row, 'status'));
    $waktuTopik = App\Support\Tampilan::nilai($row, 'dibuat_pada');

    $peranAktif = strtolower((string) (auth()->user()->peran ?? auth()->user()->role ?? ''));
    $isStaff = auth()->user()->isAdmin() || $peranAktif === 'pengajar';
    $bolehAturUtama = $isStaff || (int) ($row->id_pembuat ?? 0) === (int) auth()->id();

    $c = $res['child'] ?? null;
    $bisaAnak = $c && $canManage && ! ($c['readonly'] ?? false);
    $jumlahJawabanUtama = $daftarBalasan->where('diterima_sebagai_jawaban_utama', true)->count();
@endphp

<style>
    .fm-wrap { max-width: 900px; display: flex; flex-direction: column; gap: 20px; }
    .fm-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 24px; }
    .fm-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 16px; }
    .fm-author { display: flex; align-items: center; gap: 12px; }
    .fm-avatar { width: 40px; height: 40px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px; flex-shrink: 0; }
    .fm-avatar-siswa { background: #f3f4f6; color: #1f2937; border: 1px solid #e5e7eb; }
    .fm-avatar-pengajar { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }
    .fm-avatar-admin { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .fm-author-meta { display: flex; flex-direction: column; gap: 3px; }
    .fm-author-name { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-weight: 600; color: #111827; font-size: 14.5px; }
    .fm-submeta { font-size: 12.5px; color: #6b7280; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .fm-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600; line-height: 1.4; }
    .fm-badge-pengajar { background: #dbeafe; color: #1d4ed8; }
    .fm-badge-siswa { background: #f3f4f6; color: #374151; }
    .fm-badge-admin { background: #fef3c7; color: #92400e; }
    .fm-badge-buka { background: #dcfce7; color: #166534; }
    .fm-badge-tutup { background: #f3f4f6; color: #4b5563; }
    .fm-badge-kelas { background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; }
    .fm-badge-utama { background: #16a34a; color: #fff; }
    .fm-topic-title { margin: 0 0 12px; font-size: 20px; font-weight: 700; color: #111827; line-height: 1.35; }
    .fm-body { margin: 0; font-size: 15px; line-height: 1.7; color: #1f2937; white-space: pre-wrap; overflow-wrap: anywhere; }
    .fm-topic-footer { margin-top: 20px; padding-top: 16px; border-top: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .fm-replies-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
    .fm-replies-head h3 { margin: 0; display: flex; align-items: center; gap: 8px; font-size: 16px; color: #111827; }
    .fm-reply-list { display: flex; flex-direction: column; gap: 14px; }
    .fm-reply { border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; background: #fff; }
    .fm-reply-utama { border-color: #86efac; background: #f0fdf4; }
    .fm-reply-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
    .fm-reply-body { margin: 0; font-size: 14.5px; line-height: 1.65; color: #1f2937; white-space: pre-wrap; overflow-wrap: anywhere; }
    .fm-reply-actions { margin-top: 14px; padding-top: 12px; border-top: 1px solid rgba(0, 0, 0, 0.06); display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .fm-reply-form { margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb; }
    .fm-reply-form h4 { margin: 0 0 10px; font-size: 15px; color: #111827; }
    .fm-textarea { width: 100%; box-sizing: border-box; padding: 12px 14px; border: 1px solid #d1d5db; border-radius: 10px; font: inherit; font-size: 14px; line-height: 1.5; resize: vertical; margin-bottom: 12px; }
    .fm-textarea:focus { outline: none; border-color: #18181b; }
    .fm-closed-note { margin-top: 18px; padding: 12px 16px; border-radius: 10px; background: #f9fafb; border: 1px solid #e5e7eb; color: #4b5563; font-size: 13.5px; }
    .fm-modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px; }
    .fm-modal-backdrop.is-open { display: flex; }
    .fm-modal-box { background: #fff; border: 2px solid #18181b; border-radius: 14px; max-width: 440px; width: 100%; padding: 24px; box-shadow: 0 20px 45px rgba(0, 0, 0, 0.22); }
    .fm-modal-box h4 { margin: 0 0 10px; font-size: 18px; font-weight: 700; color: #111827; }
    .fm-modal-box p { margin: 0 0 22px; font-size: 14px; line-height: 1.55; color: #4b5563; }
    .fm-modal-actions { display: flex; justify-content: flex-end; gap: 10px; }
    .fm-modal-batal { background: #fff; color: #111827; border: 1px solid #d1d5db; border-radius: 8px; padding: 9px 16px; font-weight: 600; font-size: 13.5px; cursor: pointer; }
    .fm-modal-batal:hover { background: #f9fafb; }
    .fm-modal-hapus { background: #dc2626; color: #fff; border: 1px solid #dc2626; border-radius: 8px; padding: 9px 16px; font-weight: 600; font-size: 13.5px; cursor: pointer; }
    .fm-modal-hapus:hover { background: #b91c1c; }
</style>

<div class="fm-wrap">
    <article class="fm-card">
        <div class="fm-head">
            <div class="fm-author">
                <div class="fm-avatar fm-avatar-{{ in_array($peranPembuat, ['pengajar', 'admin'], true) ? $peranPembuat : 'siswa' }}">
                    {{ $inisialPembuat }}
                </div>
                <div class="fm-author-meta">
                    <div class="fm-author-name">
                        <span>{{ $namaPembuat }}</span>
                        <span class="fm-badge fm-badge-{{ in_array($peranPembuat, ['pengajar', 'admin'], true) ? $peranPembuat : 'siswa' }}">
                            {{ ucfirst($peranPembuat) }}
                        </span>
                    </div>
                    <div class="fm-submeta">
                        <span>{{ $waktuTopik }}</span>
                        @if($forumKelasLabel)
                            <span>&middot;</span>
                            <span class="fm-badge fm-badge-kelas">{{ $forumKelasLabel }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <span class="fm-badge {{ $isTerbuka ? 'fm-badge-buka' : 'fm-badge-tutup' }}">
                {{ $statusLabel }}
            </span>
        </div>

        <h2 class="fm-topic-title">{{ $row->judul }}</h2>
        <div class="fm-body">{{ $isiTopik }}</div>

        @if(($canModerateRow ?? $canModerate ?? $canManage) || ($isStaff && $statusMedan))
            <div class="fm-topic-footer">
                <div class="baris-tombol" style="margin: 0;">
                    @if($isStaff && $statusMedan)
                        @foreach($statusMedan['options'] as $k => $v)
                            <form method="post" action="{{ route($s.'.partial', $id) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="{{ $statusMedan['name'] }}" value="{{ $k }}">
                                <button class="tombol tombol-kecil {{ (string) $row->{$statusMedan['name']} === (string) $k ? 'tombol-aktif' : '' }}"
                                        type="submit">{{ $v }}</button>
                            </form>
                        @endforeach
                    @endif
                </div>

                @if($canModerateRow ?? $canModerate ?? $canManage)
                    <form method="post" action="{{ route('forum.destroy', $id) }}"><input type="hidden" name="_asal" value="resource">
                        @csrf @method('DELETE')
                        <button type="button"
                                class="tombol tombol-bahaya tombol-kecil fm-btn-hapus-modal"
                                data-del-title="Hapus topik diskusi secara permanen?"
                                data-del-desc="Topik &quot;{{ e($row->judul) }}&quot; beserta seluruh balasannya akan dihapus permanen dan tidak dapat dikembalikan.">
                            Hapus Topik
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </article>

    @if($c)
        <section class="fm-card">
            <div class="fm-replies-head">
                <h3>
                    Balasan
                    <span class="hitung">{{ $daftarBalasan->count() }}</span>
                </h3>
                @if($jumlahJawabanUtama > 0)
                    <span class="fm-badge fm-badge-utama">&#10003; {{ $jumlahJawabanUtama }} Jawaban Utama</span>
                @endif
            </div>

            @if($daftarBalasan->isEmpty())
                <p class="kosong">{{ $isTerbuka ? 'Belum ada balasan. Jadilah yang pertama menjawab pertanyaan ini.' : 'Belum ada balasan pada topik ini.' }}</p>
            @else
                <div class="fm-reply-list">
                    @foreach($daftarBalasan as $a)
                        @php
                            $aid = $a->{$a->getKeyName()};
                            $penulis = $forumUsers->get($a->id_penulis ?? null);
                            $namaPenulis = $penulis->nama ?? ('Pengguna #'.($a->id_penulis ?? '-'));
                            $peranPenulis = strtolower((string) ($penulis->peran ?? 'siswa'));
                            $inisialPenulis = strtoupper(mb_substr(trim($namaPenulis), 0, 1) ?: 'S');
                            $isUtama = (bool) ($a->diterima_sebagai_jawaban_utama ?? false);
                            $waktuBalasan = App\Support\Tampilan::nilai($a, 'dibuat_pada');
                            $bolehHapus = $bisaAnak && ($isStaff || (int) ($a->id_penulis ?? 0) === (int) auth()->id());
                        @endphp

                        <div class="fm-reply {{ $isUtama ? 'fm-reply-utama' : '' }}">
                            <div class="fm-reply-head">
                                <div class="fm-author">
                                    <div class="fm-avatar fm-avatar-{{ in_array($peranPenulis, ['pengajar', 'admin'], true) ? $peranPenulis : 'siswa' }}">
                                        {{ $inisialPenulis }}
                                    </div>
                                    <div class="fm-author-meta">
                                        <div class="fm-author-name">
                                            <span>{{ $namaPenulis }}</span>
                                            <span class="fm-badge fm-badge-{{ in_array($peranPenulis, ['pengajar', 'admin'], true) ? $peranPenulis : 'siswa' }}">
                                                {{ ucfirst($peranPenulis) }}
                                            </span>
                                            @if($isUtama)
                                                <span class="fm-badge fm-badge-utama">&#10003; Jawaban Utama</span>
                                            @endif
                                        </div>
                                        <div class="fm-submeta">{{ $waktuBalasan }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="fm-reply-body">{{ $a->isi }}</div>

                            @if($bolehAturUtama || $bolehHapus)
                                <div class="fm-reply-actions">
                                    @if($bolehAturUtama)
                                        <form method="post" action="{{ route('forum.balasan.jawaban-utama', ['idTopik' => $id, 'idBalasan' => $aid]) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="_asal" value="resource">
                                            <input type="hidden" name="diterima_sebagai_jawaban_utama" value="{{ $isUtama ? '0' : '1' }}">
                                            <button class="tombol tombol-kecil {{ $isUtama ? 'tombol-aktif' : '' }}" type="submit">
                                                {{ $isUtama ? 'Batalkan jawaban utama' : 'Tetapkan jawaban utama' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($bolehHapus)
                                        <form method="post" action="{{ route('forum.balasan.destroy', ['idTopik' => $id, 'idBalasan' => $aid]) }}">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="_asal" value="resource">
                                            <button type="button"
                                                    class="tautan-aksi tautan-bahaya fm-btn-hapus-modal"
                                                    data-del-title="Hapus balasan ini?"
                                                    data-del-desc="Balasan yang sudah dihapus tidak dapat dikembalikan.">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if($bisaAnak && $isTerbuka)
                <form class="fm-reply-form" method="post" action="{{ route('forum.balasan.store', ['idTopik' => $id]) }}">
                    @csrf
                    <input type="hidden" name="_asal" value="resource">
                    <h4>Tulis Balasan</h4>
                    <textarea name="isi" rows="3" class="fm-textarea" required placeholder="Tulis balasan atau penjelasan di sini...">{{ old('isi') }}</textarea>
                    @error('isi')
                        <p style="color: #dc2626; margin: 0 0 10px; font-size: 13px;">{{ $message }}</p>
                    @enderror
                    <button class="tombol tombol-utama" type="submit">Kirim Balasan</button>
                </form>
            @elseif(! $isTerbuka)
                <div class="fm-closed-note">
                    Topik diskusi ini sudah ditutup dan tidak menerima balasan baru.
                </div>
            @endif
        </section>
    @endif
</div>

<div id="fmShowDeleteModal" class="fm-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="fmShowDeleteTitle">
    <div class="fm-modal-box">
        <h4 id="fmShowDeleteTitle">Hapus data secara permanen?</h4>
        <p id="fmShowDeleteDesc">Tindakan ini tidak dapat dibatalkan.</p>
        <div class="fm-modal-actions">
            <button type="button" id="fmShowDeleteCancel" class="fm-modal-batal">Batal</button>
            <button type="button" id="fmShowDeleteConfirm" class="fm-modal-hapus">Ya, Hapus Permanen</button>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('fmShowDeleteModal');
    const titleEl = document.getElementById('fmShowDeleteTitle');
    const descEl = document.getElementById('fmShowDeleteDesc');
    const cancelBtn = document.getElementById('fmShowDeleteCancel');
    const confirmBtn = document.getElementById('fmShowDeleteConfirm');
    let activeForm = null;

    function closeModal() {
        modal.classList.remove('is-open');
        activeForm = null;
    }

    document.querySelectorAll('.fm-btn-hapus-modal').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            activeForm = btn.closest('form');
            titleEl.textContent = btn.getAttribute('data-del-title') || 'Hapus data secara permanen?';
            descEl.textContent = btn.getAttribute('data-del-desc') || 'Tindakan ini tidak dapat dibatalkan.';
            modal.classList.add('is-open');
        });
    });

    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });
    confirmBtn.addEventListener('click', function () {
        if (activeForm) activeForm.submit();
    });
})();
</script>
@else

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
@endif
@endsection
