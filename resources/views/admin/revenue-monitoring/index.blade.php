@extends('layouts.admin')

@section('title', 'Monitoring Pendapatan')

@php
    $summary = $summary ?? [];
    $period = $period ?? [];
    $from = request('from', $period['from'] ?? now('Asia/Jakarta')->startOfMonth()->toDateString());
    $until = request('until', $period['until'] ?? now('Asia/Jakarta')->toDateString());

    $selectedStatuses = request('statuses', []);
    $selectedMethods = request('methods', []);
    $selectedStatuses = is_array($selectedStatuses) ? $selectedStatuses : [];
    $selectedMethods = is_array($selectedMethods) ? $selectedMethods : [];

    $statusOptions = [
        'paid' => 'Lunas',
        'pending' => 'Menunggu Pembayaran',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];
    $methodOptions = ['qris' => 'QRIS', 'cash' => 'Cash'];

    $exportQuery = request()->query();
    $periodLabel = \Carbon\Carbon::parse($from)->locale('id')->translatedFormat('d M Y')
        . ' – ' . \Carbon\Carbon::parse($until)->locale('id')->translatedFormat('d M Y');

    $revenue = (float) ($summary['total_pendapatan'] ?? 0);
    $revenueExact = 'Rp ' . number_format($revenue, 0, ',', '.');
    $revenueDisplay = match (true) {
        $revenue >= 1000000000000 => 'Rp ' . number_format($revenue / 1000000000000, 1, ',', '.') . ' T',
        $revenue >= 1000000000 => 'Rp ' . number_format($revenue / 1000000000, 1, ',', '.') . ' M',
        $revenue >= 1000000 => 'Rp ' . number_format($revenue / 1000000, 1, ',', '.') . ' Jt',
        default => $revenueExact,
    };

    $cards = [
        ['label' => 'Total Transaksi', 'icon' => 'chart', 'value' => number_format($summary['total_transaksi'] ?? 0, 0, ',', '.')],
        ['label' => 'Total Tiket', 'icon' => 'ticket', 'value' => number_format($summary['total_tiket'] ?? 0, 0, ',', '.')],
        ['label' => 'Total Pendapatan', 'icon' => 'chart', 'value' => $revenueDisplay, 'full' => $revenueExact],
        ['label' => 'Transaksi Batal', 'icon' => 'chart', 'value' => number_format($summary['transaksi_batal'] ?? $summary['transaksi_dibatalkan'] ?? 0, 0, ',', '.')],
        ['label' => 'Belum Dibayar', 'icon' => 'chart', 'value' => number_format($summary['belum_dibayar'] ?? $summary['transaksi_belum_dibayar'] ?? $summary['transaksi_unpaid'] ?? 0, 0, ',', '.')],
    ];
@endphp

