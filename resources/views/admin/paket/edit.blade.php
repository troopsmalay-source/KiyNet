@extends('layouts.kinet')

@section('page-title', 'Edit Paket')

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
            <span aria-current="page">Edit: {{ $paket->nama_paket }}</span>
        </nav>
        <x-page-heading title="Edit paket internet" description="Perbarui detail, harga, promo, dan ketersediaan paket.">
            <a class="btn btn-outline-secondary" href="{{ route('admin.paket.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke paket</a>
        </x-page-heading>

        <form method="POST" action="{{ route('admin.paket.update', $paket) }}" class="page-panel paket-form-panel">
            @csrf
            @method('PUT')
            @include('admin.paket._form')
        </form>
    </div>
@endsection
