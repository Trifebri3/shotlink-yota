@extends('errors.layout')

@section('title', 'Perlu Masuk Akun')
@section('icon', '🪪')
@section('heading', 'Sesi Login Anda Belum Aktif')
@section('message', 'Halaman ini hanya dapat diakses oleh anggota tim internal yang telah masuk melalui SIYOTA Access.')
@section('hint', 'Silakan masuk kembali menggunakan akun YOTA Anda agar dapat mengelola tautan pendek.')
@section('actions')
    <a href="{{ url('/auth/login') }}" class="btn btn-primary">Masuk dengan SIYOTA Access</a>
@endsection
