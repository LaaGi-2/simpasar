@extends('layouts.app')
@section('judul', 'Ledger')
@section('isi')
    <h1>Penerimaan</h1>
    <div class="g">
        @forelse ($perPasar as $p)
            <div class="card">
                <div class="n">Rp {{ number_format($p->total, 0, ',', '.') }}</div>{{ $p->nama }}
            </div>
        @empty
            <p class="empty-state">Belum ada penerimaan yang tercatat.</p>
        @endforelse
    </div>
    <div class="card tbl">
        <table>
            <tr>
                <th>Waktu</th>
                <th>Pasar</th>
                <th>Referensi</th>
                <th>Jenis</th>
                <th>Jumlah</th>
            </tr>
            @forelse ($entries as $e)
                <tr>
                    <td>{{ $e->dicatat_pada->format('d/m/Y H:i') }}</td>
                    <td>{{ $e->payment->skrd->market->nama }}</td>
                    <td>{{ $e->nomor_referensi }}</td>
                    <td>{{ $e->jenis_entri }}</td>
                    <td>Rp {{ number_format($e->jumlah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="5">Belum ada transaksi penerimaan.</td></tr>
            @endforelse
        </table>
    </div>{{ $entries->links() }}
@endsection
