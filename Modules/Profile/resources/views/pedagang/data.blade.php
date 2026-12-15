@extends('layouts.pedagang')
@section('judul', 'Data Profil')
@section('judul-halaman', 'Profil & Kata Sandi')
@section('isi')
    <a class="pd-back" href="{{ route('profil.edit') }}"><x-icon name="arrow-left" /> Kembali</a>
    @include('profile::profil._form')
@endsection
