@props(['terang' => false, 'ringkas' => false])

<a href="{{ route('beranda') }}" class="group inline-flex items-center gap-3" aria-label="Perpustakaan dan Galeri Kota Bogor">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1 shadow-sm ring-1 ring-emas-500/50 transition group-hover:ring-emas-500">
        <img
            src="{{ asset('images/wplbogor-logo.svg') }}"
            alt="Logo WPL Bogor"
            width="36"
            height="36"
            class="h-full w-full object-contain"
        >
    </span>
    <span class="leading-none">
        <span class="block font-serif text-[15px] font-semibold tracking-tight {{ $terang ? 'text-white' : 'text-lembaga-900' }}">
            Perpustakaan &amp; Galeri
        </span>
        <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.24em] {{ $terang ? 'text-emas-300' : 'text-emas-700' }}">
            Kota Bogor
        </span>
        @unless ($ringkas)
            <span class="mt-1 block text-[10px] {{ $terang ? 'text-lembaga-200' : 'text-slate-500' }}">
                Dinas Arsip dan Perpustakaan
            </span>
        @endunless
    </span>
</a>
