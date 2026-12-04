@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan awal WPL Bogor')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Total User</p>
            <p class="mt-2 text-3xl font-semibold">{{ $jumlahUser }}</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Admin & Super Admin</p>
            <p class="mt-2 text-3xl font-semibold">{{ $jumlahAdmin }}</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Fasilitas</p>
            <p class="mt-2 text-3xl font-semibold">{{ $jumlahFasilitas }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $jumlahFasilitasAktif }} aktif</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Pemesanan</p>
            <p class="mt-2 text-3xl font-semibold">{{ $jumlahPemesanan }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $jumlahMenungguPersetujuan }} menunggu persetujuan</p>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-base font-semibold">Akses Cepat</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Kelola pemesanan, fasilitas, tarif, dan kontak yang tampil di aplikasi pengunjung.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.pemesanan.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Kelola Pemesanan
                </a>
                <a href="{{ route('admin.fasilitas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Kelola Fasilitas
                </a>
                <a href="{{ route('admin.pengaturan.edit') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Pengaturan Kontak
                </a>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-base font-semibold">Fondasi selesai</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Autentikasi API, login admin, role, master data, dan alur pemesanan dasar sudah aktif.
                Modul alternatif jadwal, pembayaran, dan laporan akan ditambahkan bertahap.
            </p>
        </div>
    </div>
@endsection
