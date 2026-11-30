@extends('layouts.kinet')

@section('page-title', 'Invoice '.$invoice['no_invoice'])

@push('styles')
<style>
    /* Replika Invoice Retail.pdf — metrik pt mengikuti PDF A4 (595x842pt) */
    .inv-doc {
        width: 595pt;
        margin: 0 auto;
        background: #fff;
        color: #000;
        font-family: "Roboto", "Helvetica Neue", Arial, sans-serif;
        padding: 26pt 26pt 26pt 40pt;
        box-shadow: 0 2px 12px rgb(0 0 0 / 12%);
        font-size: 10.2pt;
    }
    .inv-page { page-break-after: auto; }

    /* ===== Halaman 1 ===== */
    .inv-head { display: flex; justify-content: space-between; align-items: flex-start; }
    .inv-logo { width: 198pt; height: auto; display: block; }
    .inv-head-right { text-align: right; padding-top: 18pt; }
    .inv-title { font-size: 18pt; font-weight: 700; line-height: 1; }
    .inv-no { font-size: 12pt; font-weight: 500; margin-top: 4pt; }

    .inv-company { margin-top: 0; }
    .inv-flabel { font-weight: 700; }
    .inv-field { font-size: 10pt; line-height: 12pt; }
    .inv-field .inv-flabel { font-weight: 700; }
    .inv-field--address { margin-top: 8pt; }
    .inv-field--phone { margin-top: 8pt; }
    .inv-field--email { margin-top: 8pt; }

    .inv-dates { text-align: right; font-size: 10pt; padding-top: 4pt; }
    .inv-dates .inv-fvalue { font-size: 10pt; font-weight: 500; margin-top: 2pt; line-height: 12pt; }
    .inv-dates .inv-flabel + .inv-fvalue + .inv-flabel { margin-top: 8pt; }

    .inv-rule { border: none; border-top: 1px solid #000; margin: 10pt 0 0; }

    .inv-parties { display: flex; justify-content: space-between; margin-top: 14pt; }
    .inv-billto { font-size: 10pt; }
    .inv-billto .inv-customer-name { font-size: 12pt; font-weight: 700; margin-top: 8pt; }
    .inv-billto .inv-flabel { font-weight: 700; margin-top: 6pt; }
    .inv-billto .inv-fvalue { margin-top: 2pt; }
    .inv-billto .inv-contact-row { display: flex; gap: 30pt; margin-top: 8pt; }

    .inv-summary { text-align: right; padding-top: 8pt; font-size: 12pt; }
    .inv-summary .inv-slabel { font-size: 12pt; font-weight: 500; margin-top: 8pt; }
    .inv-summary .inv-slabel:first-child { margin-top: 0; }
    .inv-summary .inv-svalue { font-size: 12pt; font-weight: 700; margin-top: 2pt; }
    .inv-summary .inv-slabel--paid { font-size: 12pt; font-weight: 400; margin-top: 8pt; }
    .inv-summary .inv-svalue--paid { font-size: 12pt; font-weight: 500; }

    .inv-table { width: 100%; border-collapse: collapse; margin-top: 8pt; table-layout: fixed; }
    .inv-table thead th {
        background: #eaeaea;
        border-bottom: 1px solid #e0e0e0;
        font-size: 9pt;
        font-weight: 500;
        padding: 4pt 12pt;
        text-align: left;
    }
    .inv-table thead th:last-child { text-align: right; }
    .inv-table tbody td { padding: 5pt 12pt; vertical-align: top; }
    .inv-amount-col { width: 109pt; text-align: right; }
    .inv-item-line { font-size: 10pt; line-height: 13pt; display: block; }
    .inv-item-amount { font-size: 9pt; font-weight: 500; }

    .inv-totals { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 9pt; }
    .inv-totals td { padding: 4pt 12pt 4pt 0; border-top: 1px solid #e0e0e0; }
    .inv-totals td:first-child { text-align: right; width: 420pt; padding-right: 6pt; }
    .inv-totals td:last-child { text-align: right; padding-right: 12pt; font-weight: 500; }
    .inv-totals tr.inv-total-row td { font-weight: 700; }

    /* ===== Halaman 2 (kini bagian bawah halaman yang sama) ===== */
    .inv-p2 { display: flex; padding-top: 6pt; }
    .inv-p2-left { width: 306pt; }
    .inv-attention { font-size: 9pt; }
    .inv-attention-note { font-size: 8pt; margin-top: 4pt; }
    .inv-qr { width: 80pt; height: 80pt; margin: 2pt 0 0 6pt; overflow: hidden; }
    .inv-qr canvas { width: 100% !important; height: 100% !important; display: block; }
    .inv-p2-right { font-size: 10pt; padding-top: 5pt; }
    .inv-p2-right .inv-flabel { margin-top: 4pt; }

    /* Tombol aksi (warna sama dengan tabel: Detail hijau, Edit biru) */
    .btn-inv-detail { background: #16a34a; border-color: #16a34a; color: #fff; }
    .btn-inv-detail:hover, .btn-inv-detail:focus { background: #15803d; border-color: #15803d; color: #fff; }
    .btn-inv-print { background: #2563eb; border-color: #2563eb; color: #fff; }
    .btn-inv-print:hover, .btn-inv-print:focus { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    :root[data-theme="dark"] .btn-inv-detail { background: #15803d; border-color: #22c55e; }
    :root[data-theme="dark"] .btn-inv-detail:hover, :root[data-theme="dark"] .btn-inv-detail:focus { background: #166534; border-color: #22c55e; color: #fff; }
    :root[data-theme="dark"] .btn-inv-print { background: #1d4ed8; border-color: #3b82f6; }
    :root[data-theme="dark"] .btn-inv-print:hover, :root[data-theme="dark"] .btn-inv-print:focus { background: #1e40af; border-color: #3b82f6; color: #fff; }

    @media print {
        body { background: #fff !important; }
        .app-sidebar, .topbar, .sidebar-backdrop, .no-print { display: none !important; }
        .app-main { margin: 0 !important; padding: 0 !important; }
        .page-content { padding: 0 !important; }
        .inv-doc { box-shadow: none; margin: 0; }
        @page { size: A4; margin: 0; }
    }

    @media (max-width: 700px) {
        .inv-doc { width: 100%; padding: 14pt; }
        .inv-parties { flex-direction: column; gap: 18pt; }
    }
</style>
@endpush

@section('content')
<div class="no-print d-flex gap-2 mb-3">
    <a href="{{ route('admin.billing.index') }}" class="btn btn-inv-detail"><i class="bi bi-arrow-left"></i> Kembali</a>
    <button class="btn btn-inv-print" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / Simpan PDF</button>
</div>

@php
    // Format ribuan memakai koma seperti PDF referensi (165,000).
    $fmt = fn ($v) => number_format((float) $v, 0, '.', ',');
    $tanggal = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '-';
    $paket = $invoice['paket'] ?? '-';
    $pppoe = $invoice['pppoe_username'] ?: $invoice['no_cst'];
    $periode = $invoice['periode']
        ? \Carbon\Carbon::parse($invoice['periode'].'-01')->format('d/m/Y').' - '.\Carbon\Carbon::parse($invoice['periode'].'-01')->endOfMonth()->format('d/m/Y')
        : '-';
@endphp

<div class="inv-doc">
    {{-- ===== HALAMAN 1 ===== --}}
    <div class="inv-page">
        <div class="inv-head">
            <img class="inv-logo" src="{{ asset('assets/images/kinet-logo.svg') }}" alt="KiyNet">
            <div class="inv-head-right">
                <div class="inv-title">INVOICE</div>
                <div class="inv-no">No: {{ $invoice['no_invoice'] }}</div>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div class="inv-company">
                <div class="inv-field inv-field--address">
                    <div class="inv-flabel">Address</div>
                    <div>Jl.Perwira II Gg.Sehati No.111</div>
                    <div>Kota Medan - Indonesia 20239</div>
                </div>
                <div class="inv-field inv-field--phone">
                    <div class="inv-flabel">Phone</div>
                    <div>6289508845005</div>
                </div>
                <div class="inv-field inv-field--email">
                    <div class="inv-flabel">Email</div>
                    <div>kreasiindokaryanetwork@gmail.com</div>
                </div>
            </div>
            <div class="inv-dates">
                <div class="inv-flabel">Invoice Date</div>
                <div class="inv-fvalue">{{ $tanggal($invoice['tanggal_terbit']) }}</div>
                <div class="inv-flabel" style="margin-top: 10pt;">Due Date</div>
                <div class="inv-fvalue">{{ $tanggal($invoice['tanggal_jatuh_tempo']) }}</div>
            </div>
        </div>

        <hr class="inv-rule">

        <div class="inv-parties">
            <div class="inv-billto">
                <div>Bill To :</div>
                <div class="inv-customer-name">{{ $invoice['nama'] }}</div>
                <div class="inv-flabel">Address</div>
                <div class="inv-fvalue">{{ $invoice['alamat_pasang'] ?? '-' }}</div>
                <div class="inv-contact-row">
                    <div>
                        <div class="inv-flabel">Phone</div>
                        <div class="inv-fvalue">{{ $invoice['no_hp'] ?: '-' }}</div>
                    </div>
                    <div>
                        <div class="inv-flabel">Email</div>
                        <div class="inv-fvalue">{{ $invoice['email'] ?? '-' }}</div>
                    </div>
                </div>
            </div>
            <div class="inv-summary">
                <div class="inv-slabel">Total (Rp)</div>
                <div class="inv-svalue">{{ $fmt($invoice['total']) }}</div>
                <div class="inv-slabel">Status</div>
                <div class="inv-svalue">{{ $statusLabel }}</div>
                <div class="inv-slabel inv-slabel--paid">Paid Date</div>
                <div class="inv-svalue inv-svalue--paid">{{ $invoice['status'] === 'paid' ? $tanggal($invoice['tanggal_bayar']) : '-' }}</div>
            </div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="inv-amount-col">Amount (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoice['items'] as $item)
                    <tr>
                        <td>
                            <span class="inv-item-line">Internet : {{ $pppoe }} - {{ $paket }}</span>
                            <span class="inv-item-line">Subscribe: {{ $periode }}</span>
                        </td>
                        <td class="inv-amount-col"><span class="inv-item-amount">{{ $fmt($item['harga'] * $item['qty']) }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td><span class="inv-item-line">Tidak ada item tagihan</span></td>
                        <td class="inv-amount-col"><span class="inv-item-amount">0</span></td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="inv-totals">
            <tr>
                <td>Sub Total</td>
                <td>{{ $fmt($invoice['subtotal']) }}</td>
            </tr>
            <tr>
                <td>PPN</td>
                <td>{{ $fmt($invoice['ppn']) }}</td>
            </tr>
            <tr>
                <td>Discount</td>
                <td>{{ $fmt($invoice['diskon']) }}</td>
            </tr>
            <tr class="inv-total-row">
                <td>Total</td>
                <td>{{ $fmt($invoice['total']) }}</td>
            </tr>
        </table>
    </div>

    {{-- ===== HALAMAN 2 ===== --}}
    <div class="inv-page">
        <div class="inv-p2">
            <div class="inv-p2-left">
                <div class="inv-attention">ATTENTION</div>
                <div class="inv-attention-note">This invoice is issued every month, please pay on time</div>
                <div class="inv-qr">
                    <canvas data-qr-value="{{ $qr_payload }}"></canvas>
                </div>
            </div>
            <div class="inv-p2-right">
                <div>PT KREASI INDOKARYA NETWORK</div>
                <div class="inv-flabel">Finance</div>
            </div>
        </div>
    </div>
</div>
@endsection
