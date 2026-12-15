@php
    [$teks, $kelas] = [
        'dilaporkan' => ['Dilaporkan', 'warn'],
        'diproses' => ['Dalam Proses', 'warn'],
        'selesai' => ['Selesai', 'ok2'],
        'ditolak' => ['Ditolak', 'bad'],
    ][$status ?? 'dilaporkan'] ?? [$status, ''];
@endphp
<span class="badge {{ $kelas }}">{{ $teks }}</span>
