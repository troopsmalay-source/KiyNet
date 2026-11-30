<?php

/**
 * One-off generator: laporan cakupan tabel database (Agent A) ke HTML.
 * Jalankan: php db-report.php  → db-coverage-report.html
 */

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * owner: A = Agent A (business), B = Agent B (network/accounting), F = framework
 * status: done = dipakai kode+jalan, partial = tabel ada tapi belum dipakai kode
 *         done-readonly = dipakai read-only
 */
$map = [
    // Identitas & akses
    'users' => ['A', 'done', 'Login, role_id, mitra_id, is_active'],
    'roles' => ['A', 'done', 'Legacy role mapping (super_admin, admin, mitra, cst_internal)'],
    'password_reset_tokens' => ['F', 'done', 'Bawaan Laravel Breeze'],
    'sessions' => ['F', 'done', 'Session guard web'],

    // Mitra / partner
    'mitra' => ['A', 'done', 'Data Mitra (CRUD web + API /partners)'],
    'partner_bandwidth_contracts' => ['A', 'done', 'Kontrak wholesale mitra (API)'],
    'partner_bandwidth_contract_events' => ['A', 'done', 'Riwayat perubahan kontrak (API kapasitas)'],

    // Pelanggan & paket
    'pelanggan' => ['A', 'done', 'Customer CRUD web + API'],
    'paket_internet' => ['A', 'done', 'Katalog paket web + API'],
    'langganan' => ['A', 'done', 'Subscription lifecycle + outbox network'],
    'subscription_events' => ['A', 'done', 'Riwayat transisi langganan (API)'],

    // Billing kanonik
    'tagihan' => ['A', 'done', 'INVOICE KANONIK — /admin/billing kini 100% dari tabel ini'],
    'tagihan_detail' => ['A', 'done', 'Line item / snapshot harga invoice'],
    'pembayaran' => ['A', 'done', 'Pembayaran + pelunasan halaman Billing'],
    'payment_webhook_logs' => ['A', 'done', 'Webhook provider (idempotency event)'],
    'payment_refunds' => ['A', 'done', 'Refund append-only (API)'],
    'invoice_access_tokens' => ['A', 'done', 'Token portal invoice publik'],
    'payment_gateway' => ['A', 'done', 'Registry kanal bayar (PaymentGatewayRegistry) + seeder QRIS/VA/manual'],
    'invoice' => ['A', 'done', 'Dokumen invoice: nomor, tanggal terbit, file PDF, status terbit/batal'],
    'pengingat_tagihan' => ['A', 'done', 'Log kirim pengingat WhatsApp per invoice (kanal, tujuan, status)'],

    // Pajak, notifikasi, audit, setting
    'tax_categories' => ['A', 'done', 'Kategori pajak (seeder)'],
    'tax_submissions' => ['A', 'done', 'Submission pajak mitra + review petugas (API)'],
    'tax_submission_items' => ['A', 'done', 'Rincian item submission pajak'],
    'notification_outbox' => ['A', 'done', 'Outbox notifikasi (invoice_created)'],
    'notification_attempts' => ['A', 'done', 'Percobaan kirim notifikasi'],
    'activity_logs' => ['A', 'done', 'Audit log + riwayat invoice di halaman Billing'],
    'platform_settings' => ['A', 'done', 'Halaman Pengaturan Sistem'],

    // Agent B — tidak disentuh
    'routers' => ['B', 'done-readonly', 'Router/NAS (Agent B). Agent A hanya membaca nama/lokasi'],
    'nas_devices' => ['B', 'done', 'RADIUS NAS projection (Agent B)'],
    'pelanggan_router' => ['B', 'done-readonly', 'Pemetaan pelanggan→router (Agent B). Agent A baca untuk POP/prorata'],
    'network_access_profiles' => ['B', 'done', 'Profil akses jaringan'],
    'network_access_assignments' => ['B', 'done', 'Assignment profil per langganan'],
    'network_policy_audits' => ['B', 'done', 'Audit perubahan policy jaringan'],
    'radius_sync_outbox' => ['B', 'done', 'Outbox sinkronisasi RADIUS'],
    'radius_sessions' => ['B', 'done', 'Sesi RADIUS'],
    'radius_accounting_samples' => ['B', 'done', 'Sample accounting (dedupe delta)'],
    'router_queue_samples' => ['B', 'done', 'Sampling queue/throughput router'],
    'customer_usage_daily' => ['B', 'done', 'Rollup pemakaian pelanggan'],
    'partner_usage_daily' => ['B', 'done', 'Rollup pemakaian mitra'],
    'mikrotik_logs' => ['B', 'done', 'Log integrasi MikroTik'],

    // Framework
    'migrations' => ['F', 'done', 'Riwayat migrasi'],
    'cache' => ['F', 'done', 'Cache store'],
    'cache_locks' => ['F', 'done', 'Cache lock'],
    'jobs' => ['F', 'done', 'Queue job'],
    'job_batches' => ['F', 'done', 'Batch job'],
    'failed_jobs' => ['F', 'done', 'Job gagal'],
];

$tables = DB::select("select table_name from information_schema.tables where table_schema = current_schema() order by table_name");
$rows = [];

foreach ($tables as $table) {
    $name = $table->table_name;
    [$owner, $status, $note] = $map[$name] ?? ['?', 'unknown', 'Belum terklasifikasi'];
    $rows[] = [
        'name' => $name,
        'rows' => DB::table($name)->count(),
        'cols' => count(Schema::getColumnListing($name)),
        'owner' => $owner,
        'status' => $status,
        'note' => $note,
    ];
}

