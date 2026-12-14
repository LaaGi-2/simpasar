@extends('layouts.app')
@section('judul', 'Pasar')
@section('isi')
    <h1>Pasar</h1>
    @php $f = fn($m = null) => [['kode_pasar', 'Kode', $m?->kode_pasar], ['nama', 'Nama', $m?->nama], ['alamat', 'Alamat', $m?->alamat], ['luas_m2', 'Luas m²', $m?->luas_m2], ['nama_uptd', 'Nama UPTD', $m?->nama_uptd], ['rekening_pembayaran', 'Rekening pembayaran', $m?->rekening_pembayaran]]; @endphp
    <details class="card form-disclosure">
        <summary>Tambah pasar</summary>
        <div class="form-disclosure__body">
            <form method="post" action="{{ route('super.pasar.store') }}">@csrf
                @foreach ($f() as [$n, $l, $v])
                    <label for="pasar-baru-{{ $n }}">{{ $l }}</label>
                    <input id="pasar-baru-{{ $n }}" name="{{ $n }}" value="{{ old($n) }}">
                @endforeach
                <label for="pasar-baru-kelas">Kelas</label>
                <select id="pasar-baru-kelas" name="kelas">
                    <option>I</option>
                    <option>II</option>
                    <option>III</option>
                </select>
                <input type="hidden" name="status" value="aktif">
                <p><button class="btn">Tambah pasar</button></p>
            </form>
        </div>
    </details>
    @forelse ($pasar as $m)
        <details class="card form-disclosure">
            <summary>{{ $m->nama }} <span class="badge">Kelas {{ $m->kelas }}</span>
                <span class="badge {{ $m->status === 'aktif' ? 'ok2' : 'bad' }}">{{ str_replace('_', ' ', $m->status) }}</span>
                <span class="muted">{{ $m->admins_count }} admin</span>
            </summary>
            <div class="form-disclosure__body">
                <form method="post" action="{{ route('super.pasar.update', $m) }}">@csrf @method('PUT')
                    @foreach ($f($m) as [$n, $l, $v])
                        <label for="pasar-{{ $m->id }}-{{ $n }}">{{ $l }}</label>
                        <input id="pasar-{{ $m->id }}-{{ $n }}" name="{{ $n }}" value="{{ $v }}">
                    @endforeach
                    <label for="pasar-{{ $m->id }}-kelas">Kelas</label>
                    <select id="pasar-{{ $m->id }}-kelas" name="kelas">
                        @foreach (['I', 'II', 'III'] as $k)
                            <option @selected($m->kelas === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                    <label for="pasar-{{ $m->id }}-status">Status</label>
                    <select id="pasar-{{ $m->id }}-status" name="status">
                        @foreach (['aktif', 'tidak_aktif'] as $k)
                            <option @selected($m->status === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                    <p><button class="btn o">Perbarui pasar</button></p>
                </form>
            </div>
        </details>
    @empty
        <p class="empty-state">Belum ada pasar. Tambahkan pasar untuk mulai mengelola zona dan lapak.</p>
    @endforelse
@endsection
