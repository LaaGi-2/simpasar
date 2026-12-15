@extends('layouts.app')
@section('judul', 'Pengajuan Sewa')
@section('isi')
    <h1>Pengajuan sewa</h1>
    <nav class="segmented-filter" aria-label="Filter status pengajuan">
        @foreach (['tertunda', 'disetujui', 'ditolak', 'semua'] as $s)
            <a class="btn sm {{ $status === $s ? '' : 'o' }}" href="?status={{ $s }}"
                @if ($status === $s) aria-current="page" @endif>{{ ucfirst($s) }}</a>
        @endforeach
    </nav>
    <div class="card tbl">
        <table>
            <tr>
                <th>Pedagang</th>
                <th>Jenis</th>
                <th>Lapak</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            @forelse($list as $r)
                <tr>
                    <td>{{ $r->user->merchant->nama }}<br>{{ $r->user->merchant->npwrd }}</td>
                    <td>{{ $r->jenis_pengajuan }}</td>
                    <td>{{ $r->slot->zone->nama_zona }} / {{ $r->slot->kode_slot }}</td>
                    <td><span class="badge">{{ $r->status }}</span>
                        @if ($r->skrd)
                            <br><a href="{{ route('skrd.show', $r->skrd) }}">{{ $r->skrd->nomor_dokumen }}</a> <span
                                class="badge">{{ str_replace('_', ' ', $r->skrd->status) }}</span>
                        @endif
                    </td>
                    <td class="column full">
                        @if ($r->status === 'tertunda')
                            <form method="post" action="{{ route('admin.setujui', $r) }}">
                                @csrf
                                <button class="btn full">Setujui dan Membuat SKRD</button>
                            </form>
                            <form method="post" action="{{ route('admin.tolak', $r) }}" style="margin-top:.4rem">
                                @csrf
                                <div class="row-button">
                                    <label class="sr-only" for="alasan-pengajuan-{{ $r->id }}">Alasan penolakan pengajuan {{ $r->id }}</label>
                                    <input id="alasan-pengajuan-{{ $r->id }}" name="alasan" class="fill" placeholder="Alasan penolakan" required>
                                    <button class="btn d">Tolak</button>
                                </div>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty<tr>
                    <td class="empty-state" colspan="5">Belum ada pengajuan untuk status ini.</td>
                </tr>
            @endforelse
        </table>
    </div>{{ $list->links() }}
@endsection
