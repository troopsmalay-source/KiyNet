<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Pajak Bulanan ISP — {{ $periode }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #0f172a; font-family: Arial, Helvetica, sans-serif; font-size: 11px; }
        .doc-head { text-align: center; margin-bottom: 16px; }
        .doc-head h1 { margin: 0 0 4px; font-size: 14px; letter-spacing: .02em; }
        .doc-head p { margin: 0; font-size: 10px; color: #475569; }
        .meta { width: 100%; margin: 10px 0 16px; border-collapse: collapse; font-size: 10px; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        .meta td.lbl { width: 130px; color: #64748b; }
        h2 { margin: 18px 0 6px; font-size: 12px; }
        table.report { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.report th, table.report td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        table.report th { background: #eef2f7; text-align: left; }
        table.report td.num, table.report th.num { text-align: right; white-space: nowrap; }
        table.report tfoot td { font-weight: 700; background: #f8fafc; }
        .notes { margin-top: 14px; font-size: 9px; color: #475569; line-height: 1.5; }
        .sign { margin-top: 40px; display: flex; justify-content: space-between; font-size: 10px; }
        .sign .box { width: 45%; text-align: center; }
        .sign .line { margin-top: 48px; border-top: 1px solid #94a3b8; padding-top: 4px; }
        .footer { margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 6px; font-size: 8.5px; color: #94a3b8; display: flex; justify-content: space-between; }
        .toolbar { position: fixed; top: 16px; right: 16px; }
        .toolbar button { padding: 8px 14px; border: 0; border-radius: 7px; background: #2563eb; color: #fff; font: 600 12px Arial; cursor: pointer; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            @page { size: A4 portrait; margin: 14mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>

    <div class="doc-head">
        <h1>KERTAS KERJA PERPAJAKAN &amp; E-BILLING DJP</h1>
        <p>Laporan Rekapitulasi Pajak Bulanan Penyedia Internet</p>
        <p>Rekonsiliasi Omzet Pelanggan Mandiri, Kemitraan, dan Kewajiban Setor e-Billing</p>
    </div>

    <table class="meta">
        <tr><td class="lbl">Nama Wajib Pajak</td><td>{{ \Illuminate\Support\Facades\Config::get('app.name', 'KiyNet eBilling') }}</td>
            <td class="lbl">Masa Pajak</td><td>{{ $periode }}</td></tr>
        <tr><td class="lbl">Status Pajak</td><td>UMKM / Badan Usaha</td>
            <td class="lbl">Tanggal Cetak</td><td>{{ $dicetak->translatedFormat('d F Y H:i') }}</td></tr>
    </table>

    <h2>1. Rekapitulasi Pendapatan Bruto (Pelanggan Mandiri &amp; Mitra)</h2>
    <table class="report">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Sumber Pendapatan / Skema</th>
                <th class="num">Jml Pelanggan</th>
                <th class="num">Tagihan Bruto (Rp)</th>
                <th class="num">Komisi Mitra (Rp)</th>
                <th class="num">Omzet Bersih Usaha (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap['sources'] as $i => $src)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $src['label'] }}</td>
                    <td class="num">{{ number_format($src['jumlah'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($src['bruto'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($src['komisi'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($src['omzet_bersih'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center">Tidak ada tagihan lunas pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Total Rekapitulasi Bulanan</td>
                <td class="num">{{ number_format($rekap['total']['jumlah'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($rekap['total']['bruto'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($rekap['total']['komisi'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($rekap['total']['omzet_bersih'], 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <h2>2. Rincian Perhitungan Setoran e-Billing DJP</h2>
    <table class="report">
        <thead>
            <tr>
                <th>Jenis Pajak</th>
                <th>KAP - KJS</th>
                <th>Dasar Perhitungan</th>
                <th class="num">Dasar Pajak (Rp)</th>
                <th class="num">Pajak Terutang (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>PPh Final UMKM (0,5%) — Setor Sendiri</td>
                <td>411128 - 420</td>
                <td>0,5% × Total Omzet Bruto Usaha (Skema PP 55/2022)</td>
                <td class="num">{{ number_format($rekap['total']['bruto'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($rekap['setoran']['pph_final'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>PPh Pasal 23 (2%) — Komisi Mitra Badan</td>
                <td>411124 - 104</td>
                <td>2% × Komisi/Fee yang dibayarkan ke Mitra PT/CV</td>
                <td class="num">{{ number_format($rekap['total']['komisi'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($rekap['setoran']['pph23'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>PPh Pasal 21 — Komisi Mitra Perorangan</td>
                <td>411121 - 100</td>
                <td>Tarif Pasal 17 / TER × Komisi Mitra Perorangan</td>
                <td class="num">0</td>
                <td class="num">{{ number_format($rekap['setoran']['pph21'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>PPN Dalam Negeri (11%) — Khusus PKP</td>
                <td>411211 - 100</td>
                <td>(11% × DPP Keluaran) − PPN Masukan Bandwidth</td>
                <td class="num">{{ number_format($rekap['total']['bruto'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($rekap['setoran']['ppn'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">Total Pajak Wajib Disetor via e-Billing Bulan Ini</td>
                <td class="num">Rp {{ number_format($rekap['setoran']['total'], 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="notes">
        <strong>Catatan Rekonsiliasi:</strong>
        (1) Jika mitra menggunakan skema beli putus bandwidth, masukkan hanya nilai invoice dari Anda ke mitra (bukan tagihan eceran mitra ke pelanggannya).
        (2) Jika usaha masih berstatus Non-PKP, kolom PPN dikosongkan dan tidak boleh dipungut ke pelanggan.
        (3) Batas akhir penyetoran e-Billing adalah tanggal 15 bulan berikutnya.
        <br><em>Angka bersumber dari tagihan berstatus LUNAS pada periode {{ $periode }}.</em>
    </div>

    <div class="sign">
        <div class="box">
            <div>Penanggung Jawab Pajak,</div>
            <div class="line">Nama Lengkap &amp; Jabatan</div>
        </div>
        <div class="box">
            <div>{{ $dicetak->translatedFormat('d F Y') }}</div>
            <div class="line">Tanda Tangan &amp; Cap</div>
        </div>
    </div>

    <div class="footer">
        <span>Laporan Rekapitulasi Pajak Bulanan ISP — {{ $periode }}</span>
        <span>Dicetak dari KiyNet eBilling</span>
    </div>

    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>
