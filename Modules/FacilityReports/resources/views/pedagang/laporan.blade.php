@extends('layouts.app')
@section('judul', 'Lapor Fasilitas')
@section('isi')
    <h1>Laporan kerusakan fasilitas</h1>
    <details class="card form-disclosure">
        <summary>Buat laporan fasilitas</summary>
        <div class="form-disclosure__body">
            <form method="post" action="{{ route('pedagang.laporan.store') }}" enctype="multipart/form-data">@csrf
                <p>Lapak: {{ $izin?->slot?->kode_slot ?? '— (tanpa SIPT aktif)' }}</p>
                <label for="deskripsi-laporan">Deskripsi kerusakan</label>
                <textarea id="deskripsi-laporan" name="deskripsi" required></textarea>
                <label for="foto-laporan">Foto (maks. 5)</label><input id="foto-laporan" type="file" name="foto[]" accept="image/*" multiple>
                <p><button class="btn">Kirim laporan</button></p>
            </form>
        </div>
    </details>
    <div class="card tbl">
        <table>
            <tr>
                <th>Tanggal</th>
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Foto</th>
            </tr>
            @forelse ($laporan as $l)
                <tr>
                    <td>{{ $l->dilaporkan_pada->format('d/m/Y') }}</td>
                    <td>{{ $l->deskripsi }}</td>
                    <td><span class="badge">{{ $l->status }}</span></td>
                    <td>
                        @foreach ($l->photos as $f)
                            <a href="{{ route('berkas.foto', $f) }}" target="_blank">foto {{ $loop->iteration }}</a>
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="4">Laporan yang Anda kirim akan muncul di sini.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
