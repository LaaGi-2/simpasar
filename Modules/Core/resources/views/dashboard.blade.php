@extends('layouts.app')
@section('judul', 'Beranda')
@section('isi')
    <h1>Beranda</h1>
    @role('super_admin')
        <div class="g stat-strip">
            <div class="card stat">
                <div class="ico"><x-icon name="landmark" :size="22" /></div>
                <div>
                    <div class="n">{{ $pasar }}</div><a href="{{ route('super.pasar') }}">Pasar terdaftar</a>
                </div>
            </div>
            <div class="card stat">
                <div class="ico"><x-icon name="wallet" :size="22" /></div>
                <div>
                    <div class="n">Rp {{ number_format($pemasukan, 0, ',', '.') }}</div>
                    <a href="{{ route('super.ledger') }}">Total penerimaan</a>
                </div>
            </div>
            <div class="card stat">
                <div class="ico"><x-icon name="user-x" :size="22" /></div>
                <div>
                    <div class="n">{{ $hapus_tertunda }}</div>
                    <a href="{{ route('super.hapus') }}">Permohonan hapus akun tertunda</a>
                </div>
            </div>
        </div>
        @elserole('admin')
        <div class="g stat-strip">
            <div class="card stat">
                <div class="ico"><x-icon name="clipboard-list" :size="22" /></div>
                <div>
                    <div class="n">{{ $pengajuan_tertunda }}</div><a href="{{ route('admin.pengajuan') }}">Pengajuan
                        tertunda</a>
                </div>
            </div>
            <div class="card stat">
                <div class="ico"><x-icon name="users" :size="22" /></div>
                <div>
                    <div class="n">{{ $verifikasi_tertunda }}</div><a href="{{ route('admin.pedagang') }}">KTP menunggu
                        verifikasi</a>
                </div>
            </div>
            <div class="card stat">
                <div class="ico"><x-icon name="store" :size="22" /></div>
                <div>
                    <div class="n">{{ $lapak_kosong }}</div><a href="{{ route('admin.slot') }}">Lapak kosong</a>
                </div>
            </div>
        </div>
    @else
        @if ($izin)
            <div class="card">
                <h2><x-icon name="shield-check" :size="18" /> SIPT aktif</h2>
                <p>{{ $izin->nomor_izin }} — {{ $izin->slot->label() }}, {{ $izin->slot->zone->market->nama }}<br>
                    Berlaku {{ $izin->berlaku_dari->format('d/m/Y') }} s.d. {{ $izin->berlaku_sampai->format('d/m/Y') }}</p>
                <form method="post" action="{{ route('pedagang.perpanjang') }}">@csrf<button class="btn">Ajukan
                        perpanjangan</button></form>
            </div>
            
        @endif
        @foreach ($skrd_belum as $s)
            <div class="card">
                <h2>SKRD belum dibayar</h2>
                <a href="{{ route('skrd.show', $s) }}">{{ $s->nomor_dokumen }}</a> — Rp
                {{ number_format($s->jumlah_total, 0, ',', '.') }}, jatuh tempo {{ $s->jatuh_tempo->format('d/m/Y') }}
            </div>
        @endforeach
        @if (! $izin && $skrd_belum->isEmpty())
            <section class="card empty-state">
                <h2>Belum ada izin aktif atau tagihan</h2>
                <p>Pengajuan lapak dan tagihan terbaru akan muncul di sini.</p>
                <a class="btn" href="{{ route('pedagang.lapak') }}">Cari lapak</a>
            </section>
        @endif
    @endrole
@endsection

