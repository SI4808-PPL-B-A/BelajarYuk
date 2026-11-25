@php
    $nama = $f['name'];
    // Kolom identitas peran diambil dari akun yang sedang bertugas, jadi siswa tidak
    // perlu mengenali NIS-nya sendiri dan pengajar tidak perlu memilih NIDN-nya.
    // Admin tetap melihat dropdown karena akun admin tidak punya profil siswa/pengajar.
    $autoNilai = App\Support\Tampilan::profilOtomatis($f['auto'] ?? null);
    $penulis = in_array($nama, ['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'], true);
    $auto = $penulis || $autoNilai !== null;
    $nilaiLama = old($nama, $row?->{$nama} ?? request($nama));
    if ($penulis && $nilaiLama === null) {
        $nilaiLama = auth()->id();
    }
    if ($autoNilai !== null) {
        $nilaiLama = $autoNilai;
    }

    // Panjang isian dibaca dari aturan validasi supaya batas minimum/maksimum
    // yang diperingatkan browser sama dengan yang diperiksa server.
    $aturan = $f['rules'] ?? '';
    $digit = preg_match('/\bdigits:(\d+)\b/', $aturan, $m) ? (int) $m[1] : null;
    $min = $digit ?? (preg_match('/\bmin:(\d+)\b/', $aturan, $m) ? (int) $m[1] : null);
    $maks = $digit ?? (preg_match('/\bmax:(\d+)\b/', $aturan, $m) ? (int) $m[1] : null);
    $hitung = in_array($f['type'], ['text', 'textarea'], true) && ($min || $maks);
    $untukMetode = $f['untuk_metode'] ?? null;
    // Panggil dengan $hanya untuk merender sebagian kolom saja (misalnya formulir PATCH).
@endphp

@if($auto)
    <input type="hidden" name="{{ $nama }}" value="{{ $nilaiLama }}">
@elseif(! isset($hanya) || in_array($nama, $hanya, true))
    <div class="medan medan-{{ $f['type'] }}"
         @if($untukMetode) data-untuk="{{ implode(' ', $untukMetode) }}" @endif>
        <label for="{{ $nama }}">{{ $f['label'] }}
            @if(str_contains($f['rules'] ?? '', 'required'))<b class="wajib">*</b>@endif
        </label>

        @switch($f['type'])
            @case('textarea')
                <textarea id="{{ $nama }}" name="{{ $nama }}" rows="4"
                          @if($maks) maxlength="{{ $maks }}" @endif
                          @if($hitung) data-min="{{ $min }}" data-maks="{{ $maks }}" data-label="{{ $f['label'] }}" @endif
                          placeholder="{{ $f['hint'] ?? '' }}">{{ $nilaiLama }}</textarea>
                @break

            @case('number')
                <input type="number" id="{{ $nama }}" name="{{ $nama }}" step="{{ $f['step'] ?? '1' }}"
                       min="{{ $f['min'] ?? '' }}" max="{{ $f['max'] ?? '' }}" value="{{ $nilaiLama }}">
                @break

            @case('date')
                <input type="date" id="{{ $nama }}" name="{{ $nama }}" lang="id"
                       value="{{ $nilaiLama ? date('Y-m-d', strtotime($nilaiLama)) : '' }}">
                <small class="pesan-isian" data-tanggal="{{ $nama }}"></small>
                @break

            @case('datetime')
                <input type="datetime-local" id="{{ $nama }}" name="{{ $nama }}" lang="id" step="60"
                       value="{{ $nilaiLama ? date('Y-m-d\TH:i', strtotime($nilaiLama)) : '' }}">
                <small class="pesan-isian" data-tanggal="{{ $nama }}"></small>
                @break

            @case('file')
                @if($row?->{$nama})
                    <p class="berkas-ada">Berkas tersimpan:
                        <a href="{{ asset($row->{$nama}) }}" target="_blank" rel="noopener">{{ basename($row->{$nama}) }}</a>
                    </p>
                @endif
                <input type="file" id="{{ $nama }}" name="{{ $nama }}"
                       accept=".{{ implode(',.', explode(',', $f['mimes'] ?? 'pdf')) }}">
                @break

            @case('checkbox')
                <div class="kotak-check">
                    <input type="hidden" name="{{ $nama }}" value="0">
                    <label>
                        <input type="checkbox" id="{{ $nama }}" name="{{ $nama }}" value="1"
                               {{ $nilaiLama ? 'checked' : '' }}>
                        <span>{{ $f['label'] }}</span>
                    </label>
                </div>
                @break

            @case('choice')
                <select id="{{ $nama }}" name="{{ $nama }}">
                    @if(! str_contains($f['rules'] ?? '', 'required'))
                        <option value="">— tidak ada —</option>
                    @endif
                    @foreach($f['options'] as $k => $v)
                        <option value="{{ $k }}" @selected((string) $nilaiLama === (string) $k)>{{ $v }}</option>
                    @endforeach
                </select>
                @break

            @case('source')
                <select id="{{ $nama }}" name="{{ $nama }}"
                        @if(($f['penyaring'] ?? null) === 'tugas_saya') data-tugas-pilih="1" @endif>
                    @if(! str_contains($f['rules'] ?? '', 'required'))
                        <option value="">— tidak ada —</option>
                    @endif
                    @foreach($opsi[$nama] ?? [] as $k => $v)
                        <option value="{{ $k }}" @selected((string) $nilaiLama === (string) $k)>{{ $v }}</option>
                    @endforeach
                </select>
                @break

            @default
                <input type="text" id="{{ $nama }}" name="{{ $nama }}"
                       value="{{ $nilaiLama }}" placeholder="{{ $f['hint'] ?? '' }}"
                       @if($maks) maxlength="{{ $maks }}" @endif
                       @if($digit) inputmode="numeric" pattern="[0-9]{{ '{'.$digit.'}' }}" title="{{ $f['hint'] ?? '' }}" @endif
                       @if($hitung) data-min="{{ $min }}" data-maks="{{ $maks }}" data-digit="{{ $digit }}" data-label="{{ $f['label'] }}" @endif>
        @endswitch

        @if($hitung)
            <small class="pesan-isian" data-hitung="{{ $nama }}"></small>
        @elseif($f['type'] === 'file' && $nilaiLama)
            <small class="pesan-isian">Biarkan kosong bila berkas yang sekarang sudah benar.</small>
        @elseif(! $hitung && ($f['hint'] ?? null))
            <small class="pesan-isian">{{ $f['hint'] }}</small>
        @endif

        @error($nama)<em class="salah">{{ $message }}</em>@enderror
    </div>
@endif
