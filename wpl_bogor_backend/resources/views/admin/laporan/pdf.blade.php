<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pemesanan WPL Bogor</title>
    <style>
        @page {
            margin: 24px 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
        }

        h1 {
            margin: 0;
            font-size: 16px;
        }

        .subjudul {
            margin: 4px 0 0;
            color: #6b7280;
            font-size: 10px;
        }

        .periode {
            margin-top: 10px;
            font-size: 10px;
            color: #374151;
        }

        .ringkasan {
            width: 100%;
            margin: 14px 0;
            border-collapse: collapse;
        }

        .ringkasan td {
            width: 25%;
            padding: 8px 10px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
        }

        .ringkasan .label {
            display: block;
            color: #6b7280;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .ringkasan .nilai {
            display: block;
            margin-top: 3px;
            font-size: 13px;
            font-weight: bold;
            color: #111827;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data th,
        table.data td {
            border: 1px solid #e5e7eb;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
        }

        table.data th {
            background: #f3f4f6;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #4b5563;
        }

        table.data td.angka {
            text-align: right;
            white-space: nowrap;
        }

        table.data tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .kosong {
            padding: 18px;
            text-align: center;
            color: #6b7280;
        }

        .footer {
            margin-top: 14px;
            font-size: 8px;
            color: #9ca3af;
            text-align: right;
        }
    </style>
</head>
<body>
    <h1>WPL Bogor &mdash; Laporan Pemesanan</h1>
    <p class="subjudul">Rekap kunjungan kelompok, peserta, dan pembayaran</p>

    <p class="periode">
        Periode:
        {{ \Illuminate\Support\Carbon::parse($filter['dari'])->translatedFormat('d F Y') }}
        &ndash;
        {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->translatedFormat('d F Y') }}
        @if ($filter['status'] ?? null)
            &middot; Status: {{ \App\Enums\StatusPemesanan::from($filter['status'])->label() }}
        @endif
        @if ($filter['status_pembayaran'] ?? null)
            &middot; Pembayaran: {{ \App\Enums\StatusPembayaran::from($filter['status_pembayaran'])->label() }}
        @endif
    </p>

    <table class="ringkasan">
        <tr>
            <td>
                <span class="label">Total Pemesanan</span>
                <span class="nilai">{{ number_format($ringkasan['jumlah_pemesanan'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Total Peserta</span>
                <span class="nilai">{{ number_format($ringkasan['jumlah_peserta'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Pendapatan Lunas</span>
                <span class="nilai">Rp {{ number_format($ringkasan['total_pendapatan'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Belum Dibayar</span>
                <span class="nilai">{{ number_format($ringkasan['belum_dibayar'], 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Kelompok</th>
                <th>Pemesan</th>
                <th>Petugas Konfirmasi</th>
                <th>Peserta</th>
                <th>Snack</th>
                <th>Total</th>
                <th>Status</th>
                <th>Pembayaran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pemesanan as $item)
                <tr>
                    <td>{{ $item->kode_pemesanan }}</td>
                    <td>{{ $item->tanggal_kunjungan?->format('d/m/Y') }}</td>
                    <td>
                        {{ $item->nama_kelompok }}<br>
                        <span style="color: #6b7280;">{{ $item->jenis_kelompok }}</span>
                    </td>
                    <td>
                        {{ $item->pengguna?->nama }}<br>
                        <span style="color: #6b7280;">{{ $item->pengguna?->email }}</span>
                    </td>
                    <td>{{ $item->dikonfirmasiOleh?->nama ?? '—' }}</td>
                    <td class="angka">
                        {{ $item->jumlah_peserta }} ({{ $item->jumlah_anak }}A/{{ $item->jumlah_dewasa }}D)
                    </td>
                    <td class="angka">
                        @if ($item->jumlah_snack > 0)
                            {{ $item->jumlah_snack }} porsi<br>
                            {{ $item->harga_snack > 0 ? 'Rp '.number_format($item->subtotal_snack, 0, ',', '.') : 'Gratis' }}
                        @else
                            &mdash;
                        @endif
                    </td>
                    <td class="angka">Rp {{ number_format($item->total_harga, 0, ',', '.') }}</td>
                    <td>{{ $item->status?->label() }}</td>
                    <td>
                        {{ $item->status_pembayaran?->label() }}
                        @if ($item->pembayaran?->dibayar_pada)
                            <br><span style="color: #6b7280;">{{ $item->pembayaran->dibayar_pada->format('d/m/Y H:i') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="kosong">Tidak ada pemesanan pada periode dan filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">
        Dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB
    </p>
</body>
</html>
