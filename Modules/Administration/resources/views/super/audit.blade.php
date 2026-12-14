@extends('layouts.app')
@section('judul', 'Audit Log')
@section('isi')
    <h1>Riwayat aktivitas</h1>
    <div class="card tbl">
        <table>
            <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Objek</th>
                <th>IP</th>
            </tr>
            @forelse ($logs as $l)
                <tr>
                    <td>{{ $l->dibuat_pada }}</td>
                    <td>{{ $l->user?->nama ?? '—' }}</td>
                    <td>{{ $l->aksi }}</td>
                    <td>{{ $l->nama_tabel }}#{{ $l->id_rekaman }}</td>
                    <td>{{ $l->alamat_ip }}</td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="5">Belum ada aktivitas yang tercatat.</td></tr>
            @endforelse
        </table>
    </div>{{ $logs->links() }}
@endsection