@push('styles')
<style>
    /* Scoped to Monitoring Pendapatan; other admin pages are unaffected. */
    .rm-page {
        --rm-green: #064631;
        --rm-ink: #173D30;
        --rm-muted: #74877B;
        --rm-border: #DCE5DE;
        --rm-soft: #E9F0EB;
        max-width: 1500px;
        margin-inline: auto;
        color: var(--rm-ink);
    }
    .rm-header {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: 14px; margin-bottom: 14px;
        padding-bottom: 12px; border-bottom: 1px solid #CDD9D0;
    }
    .rm-kicker {
        margin: 0 0 5px; font-size: 10px; font-weight: 700;
        letter-spacing: .15em; text-transform: uppercase; color: #668977;
    }
    .rm-header h1 { margin: 0; font-size: 23px; font-weight: 500; line-height: 1.3; }
    .rm-subtitle { margin: 7px 0 0; font-size: 11px; color: var(--rm-muted); }
    .rm-actions { display: flex; flex-wrap: wrap; gap: 7px; }
    .rm-btn {
        display: inline-flex; align-items: center; justify-content: center;
        min-height: 34px; padding: 7px 12px; border: 1px solid #315B46;
        background: white; color: #315B46; font-size: 11px; line-height: 1.3;
        font-weight: 600; white-space: nowrap; border-radius: 0; cursor: pointer;
        text-decoration: none; transition: background .15s ease, color .15s ease;
    }
    .rm-btn:hover { background: #EAF2EC; }
    .rm-btn-primary { background: var(--rm-green); border-color: var(--rm-green); color: white; }
    .rm-btn-primary:hover { background: #237052; }
    .rm-layout { display: grid; grid-template-columns: minmax(0,1fr); gap: 14px; align-items: start; }
    .rm-panel { background: #FFF; border: 1px solid var(--rm-border); border-radius: 0; box-shadow: none; min-width: 0; }
    .rm-filter { padding: 14px; }
    .rm-filter form { display: grid; gap: 12px; }
    .rm-filter-head {
        display: flex; align-items: center; justify-content: space-between;
        gap: 8px; padding-bottom: 10px; border-bottom: 1px solid #E2E9E4;
    }
    .rm-filter-head h2 { margin: 0; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
    .rm-reset { color: #315B46; font-size: 10px; font-weight: 500; text-decoration: none; cursor: pointer; }
    .rm-reset:hover { text-decoration: underline; }
    .rm-label { display: block; margin: 0 0 5px; font-weight: 600; font-size: 10px; color: #415C4D; }
    .rm-periods { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 4px; }
    .rm-periods button {
        border: 1px solid #DCE5DE; border-radius: 0; padding: 6px 3px;
        background: white; color: #415C4D; cursor: pointer; font-size: 10px; white-space: nowrap;
    }
    .rm-periods button:hover { background: var(--rm-soft); }
    .rm-periods button.active { background: var(--rm-green); border-color: var(--rm-green); color: white; }
    .rm-dates { display: grid; gap: 10px; }
    .rm-date {
        display: block; height: 34px; padding: 6px 8px; width: 100%; min-width: 0;
        border: 1px solid #D4DED7; border-radius: 0; background: #fff; color: #405A4D;
        font-size: 11px; box-sizing: border-box;
    }
    .rm-filter-section { border-top: 1px solid #E2E9E4; padding-top: 12px; }
    .rm-filter-section .rm-label { margin-bottom: 7px; }
    .rm-checklist { display: grid; gap: 6px; }
    .rm-check, .rm-all {
        display: flex; gap: 6px; align-items: center; color: #405A4D; font-size: 10.5px;
        line-height: 1.35; text-align: left; cursor: pointer;
    }
    .rm-all { border: 0; background: none; padding: 0; font: inherit; font-size: 10.5px; color: #405A4D; }
    .rm-check input, .rm-all-indicator { width: 13px; height: 13px; margin: 0; flex: 0 0 13px; accent-color: #315B46; }
    .rm-all-indicator {
        display: inline-grid; place-items: center; border: 1px solid #92A399;
        color: transparent; font-size: 10px; line-height: 1; background: white;
    }
    .rm-all[aria-pressed="true"] .rm-all-indicator { background: #315B46; border-color: #315B46; color: #fff; }
    .rm-apply { width: 100%; }
    .rm-page :is(button, input, a):focus-visible { outline: 2px solid #237052; outline-offset: 2px; }
    .rm-dashboard { min-width: 0; display: grid; gap: 12px; container: revenue-dashboard / inline-size; }
    .rm-cards { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 10px; }
    .rm-kpi {
        display: flex; flex-direction: column; justify-content: space-between;
        min-width: 0; min-height: 76px; padding: 11px 10px;
    }
    .rm-kpi-top { display:flex; gap: 6px; align-items:flex-start; justify-content:space-between; }
    .rm-kpi-label { margin: 0; font-size: 10px; line-height: 1.35; color: #74877B; }
    .rm-kpi-icon { flex-shrink: 0; display: grid; place-items: center; width: 25px; height: 25px; background: #E9F0EB; color: #315B46; }
    .rm-kpi-icon svg { width: 15px; height: 15px; }
    .rm-kpi-value { margin: 5px 0 0; font-size: 17px; font-weight: 700; line-height: 1.2; overflow-wrap: anywhere; color: #173D30; }
    .rm-charts { display: grid; grid-template-columns: minmax(0,1fr); gap: 12px; }
    .rm-chart { padding: 12px; }
    .rm-chart-head { display: flex; justify-content: space-between; flex-wrap: wrap; align-items: baseline; gap: 3px 8px; margin-bottom: 10px; }
    .rm-chart-head h2 { margin: 0; color: #173D30; font-size: 11px; font-weight: 700; }
    .rm-chart-period { color: #74877B; font-size: 9px; white-space: nowrap; }
    .rm-chart-note { margin: 0 0 6px; font-size: 9px; line-height: 1.35; color: #74877B; }
    .rm-chart-canvas { position: relative; height: 180px; width: 100%; min-width: 0; }
    .rm-chart-wide .rm-chart-canvas { height: 170px; }
    @media (min-width: 1120px) {
        .rm-layout { grid-template-columns: clamp(175px, 14vw, 230px) minmax(0,1fr); }
    }
    @container revenue-dashboard (min-width: 650px) {
        .rm-cards { grid-template-columns: repeat(5,minmax(0,1fr)); }
        .rm-charts { grid-template-columns: repeat(2,minmax(0,1fr)); }
    }
    @media (max-width: 480px) {
        .rm-header h1 { font-size: 20px; }
        .rm-kpi-value { font-size: 15px; }
        .rm-chart-period { white-space: normal; }
    }
</style>
@endpush

@section('content')
<div class="rm-page">
    <header class="rm-header">
        <div>
            <p class="rm-kicker">Administrasi Kebun Raya Mangrove</p>
            <h1>Monitoring Pendapatan</h1>
            <p class="rm-subtitle">Analisis pendapatan tiket dan statistik pengunjung.</p>
        </div>
        <div class="rm-actions">
            <a href="{{ route('admin.revenue-monitoring.export.excel', $exportQuery) }}" class="rm-btn">Export Excel</a>
            <a href="{{ route('admin.revenue-monitoring.export.pdf', $exportQuery) }}" class="rm-btn">Export PDF</a>
        </div>
    </header>

    <div class="rm-layout">
        {{-- Filter: retains the existing GET routes, input names and empty = all behaviour. --}}
        <aside class="rm-panel rm-filter">
            <form action="{{ route('admin.revenue-monitoring.index') }}" method="GET" id="revenue-filter-form">
                <div class="rm-filter-head">
                    <h2>Filter</h2>
                    <a href="{{ route('admin.revenue-monitoring.index') }}" class="rm-reset">Reset</a>
                </div>

                <div>
                    <p class="rm-label">Rentang Tanggal</p>
                    <div class="rm-periods">
                        <button type="button" data-period="day" class="period-button" aria-pressed="false">Hari</button>
                        <button type="button" data-period="week" class="period-button" aria-pressed="false">Minggu</button>
                        <button type="button" data-period="month" class="period-button" aria-pressed="false">Bulan</button>
                    </div>
                </div>

                <div class="rm-dates">
                    <div>
                        <label for="filter-from" class="rm-label">Dari</label>
                        <input type="date" name="from" id="filter-from" value="{{ $from }}" required class="rm-date">
                    </div>
                    <div>
                        <label for="filter-until" class="rm-label">Sampai</label>
                        <input type="date" name="until" id="filter-until" value="{{ $until }}" required class="rm-date">
                    </div>
                </div>

                <div class="rm-filter-section">
                    <p class="rm-label">Status Pembayaran</p>
                    <div class="rm-checklist">
                        <button type="button" id="select-all-status" class="rm-all" aria-pressed="{{ empty($selectedStatuses) ? 'true' : 'false' }}">
                            <span class="rm-all-indicator" aria-hidden="true">✓</span> Semua
                        </button>
                        @foreach ($statusOptions as $value => $label)
                            <label class="rm-check">
                                <input type="checkbox" name="statuses[]" value="{{ $value }}" @checked(in_array($value, $selectedStatuses)) class="status-checkbox">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="rm-filter-section">
                    <p class="rm-label">Metode Pembayaran</p>
                    <div class="rm-checklist">
                        <button type="button" id="select-all-methods" class="rm-all" aria-pressed="{{ empty($selectedMethods) ? 'true' : 'false' }}">
                            <span class="rm-all-indicator" aria-hidden="true">✓</span> Semua
                        </button>
                        @foreach ($methodOptions as $value => $label)
                            <label class="rm-check">
                                <input type="checkbox" name="methods[]" value="{{ $value }}" @checked(in_array($value, $selectedMethods)) class="method-checkbox">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="rm-btn rm-btn-primary rm-apply">Terapkan Filter</button>
            </form>
        </aside>

        <section class="rm-dashboard">
            <div class="rm-cards">
                @foreach ($cards as $card)
                    <article class="rm-panel rm-kpi">
                        <div class="rm-kpi-top">
                            <p class="rm-kpi-label">{{ $card['label'] }}</p>
                            <div class="rm-kpi-icon"><x-admin-icon :name="$card['icon']" /></div>
                        </div>
                        <p class="rm-kpi-value" @if(isset($card['full'])) title="{{ $card['full'] }}" aria-label="{{ $card['full'] }}" @endif>{{ $card['value'] }}</p>
                    </article>
                @endforeach
            </div>

            <div class="rm-charts">
                <article class="rm-panel rm-chart">
                    <div class="rm-chart-head">
                        <h2>Tren Pendapatan</h2>
                        <span class="rm-chart-period">{{ $periodLabel }}</span>
                    </div>
                    <div class="rm-chart-canvas">
                        <canvas id="revenueTrendChart" role="img" aria-label="Grafik tren pendapatan tiket menurut tanggal pembayaran"></canvas>
                    </div>
                </article>

                <article class="rm-panel rm-chart">
                    <div class="rm-chart-head">
                        <h2>Perbandingan Metode Pembayaran</h2>
                        <span class="rm-chart-period">{{ $periodLabel }}</span>
                    </div>
                    <div class="rm-chart-canvas">
                        <canvas id="paymentMethodChart" role="img" aria-label="Perbandingan pendapatan Cash dan QRIS"></canvas>
                    </div>
                </article>
            </div>

            <article class="rm-panel rm-chart rm-chart-wide">
                <div class="rm-chart-head">
                    <h2>Statistik Pengunjung &amp; Pendapatan</h2>
                    <span class="rm-chart-period">{{ $periodLabel }}</span>
                </div>
                <p class="rm-chart-note">Pengunjung berdasarkan tanggal kunjungan; pendapatan berdasarkan tanggal pembayaran.</p>
                <div class="rm-chart-canvas">
                    <canvas id="visitorRevenueChart" role="img" aria-label="Grafik jumlah pengunjung dan pendapatan dengan dua sumbu"></canvas>
                </div>
            </article>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('revenue-filter-form');
    const fromInput = document.getElementById('filter-from');
    const untilInput = document.getElementById('filter-until');
    const jakartaNow = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
    const formatDate = date => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    function preset(period) {
        const start = new Date(jakartaNow);
        if (period === 'week') {
            start.setDate(start.getDate() - ((start.getDay() + 6) % 7));
        } else if (period === 'month') {
            start.setDate(1);
        }
        return [formatDate(start), formatDate(jakartaNow)];
    }

    const periodButtons = Array.from(document.querySelectorAll('.period-button'));
    function refreshPeriod(preferred) {
        const matched = [preferred, 'day', 'week', 'month']
            .filter(Boolean)
            .find(period => {
                const [from, until] = preset(period);
                return fromInput.value === from && untilInput.value === until;
            });
        periodButtons.forEach(button => {
            const active = button.dataset.period === matched;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }

    periodButtons.forEach(button => {
        button.addEventListener('click', () => {
            [fromInput.value, untilInput.value] = preset(button.dataset.period);
            refreshPeriod(button.dataset.period);
        });
    });
    fromInput.addEventListener('change', () => refreshPeriod());
    untilInput.addEventListener('change', () => refreshPeriod());
    refreshPeriod();

    function bindAll(buttonId, selector) {
        const button = document.getElementById(buttonId);
        const inputs = Array.from(document.querySelectorAll(selector));
        const refresh = () => button.setAttribute('aria-pressed', String(inputs.every(input => !input.checked)));
        button.addEventListener('click', () => {
            inputs.forEach(input => { input.checked = false; });
            refresh();
        });
        inputs.forEach(input => input.addEventListener('change', refresh));
        refresh();
    }

    bindAll('select-all-status', '.status-checkbox');
    bindAll('select-all-methods', '.method-checkbox');

    form.addEventListener('submit', event => {
        if (fromInput.value > untilInput.value) {
            event.preventDefault();
            alert('Tanggal awal tidak boleh melebihi tanggal akhir.');
        }
    });

    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.rm-chart-canvas').forEach(container => {
            const message = document.createElement('p');
            message.className = 'rm-chart-note';
            message.textContent = 'Grafik tidak dapat dimuat. Coba muat ulang halaman.';
            container.replaceChildren(message);
        });
        return;
    }

    const rupiah = value => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
    const compactRupiah = value => {
        const n = Number(value);
        if (Math.abs(n) >= 1000000000) return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n / 1000000000) + ' M';
        if (Math.abs(n) >= 1000000) return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n / 1000000) + ' jt';
        if (Math.abs(n) >= 1000) return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n / 1000) + ' rb';
        return rupiah(n);
    };
    const dateFormat = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', timeZone: 'Asia/Jakarta' });
    const shortDate = date => dateFormat.format(new Date(date + 'T00:00:00+07:00'));
    const dailyRevenue = @json($daily_revenue ?? []);
    const paymentMethods = @json($payment_methods ?? []);
    const dailyVisitors = @json($daily_visitors ?? []);

    const revenueLabels = dailyRevenue.map(item => item.date);
    const revenueValues = dailyRevenue.map(item => Number(item.revenue || 0));
    const visitorMap = new Map(dailyVisitors.map(item => [item.date, Number(item.visitors || 0)]));
    const visitorValues = revenueLabels.map(date => visitorMap.get(date) || 0);
    const tooltipDate = items => items.length ? items[0].label : '';

    const gridColor = '#E9EEEA';
    const tickColor = '#74877B';
    const tickFont = { size: 9, family: 'Plus Jakarta Sans, sans-serif' };
    const baseOptions = () => ({
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        layout: { padding: { top: 4, right: 2, bottom: 0, left: 0 } },
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: context => rupiah(context.raw) } }
        }
    });
    const dailyX = () => ({
        grid: { display: false },
        border: { display: false },
        ticks: {
            autoSkip: true,
            maxTicksLimit: 6,
            maxRotation: 0,
            minRotation: 0,
            color: tickColor,
            font: tickFont,
            callback(value) {
                const date = this.getLabelForValue(value);
                return shortDate(date);
            }
        }
    });
    const moneyAxis = (position = 'left', drawGrid = true) => ({
        position,
        beginAtZero: true,
        border: { display: false },
        grid: { color: gridColor, drawOnChartArea: drawGrid },
        ticks: { maxTicksLimit: 4, color: tickColor, font: tickFont, callback: compactRupiah }
    });

    new Chart(document.getElementById('revenueTrendChart'), {
        type: 'line',
        data: {
            labels: revenueLabels,
            datasets: [{
                label: 'Pendapatan',
                data: revenueValues,
                borderColor: '#315B46',
                backgroundColor: 'rgba(104, 151, 125, .19)',
                fill: 'origin',
                tension: 0,
                borderWidth: 1.6,
                pointRadius: 0,
                pointHoverRadius: 4
            }]
        },
        options: {
            ...baseOptions(),
            interaction: { mode: 'index', intersect: false },
            scales: { x: dailyX(), y: moneyAxis() }
        }
    });

    const methodLabels = Object.keys(paymentMethods).map(key => key.toUpperCase());
    const methodValues = Object.values(paymentMethods).map(item => Number(item.pendapatan || 0));
    new Chart(document.getElementById('paymentMethodChart'), {
        type: 'bar',
        data: {
            labels: methodLabels,
            datasets: [{
                label: 'Pendapatan',
                data: methodValues,
                backgroundColor: methodLabels.map(label => label === 'CASH' ? '#6D9D83' : '#A9C4B5'),
                borderRadius: 0,
                maxBarThickness: 58,
                categoryPercentage: .72,
                barPercentage: .8
            }]
        },
        options: {
            ...baseOptions(),
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { color: tickColor, font: tickFont } },
                y: moneyAxis()
            }
        }
    });

    new Chart(document.getElementById('visitorRevenueChart'), {
        type: 'line',
        data: {
            labels: revenueLabels,
            datasets: [
                {
                    label: 'Pengunjung',
                    data: visitorValues,
                    borderColor: '#6D9D83',
                    backgroundColor: 'rgba(109, 157, 131, .08)',
                    borderDash: [5, 3],
                    yAxisID: 'y',
                    tension: 0,
                    borderWidth: 1.6,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    fill: false
                },
                {
                    label: 'Pendapatan',
                    data: revenueValues,
                    borderColor: '#315B46',
                    backgroundColor: 'rgba(104, 151, 125, .17)',
                    yAxisID: 'y1',
                    tension: 0,
                    borderWidth: 1.6,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    fill: 'origin'
                }
            ]
        },
        options: {
            ...baseOptions(),
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: true, position: 'top', align: 'start', labels: { boxWidth: 14, boxHeight: 6, padding: 10, color: tickColor, font: tickFont } },
                tooltip: { callbacks: {
                    title: tooltipDate,
                    label: context => context.dataset.label === 'Pendapatan' ? rupiah(context.raw) : 'Pengunjung: ' + context.raw + ' orang'
                }}
            },
            scales: {
                x: dailyX(),
                y: {
                    position: 'left', beginAtZero: true, border: { display: false },
                    grid: { color: gridColor },
                    ticks: { precision: 0, maxTicksLimit: 4, color: tickColor, font: tickFont }
                },
                y1: moneyAxis('right', false)
            }
        }
    });
});
</script>
@endpush
