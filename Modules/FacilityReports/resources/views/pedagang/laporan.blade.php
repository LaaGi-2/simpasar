@extends('layouts.pedagang')
@section('judul', 'Lapor Fasilitas')
@section('isi')
    <h1 class="sr-only">Laporan kerusakan fasilitas</h1>
    <section class="pd-panel">
        <div class="pd-search-row">
            <label class="pd-search">
                <x-icon name="search" :size="20" /><span class="sr-only">Cari riwayat laporan</span>
                <input type="search" data-cari placeholder="Cari Riwayat">
            </label>
            <label class="pd-filter">
                <x-icon name="filter" :size="22" /><span class="sr-only">Saring status</span>
                <select data-saring>
                    <option value="">Semua status</option>
                    <option value="dilaporkan">Dilaporkan</option>
                    <option value="diproses">Dalam Proses</option>
                    <option value="selesai">Selesai</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </label>
        </div>
        <a class="pd-split" href="{{ route('pedagang.laporan.create') }}">
            <span>Buat Laporan Baru</span><span><x-icon name="message-square-plus" :size="24" /></span>
        </a>
    </section>

    @forelse ($laporan as $l)
        @php
            // Judul disimpan sebagai baris pertama deskripsi.
            [$judul, $isiLaporan] = array_pad(preg_split('/\R/', $l->deskripsi, 2), 2, null);
        @endphp
        <article class="pd-item" data-item data-status="{{ $l->status ?? 'dilaporkan' }}">
            <div class="pd-item__top">
                <h3>{{ \Illuminate\Support\Str::limit($judul, 60) }}</h3>
                @include('facilityreports::pedagang._status', ['status' => $l->status])
            </div>
            <div class="pd-item__bottom">
                <span>{{ $l->dilaporkan_pada?->locale('id')->translatedFormat('j F Y') }}</span>
                <button type="button" class="btn" data-dialog-open="laporan-{{ $l->id }}">Cek Laporan</button>
            </div>
        </article>
        <dialog class="pd-dialog" id="laporan-{{ $l->id }}" aria-label="Detail laporan">
            <div>
                <h2>{{ $judul }}</h2>
                <p class="muted">{{ $l->dilaporkan_pada?->locale('id')->translatedFormat('j F Y') }}
                    @if ($l->slot) · Lapak {{ $l->slot->kode_slot }} @endif</p>
                <p>@include('facilityreports::pedagang._status', ['status' => $l->status])</p>
                <p class="pd-pre">{{ $isiLaporan ?? $judul }}</p>
                @if ($l->photos->isNotEmpty())
                    <div class="pd-photos">
                        @foreach ($l->photos as $f)
                            <a href="{{ route('berkas.foto', $f) }}" target="_blank">
                                <img src="{{ route('berkas.foto', $f) }}" alt="Foto bukti {{ $loop->iteration }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif
                <button type="button" class="btn block" data-dialog-close>Tutup</button>
            </div>
        </dialog>
    @empty
        <div class="pd-item pd-empty">Laporan yang Anda kirim akan muncul di sini.</div>
    @endforelse
    <div class="pd-item pd-empty" data-tidak-ditemukan hidden>Laporan tidak ditemukan.</div>
@endsection
