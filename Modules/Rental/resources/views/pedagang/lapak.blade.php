@extends('layouts.app')
@section('judul', 'Cari Lapak')
@section('isi')
    <h1>Lapak tersedia</h1>
    <form method="get" class="card row">
        <label class="sr-only" for="filter-pasar">Pasar</label>
        <select id="filter-pasar" name="pasar" style="max-width:240px">
            <option value="">Semua pasar</option>
            @foreach ($pasar as $p)
                <option value="{{ $p->id }}" @selected(request('pasar') == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="filter-jenis">Jenis lapak</label>
        <select id="filter-jenis" name="jenis" style="max-width:180px">
            <option value="">Semua jenis</option>
            @foreach (['toko', 'kios', 'los', 'pelataran'] as $j)
                <option @selected(request('jenis') === $j)>{{ $j }}</option>
            @endforeach
        </select>
        <button class="btn o">Terapkan filter</button>
    </form>
    <div class="card tbl">
        <table>
            <tr>
                <th>Pasar</th>
                <th>Zona</th>
                <th>Lapak</th>
                <th>Luas</th>
                <th></th>
            </tr>
            @forelse($slots as $s)
                <tr>
                    <td>{{ $s->zone->market->nama }} (Kelas {{ $s->zone->market->kelas }})</td>
                    <td>{{ $s->zone->nama_zona }}</td>
                    <td>{{ ucfirst($s->jenis_fasilitas) }} {{ $s->kode_slot }}</td>
                    <td>{{ $s->luas_m2 }} m²</td>
                    <td>
                        <form method="post" action="{{ route('pedagang.ajukan') }}">@csrf<input type="hidden"
                                name="id_slot" value="{{ $s->id }}"><button class="btn">Pilih lapak</button>
                        </form>
                    </td>
                </tr>
            @empty<tr>
                    <td class="empty-state" colspan="5">Belum ada lapak yang cocok dengan filter ini.</td>
                </tr>
            @endforelse
        </table>
    </div>
    {{ $slots->links() }}
@endsection
