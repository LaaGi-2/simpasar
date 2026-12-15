@extends('layouts.pedagang')
@section('judul', 'Pengajuan')
@section('judul-halaman', 'Pengajuan Saya')
@section('isi')
    <section class="pd-panel">
        <a class="btn block" href="{{ route('pedagang.lapak') }}"><x-icon name="plus" /> Cari &amp; Pilih Lapak</a>
    </section>

    @forelse ($reqs as $r)
        <article class="pd-item">
            <div class="pd-item__top">
                <h3>{{ ucfirst($r->jenis_pengajuan) }} · Lapak {{ $r->slot->kode_slot }}</h3>
                @if ($r->skrd && $r->skrd->status === 'dibayar')
                    <span class="badge ok2">Lunas</span>
                @elseif ($r->skrd && $r->skrd->status === 'belum_dibayar')
                    <span class="badge warn">Menunggu Pembayaran</span>
                @elseif ($r->status === 'disetujui')
                    <span class="badge ok2">Disetujui</span>
                @elseif ($r->status === 'tertunda')
                    <span class="badge warn">Tertunda</span>
                @elseif ($r->status === 'ditolak')
                    <span class="badge bad">Ditolak</span>
                @else
                    <span class="badge">{{ $r->status }}</span>
                @endif
            </div>
            <p class="muted">{{ $r->slot->zone->market->nama }} · {{ $r->diajukan_pada->locale('id')->translatedFormat('j F Y') }}</p>
            @if ($r->skrd)
                <p><a href="{{ route('skrd.show', $r->skrd) }}">{{ $r->skrd->nomor_dokumen }}</a></p>
                @if ($r->skrd->permit)
                    <p class="muted">SIPT: {{ $r->skrd->permit->nomor_izin }}</p>
                @endif
            @elseif ($r->alasan_penolakan)
                <p class="muted">{{ $r->alasan_penolakan }}</p>
            @endif

            @if ($r->skrd && $r->skrd->status === 'belum_dibayar')
                <a class="btn block" href="{{ route('skrd.show', $r->skrd) }}">Bayar Sekarang</a>
            @elseif ($r->skrd && $r->skrd->permit)
                <a class="btn block" href="{{ route('sipt.pdf', $r->skrd->permit) }}" target="_blank"><x-icon name="printer" /> Cetak SIPT</a>
            @elseif ($r->status === 'tertunda')
                <form method="post" action="{{ route('pedagang.batal', $r) }}">
                    @csrf
                    <button class="btn o block">Batalkan</button>
                </form>
            @endif
        </article>
    @empty
        <div class="pd-item pd-empty">Belum ada pengajuan. Cari lapak yang tersedia untuk memulai.</div>
    @endforelse
@endsection
