@extends('layouts.pedagang')
@section('judul', 'Profil')
@section('isi')
    <h1 class="sr-only">Profil</h1>
    @php
        $izin = $merchant?->activePermit()->with('slot.zone.market')->first();
        $pasar = $izin?->slot->zone->market;
    @endphp
    <section class="pd-card pd-card--grip">
        <div class="pd-person">
            <span><x-icon name="user" :size="26" /></span>
            <div>
                <h2>{{ $user->nama }}</h2>
                <p>{{ $user->telepon ?? $user->email }}</p>
            </div>
        </div>
        <div class="pd-lapak">
            <div>
                <h2>{{ $izin ? 'Lapak '.$izin->slot->kode_slot : 'Belum ada lapak aktif' }}</h2>
                <p>{{ $merchant?->npwrd ?? 'NPWRD belum terbit' }}</p>
            </div>
            @if ($izin)
                <span class="badge ok2">Aktif</span>
            @elseif ($merchant && ! $merchant->terverifikasi())
                <span class="badge {{ $merchant->status_verifikasi === 'ditolak' ? 'bad' : 'warn' }}">KTP {{ $merchant->status_verifikasi }}</span>
            @endif
        </div>

        <a class="pd-primary" href="{{ route('profil.edit', ['bagian' => 'data']) }}">
            <x-icon name="user" :size="22" /><span>Profil</span><x-icon name="chevron-right" :size="20" />
        </a>

        <div class="pd-menu">
            <a href="{{ route('pedagang.lapak') }}"><x-icon name="search" :size="22" /><span>Cari Lapak</span><x-icon name="chevron-right" /></a>
            <a href="{{ route('pedagang.pengajuan') }}"><x-icon name="clipboard-list" :size="22" /><span>Pengajuan Sewa</span><x-icon name="chevron-right" /></a>
            <a href="{{ route('pedagang.izin') }}"><x-icon name="shield-check" :size="22" /><span>SIPT</span><x-icon name="chevron-right" /></a>
            <button type="button" data-dialog-open="info-pasar"><x-icon name="store" :size="22" /><span>Informasi Pasar</span><x-icon name="chevron-right" /></button>
            <button type="button" data-dialog-open="bantuan"><x-icon name="help-circle" :size="22" /><span>Pusat Bantuan</span><x-icon name="chevron-right" /></button>
        </div>
    </section>

    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="pd-logout">Keluar</button>
    </form>

    <dialog class="pd-dialog" id="info-pasar" aria-labelledby="info-judul">
        <div>
            <h2 id="info-judul">Informasi Pasar</h2>
            @if ($pasar)
                <h3>{{ $pasar->nama }} (Kelas {{ $pasar->kelas }})</h3>
                <p>{{ $pasar->alamat }}</p>
                @if ($pasar->nama_uptd)<p>{{ $pasar->nama_uptd }}</p>@endif
            @else
                <p>Informasi pasar akan tampil setelah Anda memiliki lapak aktif.</p>
            @endif
            <button type="button" class="btn block" data-dialog-close>Tutup</button>
        </div>
    </dialog>
    @include('core::pedagang._bantuan')
@endsection
