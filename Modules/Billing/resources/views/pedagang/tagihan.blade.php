@extends('layouts.pedagang')
@section('judul', 'Tagihan')
@section('isi')
    <h1 class="sr-only">Tagihan</h1>
    <section class="pd-panel">
        <label class="pd-search">
            <x-icon name="search" :size="20" /><span class="sr-only">Cari tagihan</span>
            <input type="search" data-cari placeholder="Cari Tagihan">
        </label>
        <nav class="pd-tabs" aria-label="Status tagihan">
            <a href="{{ route('pedagang.tagihan') }}" @if (! $lunas) aria-current="page" @endif>Belum Lunas</a>
            <a href="{{ route('pedagang.tagihan', ['status' => 'lunas']) }}" @if ($lunas) aria-current="page" @endif>Lunas</a>
        </nav>
    </section>

    @forelse ($tagihan as $s)
        @include('billing::pedagang._kartu', ['s' => $s])
    @empty
        <div class="pd-item pd-empty">{{ $lunas ? 'Belum ada tagihan yang lunas.' : 'Tidak ada tagihan yang harus dibayar.' }}</div>
    @endforelse
    <div class="pd-item pd-empty" data-tidak-ditemukan hidden>Tagihan tidak ditemukan.</div>
@endsection