$groups = [
    'A-done' => ['Agent A — Selesai (dipakai kode & berjalan)', '#16a34a'],
    'A-partial' => ['Agent A — Belum / belum terpakai', '#f59e0b'],
    'B' => ['Agent B — Di luar cakupan Agent A (tidak disentuh)', '#64748b'],
    'F' => ['Framework Laravel', '#94a3b8'],
];

$bucket = static function (array $row): string {
    return match ($row['owner']) {
        'A' => $row['status'] === 'done' ? 'A-done' : 'A-partial',
        'B' => 'B',
        default => 'F',
    };
};

$counts = ['A-done' => 0, 'A-partial' => 0, 'B' => 0, 'F' => 0];
foreach ($rows as $row) {
    $counts[$bucket($row)]++;
}

$statusLabel = [
    'done' => 'Selesai',
    'done-readonly' => 'Selesai (read-only)',
    'partial' => 'Belum',
    'unknown' => '?',
];

$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

ob_start();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cakupan Tabel Database — Agent A</title>
<style>
    :root { color-scheme: light; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 28px; font-family: ui-sans-serif, system-ui, "Segoe UI", Roboto, sans-serif; background: #f5f7fb; color: #0f172a; }
    h1 { font-size: 22px; margin: 0 0 6px; }
    p.sub { margin: 0 0 20px; color: #64748b; font-size: 13px; }
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 22px; }
    .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; }
    .card .label { font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: #64748b; font-weight: 600; }
    .card .value { font-size: 26px; font-weight: 700; margin-top: 4px; }
    h2 { font-size: 15px; margin: 26px 0 10px; display: flex; align-items: center; gap: 8px; }
    .dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
    .table-wrap { overflow-x: auto; border-radius: 10px; }
    table { width: 100%; min-width: 760px; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; font-size: 13px; }
    th, td { padding: 9px 12px; text-align: left; border-bottom: 1px solid #eef2f7; vertical-align: top; }
    th { background: #f8fafc; font-size: 11px; letter-spacing: .05em; text-transform: uppercase; color: #475569; }
    tr:last-child td { border-bottom: none; }
    td.num { text-align: right; font-variant-numeric: tabular-nums; }
    code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; background: #f1f5f9; padding: 1px 5px; border-radius: 4px; }
    .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
    .pill.done { background: #dcfce7; color: #166534; }
    .pill.readonly { background: #e0e7ff; color: #3730a3; }
    .pill.partial { background: #fef3c7; color: #92400e; }
    .pill.os { background: #e2e8f0; color: #334155; }
    .note { color: #475569; }
    footer { margin-top: 24px; font-size: 12px; color: #94a3b8; }
    @media (max-width: 900px) {
        thead { display: none; }
        table, tbody, tr, td { display: block; width: auto; }
        .table-wrap { overflow: visible; }
        table { min-width: 0; border: none; background: none; }
        tr { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 12px; margin-bottom: 10px; }
        td { border: none; padding: 3px 0; }
        td::before { content: attr(data-label); display: inline-block; min-width: 92px; color: #64748b; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; font-weight: 600; }
        td.num { text-align: left; }
    }
</style>
</head>
<body>
<h1>Cakupan Tabel Database</h1>
<p class="sub">DB <code><?= $e(DB::connection()->getDatabaseName()) ?></code> · <?= count($rows) ?> tabel · <?= $e(now()->translatedFormat('d F Y H:i')) ?> · hanya Agent A yang dinilai</p>

<div class="cards">
    <?php foreach ($groups as $key => [$label, $color]): ?>
        <div class="card">
            <div class="label"><?= $e($label) ?></div>
            <div class="value" style="color: <?= $e($color) ?>"><?= $counts[$key] ?> tabel</div>
        </div>
    <?php endforeach; ?>
</div>

<?php foreach ($groups as $key => [$label, $color]): ?>
    <h2><span class="dot" style="background: <?= $e($color) ?>"></span><?= $e($label) ?> — <?= $counts[$key] ?> tabel</h2>
    <?php if ($counts[$key] === 0): ?>
        <p class="sub" style="margin:0 0 6px">Tidak ada tabel pada kategori ini.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Tabel</th><th class="num">Baris</th><th class="num">Kolom</th><th>Pemilik</th><th>Status</th><th>Catatan</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): if ($bucket($row) !== $key) { continue; } ?>
            <tr>
                <td data-label="Tabel"><code><?= $e($row['name']) ?></code></td>
                <td class="num" data-label="Baris"><?= (int) $row['rows'] ?></td>
                <td class="num" data-label="Kolom"><?= (int) $row['cols'] ?></td>
                <td data-label="Pemilik"><?= $e($row['owner'] === 'A' ? 'Agent A' : ($row['owner'] === 'B' ? 'Agent B' : 'Framework')) ?></td>
                <td data-label="Status">
                    <?php $cls = $row['status'] === 'done' ? 'done' : ($row['status'] === 'done-readonly' ? 'readonly' : ($row['status'] === 'partial' ? 'partial' : 'os')); ?>
                    <span class="pill <?= $cls ?>"><?= $e($statusLabel[$row['status']] ?? $row['status']) ?></span>
                </td>
                <td class="note" data-label="Catatan"><?= $e($row['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<footer>Dibuat dari introspeksi langsung <code>information_schema</code> + peta pemakaian kode. Skema Agent B hanya dibaca, tidak diubah.</footer>
</body>
</html>
<?php
$html = ob_get_clean();
file_put_contents(__DIR__.'/db-coverage-report.html', $html);
echo "written: db-coverage-report.html (".strlen($html)." bytes)\n";
