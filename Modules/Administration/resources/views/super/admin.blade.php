@extends('layouts.app')
@section('judul', 'Admin Pasar')
@section('isi')
    <h1>Admin pasar</h1>
    <details class="card form-disclosure">
        <summary>Tambah admin pasar</summary>
        <div class="form-disclosure__body">
            <form method="post" action="{{ route('super.admin.store') }}">@csrf
                <label for="admin-nama">Nama</label><input id="admin-nama" name="nama" required>
                <label for="admin-email">Email</label><input id="admin-email" type="email" name="email" required>
                <label for="admin-telepon">Telepon</label><input id="admin-telepon" name="telepon" inputmode="tel">
                <label for="admin-password">Kata sandi awal</label><input id="admin-password" type="password" name="password" required>
                <label for="admin-pasar">Pasar</label><select id="admin-pasar" name="id_pasar">
                    @foreach ($pasar as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
                <p><button class="btn">Buat admin</button></p>
            </form>
        </div>
    </details>
    <div class="card tbl">
        <table>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Pasar</th>
                <th>Status</th>
            </tr>
            @forelse ($admins as $a)
                <tr>
                    <td>{{ $a->nama }}</td>
                    <td>{{ $a->email }}</td>
                    <td>{{ $a->market?->nama }}</td>
                    <td>{{ $a->status }}</td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="4">Belum ada admin pasar.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
