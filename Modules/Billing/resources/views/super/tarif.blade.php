@extends('layouts.app')
@section('judul', 'Tarif')
@section('isi')
    <h1>Tarif retribusi</h1>
    <details class="card form-disclosure">
        <summary>Tambah tarif</summary>
        <div class="form-disclosure__body">
            <form method="post" action="{{ route('super.tarif.store') }}">@csrf
                <div class="g">
                    <div><label for="kelas_pasar">Kelas</label><select id="kelas_pasar" name="kelas_pasar">
                        <option>I</option>
                        <option>II</option>
                        <option>III</option>
                    </select></div>
                    <div><label for="jenis_fasilitas">Jenis</label><select id="jenis_fasilitas" name="jenis_fasilitas">
                        @foreach (['toko', 'kios', 'los', 'pelataran'] as $j)
                            <option>{{ $j }}</option>
                        @endforeach
                    </select>
                    </div>
                    <div><label for="tarif_per_m2">Tarif per m²/bulan</label><input id="tarif_per_m2" type="number" step="0.01" name="tarif_per_m2" required></div>
                    <div><label for="berlaku_dari">Berlaku dari</label><input id="berlaku_dari" type="date" name="berlaku_dari" required></div>
                </div>
                <label for="dasar_hukum">Dasar hukum (satu per baris)</label>
                <textarea id="dasar_hukum" name="dasar_hukum"></textarea>
                <p><button class="btn">Simpan tarif</button></p>
            </form>
        </div>
    </details>
    <div class="card tbl">
        <table>
            <tr>
                <th>Kelas</th>
                <th>Jenis</th>
                <th>Tarif/m²</th>
                <th>Berlaku</th>
            </tr>
            @forelse ($tarif as $t)
                <tr>
                    <td>{{ $t->kelas_pasar }}</td>
                    <td>{{ $t->jenis_fasilitas }}</td>
                    <td>Rp {{ number_format($t->tarif_per_m2, 0, ',', '.') }}</td>
                    <td>{{ $t->berlaku_dari->format('d/m/Y') }} – {{ $t->berlaku_sampai?->format('d/m/Y') ?? 'sekarang' }}
                    </td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="4">Belum ada tarif retribusi yang tercatat.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
