<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('images/favicon/favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/favicon/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/css/app.css')
    @endif
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <div class="flex min-h-screen">
        <aside class="hidden w-64 flex-col bg-slate-900 text-slate-100 md:flex">
            <div class="border-b border-slate-800 px-6 py-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1.5">
                        <img
                            src="{{ asset('images/wplbogor-logo.png') }}"
                            alt="Logo WPL Bogor"
                            width="40"
                            height="40"
                            class="h-full w-full object-contain"
                        >
                    </span>
                    <div>
                        <p class="text-lg font-semibold leading-tight">WPL Bogor</p>
                        <p class="text-xs text-slate-400">Admin Dashboard</p>
                    </div>
                </div>
            </div>

            @php
                $navAktif = 'block rounded-lg bg-slate-800 px-3 py-2 font-medium';
                $navBiasa = 'block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-800';
            @endphp

            <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? $navAktif : $navBiasa }}">
                    Dashboard
                </a>
                <a href="{{ route('admin.pemesanan.index') }}" class="{{ request()->routeIs('admin.pemesanan.*') ? $navAktif : $navBiasa }}">
                    Pemesanan
                </a>
                @if (auth()->user()->role?->isSuperAdmin())
                    <a href="{{ route('admin.pengguna.index') }}" class="{{ request()->routeIs('admin.pengguna.*') ? $navAktif : $navBiasa }}">
                        Pengguna
                    </a>
                @endif
                <a href="{{ route('admin.fasilitas.index') }}" class="{{ request()->routeIs('admin.fasilitas.*') ? $navAktif : $navBiasa }}">
                    Fasilitas
                </a>
                <a href="{{ route('admin.pengaturan.edit') }}" class="{{ request()->routeIs('admin.pengaturan.*') ? $navAktif : $navBiasa }}">
                    Pengaturan
                </a>
                <a href="{{ route('admin.laporan.index') }}" class="{{ request()->routeIs('admin.laporan.*') ? $navAktif : $navBiasa }}">
                    Laporan
                </a>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-4 sm:px-6">
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold">@yield('title', 'Dashboard')</h1>
                    <p class="truncate text-sm text-slate-500">@yield('subtitle', 'Ringkasan aktivitas WPL Bogor')</p>
                </div>

                <div class="flex shrink-0 items-center gap-4 text-sm">
                    <div class="hidden text-right sm:block">
                        <p class="font-medium">{{ auth()->user()->nama }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->role?->label() }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-50">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Periksa kembali isian berikut.</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $galat)
                                <li>{{ $galat }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
