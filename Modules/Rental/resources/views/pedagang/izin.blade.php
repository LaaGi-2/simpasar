@extends('layouts.pedagang')
@section('judul', 'SIPT')
@section('judul-halaman', 'Riwayat SIPT')
@section('isi')
    @forelse ($izin as $i)
        <article class="pd-item">
            <div class="pd-item__top">
                <h3>{{ $i->nomor_izin }}</h3>
                <span class="badge {{ $i->status === 'aktif' ? 'ok2' : '' }}">{{ ucfirst($i->status) }}</span>
            </div>
            <p class="muted">{{ $i->slot->zone->market->nama }} · Lapak {{ $i->slot->kode_slot }}<br>
                {{ $i->berlaku_dari->format('d/m/Y') }} – {{ $i->berlaku_sampai->format('d/m/Y') }}</p>
            <div class="pd-pair">
                <a class="btn" href="{{ route('sipt.pdf', $i) }}" target="_blank"><x-icon name="printer" /> SIPT</a>
                <a class="btn o" href="{{ route('skrd.show', $i->id_skrd) }}"><x-icon name="file-text" /> SKRD</a>
            </div>
        </article>
    @empty
        <div class="pd-item pd-empty">SIPT yang terbit akan muncul di sini setelah pengajuan disetujui dan dibayar.</div>
    @endforelse
@endsection
