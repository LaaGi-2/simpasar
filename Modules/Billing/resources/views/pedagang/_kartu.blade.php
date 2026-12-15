{{-- Kartu satu tagihan. $s = SkrdDocument --}}
@php
    [$teksStatus, $kelasStatus] = match ($s->status) {
        'dibayar' => ['Lunas', 'ok2'],
        'belum_dibayar' => ['Belum Bayar', 'bad'],
        'kedaluwarsa' => ['Kedaluwarsa', ''],
        default => ['Dibatalkan', ''],
    };
@endphp
<article class="pd-item" data-item>
    <div class="pd-item__top">
        <h3>Retribusi Bulanan<br>{{ $s->awal_periode->locale('id')->translatedFormat('F Y') }}</h3>
        <span class="badge {{ $kelasStatus }}">{{ $teksStatus }}</span>
    </div>
    <span class="sr-only">{{ $s->nomor_dokumen }}</span>
    <div class="pd-item__bottom">
        <strong>Rp. {{ number_format($s->jumlah_total, 0, ',', '.') }}</strong>
        <a class="btn" href="{{ route('skrd.show', $s) }}">
            {{ match ($s->status) { 'belum_dibayar' => 'Bayar Sekarang', 'dibayar' => 'Cek Invoice', default => 'Lihat Detail' } }}
        </a>
    </div>
</article>
