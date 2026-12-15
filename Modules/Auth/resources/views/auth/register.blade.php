@extends('layouts.guest')
@section('judul','Registrasi Pedagang')
@section('kelas','solo')
@section('sheet-class','registration-sheet')
@section('isi')
<header class="registration-header">
    <p class="registration-eyebrow">Buat akun baru</p>
    <h1>Registrasi Pedagang</h1>
    <p class="lead">Lengkapi data sesuai KTP. Akun akan diverifikasi oleh Admin Pasar.</p>
</header>

<form class="registration-form" method="post" action="{{ route('register') }}" enctype="multipart/form-data">
    @csrf
    <fieldset class="registration-group">
        <legend>Data diri &amp; kontak</legend>
        <div class="registration-field">
            <label for="register-nama">Nama sesuai KTP</label>
            <input id="register-nama" name="nama" value="{{ old('nama') }}" autocomplete="name" maxlength="100"
                class="@error('nama') is-invalid @enderror" aria-invalid="@error('nama') true @else false @enderror" required>
            @error('nama')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field">
            <label for="register-nik">NIK</label>
            <input id="register-nik" name="nik" value="{{ old('nik') }}" maxlength="16" inputmode="numeric"
                pattern="[0-9]{16}" class="@error('nik') is-invalid @enderror"
                aria-invalid="@error('nik') true @else false @enderror" aria-describedby="register-nik-help" required>
            <small id="register-nik-help">16 angka sesuai KTP</small>
            @error('nik')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field">
            <label for="register-email">Email</label>
            <input id="register-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="150"
                class="@error('email') is-invalid @enderror" aria-invalid="@error('email') true @else false @enderror" required>
            @error('email')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field">
            <label for="register-telepon">No. telepon <span>(opsional)</span></label>
            <input id="register-telepon" type="tel" name="telepon" value="{{ old('telepon') }}" inputmode="tel"
                pattern="[0-9]{8,20}" maxlength="20" autocomplete="tel"
                class="@error('telepon') is-invalid @enderror" aria-invalid="@error('telepon') true @else false @enderror">
            @error('telepon')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field">
            <label for="register-whatsapp">WhatsApp <span>(opsional)</span></label>
            <input id="register-whatsapp" type="tel" name="whatsapp" value="{{ old('whatsapp') }}" inputmode="tel"
                pattern="[0-9]{8,20}" maxlength="20" class="@error('whatsapp') is-invalid @enderror"
                aria-invalid="@error('whatsapp') true @else false @enderror">
            @error('whatsapp')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field">
            <label for="register-komoditas">Komoditas dagangan <span>(opsional)</span></label>
            <input id="register-komoditas" name="komoditas" value="{{ old('komoditas') }}" maxlength="100"
                class="@error('komoditas') is-invalid @enderror" aria-invalid="@error('komoditas') true @else false @enderror">
            @error('komoditas')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field registration-field--full">
            <label for="register-alamat">Alamat</label>
            <textarea id="register-alamat" name="alamat" autocomplete="street-address" maxlength="500"
                class="@error('alamat') is-invalid @enderror" aria-invalid="@error('alamat') true @else false @enderror" required>{{ old('alamat') }}</textarea>
            @error('alamat')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </fieldset>

    <fieldset class="registration-group">
        <legend>Dokumen identitas</legend>
        <div class="registration-field registration-field--full">
            <label for="register-foto-ktp">Foto KTP</label>
            <input id="register-foto-ktp" type="file" name="foto_ktp" accept="image/jpeg,image/png"
                aria-describedby="register-foto-ktp-help" class="@error('foto_ktp') is-invalid @enderror"
                aria-invalid="@error('foto_ktp') true @else false @enderror" required>
            <small id="register-foto-ktp-help">Format JPG atau PNG, maksimal 4 MB.</small>
            @error('foto_ktp')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </fieldset>

    <fieldset class="registration-group">
        <legend>Keamanan akun</legend>
        <div class="registration-field">
            <label for="register-password">Kata sandi</label>
            <input id="register-password" type="password" name="password" autocomplete="new-password"
                minlength="8" maxlength="255" aria-describedby="register-password-help"
                class="@error('password') is-invalid @enderror" aria-invalid="@error('password') true @else false @enderror" required>
            <small id="register-password-help">Minimal 8 karakter.</small>
            @error('password')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="registration-field">
            <label for="register-password-confirmation">Ulangi kata sandi</label>
            <input id="register-password-confirmation" type="password" name="password_confirmation"
                autocomplete="new-password" minlength="8" maxlength="255"
                class="@error('password') is-invalid @enderror" aria-invalid="@error('password') true @else false @enderror" required>
        </div>
    </fieldset>

    <button class="btn block registration-submit">Daftar sebagai pedagang</button>
</form>
<div class="links registration-links"><a href="{{ route('login') }}">Sudah punya akun? <strong>Masuk</strong></a></div>

<script>
(() => {
    const form = document.querySelector('.registration-form');
    if (!form) return;

    const nik = form.querySelector('#register-nik');
    const password = form.querySelector('#register-password');
    const confirmation = form.querySelector('#register-password-confirmation');
    const foto = form.querySelector('#register-foto-ktp');

    nik?.addEventListener('input', () => {
        nik.value = nik.value.replace(/\D/g, '').slice(0, 16);
    });

    const sinkronPassword = () => {
        confirmation.setCustomValidity(
            confirmation.value && password.value !== confirmation.value
                ? 'Ulangi kata sandi harus sama dengan kata sandi.'
                : ''
        );
    };

    password?.addEventListener('input', sinkronPassword);
    confirmation?.addEventListener('input', sinkronPassword);

    foto?.addEventListener('change', () => {
        const file = foto.files?.[0];
        foto.setCustomValidity(
            file && file.size > 4 * 1024 * 1024
                ? 'Ukuran Foto KTP maksimal 4 MB.'
                : ''
        );
    });
})();
</script>
@endsection
