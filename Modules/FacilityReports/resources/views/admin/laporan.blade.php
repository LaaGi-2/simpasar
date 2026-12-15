@extends('layouts.app')
@section('judul', 'Laporan Fasilitas')
@section('isi')
    <h1>Laporan fasilitas</h1>
    <div class="card tbl">
        <table>
            <tr>
                <th>Tanggal</th>
                <th>Pedagang / Lapak</th>
                <th>Deskripsi</th>
                <th>Foto</th>
                <th>Status</th>
            </tr>
            @forelse($list as $l)
                <tr>
                    <td>{{ $l->dilaporkan_pada->format('d/m/Y') }}</td>
                    <td>{{ $l->merchant->nama }}<br>{{ $l->slot?->kode_slot }}</td>
                    <td style="white-space:pre-line">{{ $l->deskripsi }}</td>
                    <td>
                        @foreach ($l->photos as $f)
                            <a href="{{ route('berkas.foto', $f) }}" target="_blank">foto {{ $loop->iteration }}</a>
                        @endforeach
                    </td>
                    <td>
                        <form method="post" action="{{ route('admin.laporan.update', $l) }}" style="display:flex;gap:.4rem">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="status-laporan-{{ $l->id }}">Status laporan {{ $l->id }}</label>
                            <select id="status-laporan-{{ $l->id }}" name="status">
                                @foreach (['diproses', 'selesai', 'ditolak'] as $s)
                                    <option @selected($l->status === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            <button class="btn o">Simpan</button>
                        </form>
                    </td>
                </tr>
            @empty<tr>
                    <td class="empty-state" colspan="5">Belum ada laporan fasilitas yang perlu ditangani.</td>
                </tr>
            @endforelse
        </table>
    </div>{{ $list->links() }}
@endsection
