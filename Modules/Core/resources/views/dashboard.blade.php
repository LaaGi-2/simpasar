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
    @endrole
@endsection

