@extends('layouts.guest')
@section('judul','Masuk')
@section('seni','1')
@section('sheet-class','login-sheet')
@section('isi')
<h1>Selamat datang kembali</h1>
<p class="lead">Masuk menggunakan nomor telepon atau email dan kata sandi akun Anda.</p>
<form class="login-form" method="post" action="{{ route('login') }}">
  @csrf
  <div class="login-field">
    <label for="login">No. Telp atau email</label>
    <input id="login" name="login" value="{{ old('login') }}" placeholder="Masukkan No. Telp atau Email"
      autocomplete="username" required autofocus>
  </div>
  <div class="login-field">
    <label for="password">Kata sandi</label>
    <div class="login-password">
      <input id="password" type="password" name="password" placeholder="Masukkan kata sandi"
        autocomplete="current-password" required>
      <button class="login-password__toggle" type="button"
        onclick="var i=document.getElementById('password');var visible=i.type==='password';i.type=visible?'text':'password';this.setAttribute('aria-pressed',visible);this.setAttribute('aria-label',visible?'Sembunyikan kata sandi':'Tampilkan kata sandi')"
        aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false">
        <x-icon name="eye" />
      </button>
    </div>
  </div>
  <label class="login-remember" for="ingat">
    <input id="ingat" type="checkbox" name="ingat" value="1">
    <span>Ingat saya</span>
  </label>
  <button class="btn block login-submit" type="submit">Masuk</button>
</form>
<div class="links">
  <a href="{{ route('password.request') }}">Lupa Kata Sandi? <strong>Bantuan</strong></a>
  <a href="{{ route('register') }}">Belum punya akun? <strong>Daftar sebagai pedagang</strong></a>
</div>
@endsection
