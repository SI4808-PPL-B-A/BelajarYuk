@php
    $petaIkon = [
        'siswa' => 'users',
        'pengajar' => 'graduation-cap',
        'jenjang' => 'layers',
        'mapel' => 'book-marked',
        'kelas' => 'school',
        'materi' => 'book-open',
        'bab' => 'folder',
        'topik' => 'file-text',
        'tugas' => 'clipboard-list',
        'pengumpulan' => 'upload-cloud',
        'kuis' => 'file-check-2',
        'absensi' => 'calendar-check',
        'forum' => 'messages-square',
        'pbi_forum' => 'messages-square',
        'percakapan' => 'mail',
        'bimbingan' => 'calendar-clock',
        'pengumuman' => 'megaphone',
        'audit' => 'shield-check',
    ];
@endphp
<div class="kartu-grid">
    @foreach($kartu as $k)
        @php
            $seg = explode('.', (string) ($k['rute'] ?? ''))[0];
            $ikon = $petaIkon[$seg] ?? 'bar-chart-3';
        @endphp
        <a class="kartu" href="{{ route($k['rute']) }}">
            <div class="kartu-kepala">
                <span class="kartu-label">{{ $k['label'] }}</span>
                <span class="kartu-ikon" aria-hidden="true">
                    <i data-lucide="{{ $ikon }}"></i>
                </span>
            </div>
            <div class="kartu-bawah">
                <span class="kartu-nilai">{{ $k['nilai'] }}</span>
                @if(!empty($k['satu']))
                    <span class="kartu-pil">{{ $k['satu'] }}</span>
                @endif
            </div>
        </a>
    @endforeach
</div>
