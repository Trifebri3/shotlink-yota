@extends('errors.layout')

@section('title', 'Kendala Teknis Sementara')
@section('icon', '🛠️')
@section('heading', 'Terjadi Kendala Teknis di Server')
@section('message', 'Sistem sedang mengalami gangguan sementara saat memproses permintaan Anda. Data Anda tetap aman.')
@section('hint', 'Silakan muat ulang halaman atau coba kembali beberapa saat lagi. Jika kendala terus berulang, informasikan ke tim teknis SIYOTA.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Coba Lagi</button>
@endsection
