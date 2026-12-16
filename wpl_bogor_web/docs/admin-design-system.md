# Admin Design System

Panduan ringkas komponen visual dashboard admin WPL Bogor. Tujuannya menjaga
konsistensi tanpa menambah framework baru: tetap Blade + Tailwind 4.

## Warna Status

Gunakan tone semantik, bukan nama warna langsung:

| Tone | Arti | Contoh |
|---|---|---|
| `warning` | Menunggu tindakan | Menunggu Persetujuan, Belum Dibayar |
| `accent` | Perlu konfirmasi pihak lain | Menunggu Konfirmasi Alternatif |
| `success` | Selesai / berhasil | Disetujui, Lunas |
| `danger` | Ditolak / gagal | Ditolak |
| `info` | Informasi / selesai | Selesai |
| `neutral` | Tidak ada tindakan | Dibatalkan |

Enum status menyediakan `tone()`:

- `StatusPemesanan::tone()`
- `StatusPembayaran::tone()`
- `StatusAlternatif::tone()`

## Komponen

### Card

```blade
<x-admin.card title="Judul" description="Keterangan singkat">
    Isi kartu.
</x-admin.card>
```

### Stat

```blade
<x-admin.stat
    label="Total tagihan"
    value="Rp 750.000"
    hint="Snapshot harga saat pengajuan"
    tone="success"
/>
```

### Badge

```blade
<x-admin.badge :tone="$status->tone()">{{ $status->label() }}</x-admin.badge>
```

### Button

```blade
<x-admin.button variant="success" class="w-full">Simpan</x-admin.button>
```

Variant: `primary`, `success`, `danger`, `info`, `secondary`.

### Detail Item

Harus berada di dalam `<dl>`:

```blade
<dl class="space-y-3">
    <x-admin.detail-item label="Nama">Budi</x-admin.detail-item>
</dl>
```

### Alert

```blade
<x-admin.alert tone="warning" title="Perlu tindakan">
    Catat pembayaran sebelum tanggal kunjungan.
</x-admin.alert>
```

### Empty State

```blade
<x-admin.empty-state
    title="Belum ada data"
    description="Data akan muncul setelah ada aktivitas."
/>
```

### Sort Link

```blade
<x-admin.sort-link kolom="kode_pemesanan" label="Kode" />
<x-admin.sort-link kolom="total_harga" label="Total" align="right" />
```

Komponen merender `<th>` yang dapat diklik untuk mengurutkan tabel berdasarkan
query `sort` (`kolom:asc|desc`) dan memperbarui atribut `aria-sort`. Nilai
`align` opsional: `left` (bawaan) atau `right`.

## Aturan Penulisan

- Gunakan `translatedFormat()` untuk tanggal agar bulan tampil dalam bahasa Indonesia.
- Gunakan `tabular-nums` untuk angka uang dan jumlah.
- Gunakan `x-admin.badge` untuk semua status, jangan menulis ulang mapping warna.
- Area tindakan dan area baca-saja harus dipisahkan.
- Form yang jarang dipakai boleh dimasukkan ke `<details>` agar halaman tidak padat.
- Pertahankan warna slate sebagai warna netral utama dashboard.
