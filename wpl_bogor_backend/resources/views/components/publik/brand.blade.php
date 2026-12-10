@props(['terang' => false, 'ringkas' => false])

<a href="{{ route('beranda') }}" class="group inline-flex items-center gap-3" aria-label="Perpustakaan dan Galeri Kota Bogor">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-lembaga-900 ring-1 ring-emas-500/60 transition group-hover:ring-emas-400">
        <svg viewBox="0 0 32 32" class="h-7 w-7" fill="none" aria-hidden="true">
            <path d="M6 24V13c0-4.4 4.5-8 10-8s10 3.6 10 8v11" stroke="#e6c45e" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M10 24v-9.5c0-2.9 2.7-5.2 6-5.2s6 2.3 6 5.2V24" stroke="#fbf7ec" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M4 24h24M16 10v14M12.5 17.5c1.2-.8 2.3-1.1 3.5-1.1s2.3.3 3.5 1.1" stroke="#e6c45e" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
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
