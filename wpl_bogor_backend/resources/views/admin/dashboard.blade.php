@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan awal WPL Bogor')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Total Pengguna</p>
            <p class="mt-2 text-3xl font-semibold">{{ $jumlahPengguna }}</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Admin & Super Admin</p>
            <p class="mt-2 text-3xl font-semibold">{{ $jumlahAdmin }}</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Pemesanan</p>
            <p class="mt-2 text-3xl font-semibold text-slate-300">—</p>
            <p class="mt-1 text-xs text-slate-400">Modul fase berikutnya</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Pembayaran</p>
            <p class="mt-2 text-3xl font-semibold text-slate-300">—</p>
            <p class="mt-1 text-xs text-slate-400">Modul fase berikutnya</p>
        </div>
    </div>

    <div class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-base font-semibold">Fondasi selesai</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
            Autentikasi API, login admin, role, dan tabel pengguna sudah aktif. Modul fasilitas,
            pemesanan, jadwal, pembayaran, dan laporan akan ditambahkan bertahap.
        </p>
    </div>
@endsection
