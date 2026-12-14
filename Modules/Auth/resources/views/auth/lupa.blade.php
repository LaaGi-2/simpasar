@extends('layouts.guest')
@section('judul','Lupa Kata Sandi')
@section('kelas','solo')
@section('isi')
<h1>Lupa Kata Sandi</h1>
<p class="lead">Masukkan No. Telp atau Email akun Anda. Tautan untuk mengatur ulang kata sandi akan dikirim ke email yang terdaftar.</p>
<form method="post" action="{{ route('password.email') }}">@csrf
<label for="login">No. Telp/Email</label>
<input id="login" name="login" value="{{ old('login') }}" placeholder="Masukkan No. Telp atau Email" required autofocus>
<div style="margin-top:1.2rem"><button class="btn block"><x-icon name="mail"/> Kirim tautan</button></div>
</form>
<div class="links"><a href="{{ route('login') }}"><x-icon name="arrow-left" :size="15"/> Kembali ke halaman masuk</a></div>
@endsection
