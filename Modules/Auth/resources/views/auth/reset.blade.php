@extends('layouts.guest')
@section('judul','Atur Ulang Kata Sandi')
@section('kelas','solo')
@section('isi')
<h1>Atur Ulang Kata Sandi</h1>
<p class="lead">Buat kata sandi baru untuk akun Anda (minimal 8 karakter).</p>
<form method="post" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label>Email</label><input type="email" name="email" value="{{ old('email', $email) }}" required>
<label>Kata sandi baru</label><input type="password" name="password" autocomplete="new-password" required autofocus>
<label>Ulangi kata sandi baru</label><input type="password" name="password_confirmation" autocomplete="new-password" required>
<div style="margin-top:1.2rem"><button class="btn block"><x-icon name="lock"/> Simpan kata sandi</button></div>
</form>
@endsection
