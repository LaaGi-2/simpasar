@extends('layouts.app')
@section('judul', 'Profil')
@section('isi')
    <h1>Profil &amp; Kata Sandi</h1>
    @php $bebas = ! $merchant || ! $merchant->terverifikasi(); @endphp
    @if ($merchant)
        <div class="card profile-section">
            <h2><x-icon name="shield-check" /> Status verifikasi KTP:
                <span
                    class="badge {{ $merchant->status_verifikasi === 'terverifikasi' ? 'ok2' : ($merchant->status_verifikasi === 'ditolak' ? 'bad' : 'warn') }}">{{ $merchant->status_verifikasi }}</span>
            </h2>
            @if ($merchant->status_verifikasi === 'ditolak')
                <p>Alasan penolakan: <strong>{{ $merchant->catatan_verifikasi }}</strong><br>Perbaiki data / unggah ulang
                    foto KTP di bawah, lalu simpan — data akan dikirim ulang untuk diverifikasi.</p>
            @elseif($merchant->terverifikasi())
                <p class="muted">Nama, NIK, dan foto KTP terkunci setelah terverifikasi. Hubungi Admin Pasar bila ada
                    kesalahan data.</p>
            @endif
            @if ($merchant->npwrd)
                <p>NPWRD: <strong>{{ $merchant->npwrd }}</strong></p>
            @endif
        </div>
    @endif
    <div class="card profile-section">
        <h2><x-icon name="user" /> Data akun</h2>
        <form method="post" action="{{ route('profil.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
            <label for="profil-nama">Nama</label><input id="profil-nama" name="nama" value="{{ old('nama', $user->nama) }}"
                {{ $bebas ? 'required' : 'disabled' }}>
            <label for="profil-email">Email</label><input id="profil-email" value="{{ $user->email }}" disabled>
            <label for="profil-telepon">No. Telp</label><input id="profil-telepon" name="telepon" value="{{ old('telepon', $user->telepon) }}" inputmode="tel">
            @if ($merchant)
                <label for="profil-nik">NIK (16 digit)</label><input id="profil-nik" name="nik" value="{{ old('nik', $merchant->nik) }}" maxlength="16"
                    {{ $bebas ? 'required' : 'disabled' }}>
                <label for="profil-whatsapp">WhatsApp</label><input id="profil-whatsapp" name="whatsapp" value="{{ old('whatsapp', $merchant->whatsapp) }}"
                    inputmode="tel">
                <label for="profil-alamat">Alamat</label>
                <textarea id="profil-alamat" name="alamat" required>{{ old('alamat', $merchant->alamat) }}</textarea>
                <label for="profil-komoditas">Komoditas dagangan</label><input id="profil-komoditas" name="komoditas"
                    value="{{ old('komoditas', $merchant->komoditas) }}">
                @if ($bebas)
                    <label for="profil-foto-ktp">Foto KTP (kosongkan bila tidak diganti)</label>
                    <p><a href="{{ route('berkas.ktp', $merchant) }}" target="_blank">Lihat KTP saat ini</a></p>
                    <input id="profil-foto-ktp" type="file" name="foto_ktp" accept="image/*">
                @endif
            @endif
            <div style="margin-top:1.2rem"><button class="btn"><x-icon name="check" />
                    {{ $merchant && $merchant->status_verifikasi === 'ditolak' ? 'Simpan & kirim ulang verifikasi' : 'Simpan' }}</button>
            </div>
        </form>
    </div>
    <div class="card profile-section">
        <h2><x-icon name="lock" /> Ganti kata sandi</h2>
        <form method="post" action="{{ route('profil.sandi') }}">@csrf @method('PUT')
            <label for="sandi-lama">Kata sandi saat ini</label><input id="sandi-lama" type="password" name="sandi_lama" autocomplete="current-password"
                required>
            <label for="sandi-baru">Kata sandi baru (min. 8)</label><input id="sandi-baru" type="password" name="password" autocomplete="new-password"
                required>
            <label for="sandi-ulangi">Ulangi kata sandi baru</label><input id="sandi-ulangi" type="password" name="password_confirmation"
                autocomplete="new-password" required>
            <div style="margin-top:1.2rem"><button class="btn"><x-icon name="lock" /> Ganti kata sandi</button></div>
        </form>
    </div>
@endsection
