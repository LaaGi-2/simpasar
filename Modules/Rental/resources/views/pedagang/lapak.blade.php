@extends('layouts.pedagang')
@section('judul', 'Cari Lapak')
@section('judul-halaman', 'Lapak Tersedia')
@section('isi')
    <form method="get" class="pd-panel pd-form">
        <label class="sr-only" for="filter-pasar">Pasar</label>
        <select id="filter-pasar" name="pasar">
            <option value="">Semua pasar</option>
            @foreach ($pasar as $p)
                <option value="{{ $p->id }}" @selected(request('pasar') == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="filter-jenis">Jenis lapak</label>
        <select id="filter-jenis" name="jenis">
            <option value="">Semua jenis</option>
            @foreach (['toko', 'kios', 'los', 'pelataran'] as $j)
                <option @selected(request('jenis') === $j)>{{ $j }}</option>
            @endforeach
        </select>
        <button class="btn block">Terapkan filter</button>
    </form>

    @forelse ($slots as $s)
        <article class="pd-item">
            <div class="pd-item__top">
                <h3>{{ ucfirst($s->jenis_fasilitas) }} {{ $s->kode_slot }}</h3>
                <span class="badge">{{ $s->luas_m2 }} m²</span>
            </div>
            <p class="muted">{{ $s->zone->market->nama }} (Kelas {{ $s->zone->market->kelas }}) · {{ $s->zone->nama_zona }}</p>
            <form method="post" action="{{ route('pedagang.ajukan') }}">
                @csrf
                <input type="hidden" name="id_slot" value="{{ $s->id }}">
                <button class="btn block">Pilih lapak</button>
            </form>
        </article>
    @empty
        <div class="pd-item pd-empty">Belum ada lapak yang cocok dengan filter ini.</div>
    @endforelse
    {{ $slots->links('pagination::default') }}
@endsection
