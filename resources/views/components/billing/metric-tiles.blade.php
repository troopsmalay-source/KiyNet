@php
    // Pseudo-status klik tile → filter tabel Daftar Invoice (server-side).
    $tileLinks = [
        'piutang' => route('admin.billing.index', ['status' => 'piutang']),
        'bulan_ini' => route('admin.billing.index', ['status' => 'bulan_ini']),
        'lunas' => route('admin.billing.index', ['status' => 'lunas']),
        'overdue' => route('admin.billing.index', ['status' => 'overdue']),
        'pending' => route('admin.billing.index', ['status' => 'pending']),
    ];
@endphp
<section class="cst-card bill-metrics-card">
    <div class="bill-metrics">
    <a href="{{ $tileLinks['piutang'] }}" class="bill-metric bill-metric--default bill-metric--link" title="Lihat semua piutang aktif">
        <div class="bill-metric-label"><i class="bi bi-cash-stack me-1"></i>Piutang Aktif</div>
        <div class="bill-metric-value">Rp {{ number_format($stats['piutang_total'], 0, ',', '.') }}</div>
        <div class="bill-metric-sub">{{ $stats['piutang_count'] }} invoice belum lunas</div>
    </a>
    <a href="{{ $tileLinks['bulan_ini'] }}" class="bill-metric bill-metric--info bill-metric--link" title="Lihat invoice terbit bulan ini">
        <div class="bill-metric-label"><i class="bi bi-file-earmark-text me-1"></i>Terbit Bulan Ini</div>
        <div class="bill-metric-value">{{ $stats['month_count'] }} lembar</div>
        <div class="bill-metric-sub">Rp {{ number_format($stats['month_total'], 0, ',', '.') }}</div>
    </a>
    <a href="{{ $tileLinks['lunas'] }}" class="bill-metric bill-metric--ok bill-metric--link" title="Lihat invoice lunas">
        <div class="bill-metric-label"><i class="bi bi-check2-circle me-1"></i>Lunas</div>
        <div class="bill-metric-value bill-metric-value--ok">{{ $stats['paid_ratio'] }}%</div>
        <div class="bill-metric-sub">Rp {{ number_format($stats['paid_total'], 0, ',', '.') }}</div>
    </a>
    <a href="{{ $tileLinks['overdue'] }}" class="bill-metric bill-metric--danger bill-metric--link" title="Lihat invoice overdue">
        <div class="bill-metric-label"><i class="bi bi-exclamation-triangle me-1"></i>Overdue</div>
        <div class="bill-metric-value bill-metric-value--danger">{{ $stats['overdue_count'] }}</div>
        <div class="bill-metric-sub">Rp {{ number_format($stats['overdue_total'], 0, ',', '.') }}</div>
    </a>
    <a href="{{ $tileLinks['pending'] }}" class="bill-metric bill-metric--warn bill-metric--link" title="Lihat invoice pending">
        <div class="bill-metric-label"><i class="bi bi-hourglass-split me-1"></i>Pending</div>
        <div class="bill-metric-value bill-metric-value--warn">{{ $stats['pending_count'] }}</div>
        <div class="bill-metric-sub">Rp {{ number_format($stats['pending_total'], 0, ',', '.') }}</div>
    </a>
    </div>
</section>
