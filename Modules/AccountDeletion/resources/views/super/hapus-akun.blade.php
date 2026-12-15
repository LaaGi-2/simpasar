@extends('layouts.app')
@section('judul', 'Permohonan Hapus Akun')
@section('isi')
    <h1>
        Permohonan penghapusan akun</h1>
    <div class="card tbl">
        <table>
            <tr>
                <th>Akun</th>
                <th>Diajukan oleh</th>
                <th>Alasan</th>
                <th>Status</th>
                <th></th>
            </tr>
            @forelse($list as $r)
                <tr>
                    <td>{{ $r->target->nama }}<br>{{ $r->target->email }}</td>
                    <td>{{ $r->requester->nama }}</td>
                    <td>{{ $r->alasan }}</td>
                    <td><span class="badge">{{ $r->status }}</span></td>
                    <td>
                        @if ($r->status === 'tertunda')
                            <form class="in" method="post" action="{{ route('super.hapus.putuskan', $r) }}">@csrf<input
                                    type="hidden" name="aksi" value="setujui"><button class="btn d">Setujui
                                    (nonaktifkan)</button></form>
                            <form class="in" method="post" action="{{ route('super.hapus.putuskan', $r) }}">@csrf<input
                                    type="hidden" name="aksi" value="tolak"><button class="btn o">Tolak</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty<tr>
                    <td class="empty-state" colspan="5">Belum ada permohonan penghapusan akun.</td>
                </tr>
            @endforelse
        </table>
    </div>{{ $list->links() }}
@endsection
