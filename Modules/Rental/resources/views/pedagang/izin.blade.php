@extends('layouts.app')
@section('judul', 'SIPT')
@section('isi')
    <h1>
        Riwayat SIPT</h1>
    <div class="card tbl">
        <table>
            <tr>
                <th>Nomor</th>
                <th>Lapak</th>
                <th>Berlaku</th>
                <th>Status</th>
                <th>Dokumen</th>
            </tr>
            @forelse($izin as $i)
                <tr>
                    <td>{{ $i->nomor_izin }}</td>
                    <td>{{ $i->slot->zone->market->nama }} — {{ $i->slot->kode_slot }}</td>
                    <td>{{ $i->berlaku_dari->format('d/m/Y') }} – {{ $i->berlaku_sampai->format('d/m/Y') }}</td>
                    <td><span class="badge {{ $i->status === 'aktif' ? 'ok2' : '' }}">{{ $i->status }}</span></td>
                    <td><a class="btn sm o" href="{{ route('sipt.pdf', $i) }}" target="_blank"><x-icon name="printer"
                                :size="15" /> SIPT</a>
                        <a class="btn sm o" href="{{ route('skrd.show', $i->id_skrd) }}"><x-icon name="file-text"
                                :size="15" /> SKRD</a>
                    </td>
                </tr>
            @empty<tr>
                    <td class="empty-state" colspan="5">SIPT yang terbit akan muncul di sini setelah pengajuan disetujui dan dibayar.</td>
                </tr>
            @endforelse
        </table>
    </div>
@endsection
