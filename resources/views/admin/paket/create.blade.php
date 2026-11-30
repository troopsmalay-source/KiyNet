@extends('layouts.kinet')

@section('page-title', 'Tambah Paket')

@push('styles')
    <link href="{{ asset('assets/css/paket-management.css') }}?v=2" rel="stylesheet">
@endpush

@section('content')
    <div class="paket-module">
        <nav class="dashboard-breadcrumb paket-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <a href="{{ route('admin.paket.index') }}">Paket Internet</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Tambah Paket</span>
        </nav>
        <x-page-heading title="Tambah paket internet" description="Tentukan nama, kecepatan, harga, pajak, promo, dan komisi mitra paket baru.">
            <a class="btn btn-outline-secondary" href="{{ route('admin.paket.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke paket</a>
        </x-page-heading>

        <form method="POST" action="{{ route('admin.paket.store') }}" class="page-panel paket-form-panel">
            @csrf
            @include('admin.paket._form')
        </form>
    </div>
@endsection
