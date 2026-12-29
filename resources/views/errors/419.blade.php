@extends('errors.layout')

@section('title', 'Sesi Halaman Berakhir')
@section('icon', '🔄')
@section('heading', 'Sesi Formulir Telah Berakhir')
@section('message', 'Halaman terlalu lama tidak aktif sehingga token keamanan sesi sudah kedaluwarsa.')
@section('hint', 'Klik tombol Muat Ulang di bawah ini, lalu ulangi tindakan Anda.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
@endsection
