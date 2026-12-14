@extends('layouts.app')
@section('judul', 'Pengajuan')
@section('isi')
    <div class="row" style="justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h1 style="margin: 0;">Pengajuan saya</h1>
        <a class="btn o sm" href="{{ route('pedagang.lapak') }}">
            <x-icon name="plus" :size="15" /> Cari & Pilih Lapak
        </a>
    </div>

    <div class="card tbl">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Lapak</th>
                    <th>Status Pengajuan</th>
                    <th>SKRD & Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reqs as $r)
                    <tr>
                        <td>{{ $r->diajukan_pada->format('d/m/Y') }}</td>
                        <td>{{ ucfirst($r->jenis_pengajuan) }}</td>
                        <td>{{ $r->slot->zone->market->nama }} — {{ $r->slot->kode_slot }}</td>
                        <td>
                            @if ($r->skrd && $r->skrd->status === 'dibayar')
                                <span class="badge ok2"><x-icon name="check-circle" :size="13" /> Lunas /
                                    Berhasil</span>
                            @elseif($r->skrd && $r->skrd->status === 'belum_dibayar')
                                <span class="badge warn">Menunggu Pembayaran</span>
                            @elseif($r->status === 'disetujui')
                                <span class="badge ok2">Disetujui</span>
                            @elseif($r->status === 'tertunda')
                                <span class="badge warn">Tertunda</span>
                            @elseif($r->status === 'ditolak')
                                <span class="badge bad">Ditolak</span>
                            @else
                                <span class="badge">{{ $r->status }}</span>
                            @endif
                            
                        </td>
                        <td>
                            @if ($r->skrd)
                                <a
                                    href="{{ route('skrd.show', $r->skrd) }}"><strong>{{ $r->skrd->nomor_dokumen }}</strong></a>
                                @if ($r->skrd->permit)
                                    <div style="margin-top: .3rem; font-size: .85rem; color: #22c55e;">
                                        <x-icon name="shield-check" :size="14" /> SIPT:
                                        {{ $r->skrd->permit->nomor_izin }}
                                    </div>
                                @endif
                            @elseif ($r->alasan_penolakan)
                                <span class="muted" style="font-size: .85rem;">{{ $r->alasan_penolakan }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($r->skrd && $r->skrd->status === 'belum_dibayar')
                                <a class="btn sm" href="{{ route('skrd.show', $r->skrd) }}">Bayar</a>
                            @elseif($r->skrd && $r->skrd->permit)
                                <a class="btn sm o" href="{{ route('sipt.pdf', $r->skrd->permit) }}" target="_blank">
                                    <x-icon name="printer" :size="14" /> Cetak SIPT
                                </a>
                            @elseif($r->status === 'tertunda')
                                <form method="post" action="{{ route('pedagang.batal', $r) }}">
                                    @csrf
                                    <button class="btn o sm">Batalkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="empty-state" colspan="6">Belum ada pengajuan. Cari lapak yang tersedia untuk memulai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
