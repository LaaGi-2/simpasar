@extends('layouts.pedagang')
@section('judul', 'Beranda')
@section('sapaan', auth()->user()->nama)
@section('isi')
    @php
        $total = $skrd_belum->sum('jumlah_total');
        $terdekat = $skrd_belum->sortBy('jatuh_tempo')->first();
    @endphp
    <section class="pd-card pd-card--grip">
        <div class="pd-lapak">
            <div>
                <h2>{{ $izin ? 'Lapak '.$izin->slot->kode_slot : 'Belum ada lapak aktif' }}</h2>
                <p>{{ $merchant?->npwrd ?? 'NPWRD belum terbit' }}</p>
            </div>
            @if ($izin)
                <span class="badge ok2">Aktif</span>
            @endif
        </div>

        <p class="pd-label">Total Tagihan Aktif</p>
        <p class="pd-total">Rp. {{ number_format($total, 0, ',', '.') }}</p>
        @if ($terdekat)
            <p class="pd-label pd-due">Jatuh tempo <strong>{{ $terdekat->jatuh_tempo->locale('id')->translatedFormat('j F Y') }}</strong></p>
            <a class="btn block" href="{{ $skrd_belum->count() === 1 ? route('skrd.show', $terdekat) : route('pedagang.tagihan') }}">Bayar Sekarang</a>
        @elseif (! $izin)
            <a class="btn block" href="{{ route('pedagang.lapak') }}">Cari Lapak</a>
        @else
            <p class="pd-label pd-due">Semua tagihan sudah lunas.</p>
        @endif

        @if ($izin)
            <form method="post" action="{{ route('pedagang.perpanjang') }}">
                @csrf
                <button class="pd-link">Ajukan perpanjangan SIPT</button>
            </form>
        @endif

        <nav class="pd-quick" aria-label="Menu cepat">
            <a href="{{ route('pedagang.pengajuan') }}"><span><x-icon name="arrow-up-right" :size="24" /></span>Retribusi</a>
            <a href="{{ route('pedagang.laporan') }}"><span><x-icon name="phone" :size="24" /></span>Laporan</a>
            <a href="{{ route('pedagang.tagihan') }}"><span><x-icon name="dollar-sign" :size="24" /></span>Tagihan</a>
            <button type="button" data-dialog-open="bantuan"><span><x-icon name="help-circle" :size="24" /></span>Bantuan</button>
        </nav>
    </section>

    <div class="pd-section">
        <h2>Riwayat Tagihan</h2>
        <a href="{{ route('pedagang.tagihan') }}">Lihat semua</a>
    </div>
    @forelse ($riwayat as $s)
        @include('billing::pedagang._kartu', ['s' => $s])
    @empty
        <div class="pd-item pd-empty">Belum ada tagihan. Pilih lapak untuk memulai.</div>
    @endforelse

    @include('core::pedagang._bantuan')
@endsection
