<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SIMANTA — Kelola Data Tagihan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/simanta.css') }}">
</head>
<body class="simanta-app">

@include('partials.sidebar', ['active' => 'tagihan'])

{{-- MAIN --}}
<div class="main">

    @include('partials.topbar', [
        'title' => 'Kelola Data Tagihan',
        'subtitle' => 'Tambah, ubah, dan hapus data tagihan operasional',
    ])

    <div class="content">

        {{-- Alert sukses --}}
        @if(session('success'))
            <div class="alert-success">✅ {{ session('success') }}</div>
        @endif

        {{-- Alert error validasi --}}
        @if($errors->any())
            <div class="alert-error">
                ⚠️ {{ $errors->first() }}
            </div>
        @endif

        {{-- TOOLBAR --}}
        <div class="toolbar">
            <form method="GET" action="{{ route('tagihan.index') }}" style="flex:1;max-width:400px;">
                <div class="search-box">
                    @include('partials.icon', ['name' => 'search'])
                    <input type="text" name="search" placeholder="Cari no. invoice atau nama tagihan..." value="{{ request('search') }}">
                </div>
            </form>
            <button class="btn-primary" onclick="bukaModal()">
                @include('partials.icon', ['name' => 'plus'])
                Tambah Tagihan
            </button>
        </div>

        {{-- TABEL --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3>{{ $tagihans->count() }} Tagihan Terdaftar</h3>
                    <p>Semua data tagihan operasional</p>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>No. Invoice</th>
                        <th>Nama Tagihan</th>
                        <th>Vendor</th>
                        <th>Kategori</th>
                        <th>Jatuh Tempo</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($tagihans->count() > 0)
                        @foreach($tagihans as$t)
                        <tr>
                            <td class="td-inv">{{ $t->nomor_invoice }}</td>
                            <td>
                                {{ Str::limit($t->nama_tagihan, 40) }}
                                @if($t->nomor_kontrak)
                                    <div class="td-sub">{{ $t->nomor_kontrak }}</div>
                                @endif
                            </td>
                            <td>{{ $t->nama_vendor ?? $t->vendor->nama_vendor ?? '-' }}</td>
                            <td><span class="kategori-badge">{{ $t->kategori?->nama_kategori ?? '-' }}</span></td>
                            <td>{{ $t->tanggal_jatuh_tempo ? $t->tanggal_jatuh_tempo->format('d M Y') : '-' }}</td>
                            <td>Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            <td>
                                @if($t->status === 'paid')
                                    <span class="badge badge-paid">Lunas</span>
                                @elseif($t->status === 'upcoming')
                                    <span class="badge badge-upcoming">Akan JT</span>
                                @elseif($t->status === 'overdue')
                                    <span class="badge badge-overdue">Terlambat</span>
                                @elseif($t->status === 'archived')
                                    <span class="badge badge-archived">Diarsipkan</span>
                                @else
                                    <span class="badge badge-draft">Draft</span>
                                @endif
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="btn-edit"
                                    data-id="{{ $t->id }}"
                                    data-invoice="{{ $t->nomor_invoice }}"
                                    data-kontrak="{{ $t->nomor_kontrak }}"
                                    data-nama="{{ $t->nama_tagihan }}"
                                    data-vendor="{{ $t->nama_vendor }}"
                                    data-kategori="{{ $t->kategori_id }}"
                                    data-nominal="{{ $t->nominal }}"
                                    data-invoice_date="{{ $t->tanggal_invoice }}"
                                    data-jt="{{ $t->tanggal_jatuh_tempo }}"
                                    data-status="{{ $t->status }}"
                                    data-deskripsi="{{ $t->deskripsi }}"
                                    onclick="editTagihan(this)">
                                    @include('partials.icon', ['name' => 'edit'])
                                </button>

                                <form
                                    action="{{ route('tagihan.destroy', $t->id) }}"
                                    method="POST"
                                    
