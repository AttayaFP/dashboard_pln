<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Analisis Gangguan PLN 2026 | {{ $kpi['total_gangguan_fmt'] }} Laporan</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root {
            --pln-blue: #003B7A;
            --pln-blue-2: #005BBB;
            --pln-yellow: #FFD100;
            --pln-light: #EBF4FF;
            --pln-bg: #f1f5f9;
        }

        body {
            background: var(--pln-bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1e293b;
        }

        .navbar-pln {
            background: linear-gradient(135deg, var(--pln-blue) 0%, var(--pln-blue-2) 100%);
            box-shadow: 0 2px 14px rgba(0, 59, 122, .3);
        }
        .navbar-pln .navbar-brand { color: var(--pln-yellow) !important; font-weight: 700; font-size: 1.12rem; }
        .navbar-pln .nav-subtitle { color: rgba(255, 255, 255, .8); font-size: .78rem; }
        .navbar-pln code { color: #FFD100; background: rgba(255, 255, 255, .14); padding: 1px 6px; border-radius: 4px; }

        .filter-bar {
            background: #fff;
            border-bottom: 3px solid var(--pln-yellow);
            box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
            z-index: 1020;
        }
        .filter-bar .form-select, .filter-bar .btn { font-size: .82rem; }

        .kpi-card {
            background: #fff;
            border-radius: 14px;
            border-left: 5px solid var(--pln-blue);
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15, 23, 42, .09); }
        .kpi-card.green { border-left-color: #16a34a; }
        .kpi-card.red { border-left-color: #dc2626; }
        .kpi-card.yellow { border-left-color: #eab308; }
        .kpi-card.purple { border-left-color: #7c3aed; }
        .kpi-card.cyan { border-left-color: #0891b2; }
        .kpi-value { font-size: 1.65rem; font-weight: 800; line-height: 1.15; color: var(--pln-blue); }
        .kpi-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; font-weight: 600; }
        .kpi-sub { font-size: .74rem; color: #475569; margin-top: .25rem; }
        .kpi-icon { font-size: 1.8rem; opacity: .16; }

        .nav-pills-pln .nav-link {
            color: #334155;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: .86rem;
            font-weight: 600;
            padding: .55rem 1rem;
            margin-right: .45rem;
            margin-bottom: .4rem;
            transition: all .15s;
        }
        .nav-pills-pln .nav-link:hover { border-color: var(--pln-blue); color: var(--pln-blue); }
        .nav-pills-pln .nav-link.active {
            background: var(--pln-blue);
            border-color: var(--pln-blue);
            color: #fff;
            box-shadow: 0 3px 10px rgba(0, 59, 122, .25);
        }

        .chart-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        }
        .chart-card .card-title {
            font-size: .88rem;
            font-weight: 700;
            color: var(--pln-blue);
            border-bottom: 2px solid var(--pln-light);
            padding-bottom: .5rem;
            margin-bottom: .75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chart-card .card-subtitle-badge {
            font-size: .7rem;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: .15rem .5rem;
            border-radius: 999px;
        }
        .chart-wrapper { position: relative; }
        .chart-loading {
            position: absolute; inset: 0;
            display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, .86);
            border-radius: 10px;
            z-index: 10;
        }

        .heatmap-table { font-size: .72rem; border-collapse: separate; border-spacing: 2px; width: 100%; }
        .heatmap-table th { font-weight: 600; color: #475569; text-align: center; padding: 3px 2px; }
        .heatmap-table td.day-col { font-weight: 700; color: #1e293b; text-align: left; padding-right: 8px; white-space: nowrap; }
        .heatmap-cell {
            text-align: center;
            border-radius: 4px;
            padding: 5px 2px;
            font-weight: 600;
            font-size: .68rem;
            min-width: 28px;
        }

        .table-sm-custom th { font-size: .76rem; text-transform: uppercase; letter-spacing: .03em; color: #475569; background: #f8fafc; }
        .table-sm-custom td { font-size: .8rem; vertical-align: middle; }

        footer {
            background: var(--pln-blue);
            color: rgba(255, 255, 255, .75);
            font-size: .8rem;
        }

        @media (max-width: 576px) {
            .kpi-value { font-size: 1.35rem; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-pln py-2">
    <div class="container-fluid px-4">
        <div>
            <span class="navbar-brand mb-0">
                <i class="bi bi-lightning-charge-fill me-2"></i>
                Dashboard Analisis Gangguan PLN
            </span>
            <div class="nav-subtitle">
                Rekapitulasi Gangguan Individu 2026 &bull; Database: <code>rekapitulasi_gangguan_individu_2026</code>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('gangguan.upload') }}" class="btn btn-sm btn-light fw-semibold text-primary">
                <i class="bi bi-file-earmark-excel-fill me-1"></i>Upload Excel
            </a>
            <a href="#" id="btnExportHeader" class="btn btn-sm btn-warning fw-semibold">
                <i class="bi bi-download me-1"></i>Export CSV
            </a>
            <div class="text-white-50 small d-none d-lg-block ms-2">
                <i class="bi bi-clock me-1"></i>
                <span id="live-clock"></span>
            </div>
        </div>
    </div>
</nav>

<div class="filter-bar py-2 px-4 sticky-top">
    <div class="container-fluid px-0">
        <div class="row g-2 align-items-center">
            <div class="col-auto">
                <span class="fw-bold text-muted small"><i class="bi bi-funnel-fill me-1"></i>Filter:</span>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <select id="filterPosko" class="form-select form-select-sm">
                    <option value="">Semua POSKO/ULP</option>
                    @foreach($poskoList as $p)
                        <option value="{{ $p }}" {{ ($filters['posko'] ?? '') === $p ? 'selected' : '' }}>
                            {{ str_replace('POSKO ULP ', '', $p) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <select id="filterBulan" class="form-select form-select-sm">
                    <option value="">Semua Periode</option>
                    @foreach($bulanList as $b)
                        <option value="{{ $b['value'] }}" {{ ($filters['bulan'] ?? '') === $b['value'] ? 'selected' : '' }}>
                            {{ $b['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach($statusList as $st)
                        <option value="{{ $st }}" {{ ($filters['status'] ?? '') === $st ? 'selected' : '' }}>
                            {{ $st }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <select id="filterJenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis Gangguan</option>
                    @foreach($jenisList as $j)
                        <option value="{{ $j }}" {{ ($filters['jenis'] ?? '') === $j ? 'selected' : '' }}>
                            {{ $j }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <select id="filterSumber" class="form-select form-select-sm">
                    <option value="">Semua Sumber Lapor</option>
                    @foreach($sumberList as $sm)
                        <option value="{{ $sm }}" {{ ($filters['sumber'] ?? '') === $sm ? 'selected' : '' }}>
                            {{ $sm }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <select id="filterDispatch" class="form-select form-select-sm">
                    <option value="">Semua Dispatch</option>
                    @foreach($dispatchList as $dp)
                        <option value="{{ $dp }}" {{ ($filters['dispatch'] ?? '') === $dp ? 'selected' : '' }}>
                            {{ $dp }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button id="btnReset" class="btn btn-sm btn-outline-secondary" type="button">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
            </div>
        </div>
    </div>
</div>

<main class="container-fluid px-4 py-4">

    @if(session('import_summary'))
        @php $imp = session('import_summary'); @endphp
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-2"></i>Data Excel berhasil diproses dan dashboard telah diperbarui!</div>
            <div class="small">
                Mode: <strong>{{ $imp['mode'] === 'replace' ? 'Ganti Seluruh Data' : 'Tambah & Perbarui (Upsert)' }}</strong> &bull;
                Baris dibaca: <strong>{{ number_format($imp['total_read'], 0, ',', '.') }}</strong> &bull;
                Disimpan/diperbarui: <strong>{{ number_format($imp['imported'], 0, ',', '.') }}</strong> &bull;
                "Pelanggan" dikonversi: <strong>{{ number_format($imp['remapped_pelanggan'], 0, ',', '.') }}</strong> &bull;
                "Dibatalkan" dilewati: <strong>{{ number_format($imp['skipped_cancelled'], 0, ',', '.') }}</strong>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KPI CARDS --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100 d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">Total Gangguan</div>
                    <div class="kpi-value" id="kpiTotal">{{ $kpi['total_gangguan_fmt'] }}</div>
                    <div class="kpi-sub"><span id="kpiPosko">{{ $kpi['total_posko'] }}</span> POSKO aktif</div>
                </div>
                <i class="bi bi-clipboard-data-fill kpi-icon text-primary"></i>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card green p-3 h-100 d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">Selesai Individu</div>
                    <div class="kpi-value text-success" id="kpiSelesai">{{ $kpi['selesai_individu_fmt'] }}</div>
                    <div class="kpi-sub"><span id="kpiSelesaiPct">{{ $kpi['selesai_individu_pct'] }}%</span> dari total</div>
                </div>
                <i class="bi bi-check-circle-fill kpi-icon text-success"></i>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card p-3 h-100 d-flex justify-content-between align-items-center" style="border-left-color:#005BBB;">
                <div>
                    <div class="kpi-label">Meluas / Sistem</div>
                    <div class="kpi-value" style="color:#005BBB;" id="kpiMarking">{{ $kpi['selesai_marking_fmt'] }}</div>
                    <div class="kpi-sub"><span id="kpiMarkingPct">{{ $kpi['selesai_marking_pct'] }}%</span> &bull; Meluas: <span id="kpiMeluas">{{ $kpi['meluas_fmt'] }}</span></div>
                </div>
                <i class="bi bi-diagram-3-fill kpi-icon text-primary"></i>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card yellow p-3 h-100 d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">Avg Response</div>
                    <div class="kpi-value" style="color:#a16207" id="kpiResponse">{{ $kpi['avg_response'] }} <small class="fs-6 fw-semibold">mnt</small></div>
                    <div class="kpi-sub">SLA ≤60m: <strong id="kpiSlaResp">{{ $kpi['sla_resp_pct'] }}%</strong></div>
                </div>
                <i class="bi bi-stopwatch-fill kpi-icon text-warning"></i>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card purple p-3 h-100 d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">Avg Recovery</div>
                    <div class="kpi-value" style="color:#6d28d9" id="kpiRecovery">{{ $kpi['avg_recovery'] }} <small class="fs-6 fw-semibold">mnt</small></div>
                    <div class="kpi-sub">SLA ≤180m: <strong id="kpiSlaRec">{{ $kpi['sla_rec_pct'] }}%</strong></div>
                </div>
                <i class="bi bi-clock-history kpi-icon text-primary"></i>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card cyan p-3 h-100 d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">Penugasan &amp; Jalan</div>
                    <div class="kpi-value" style="color:#0e7490" id="kpiRegu">{{ $kpi['avg_penugasan'] }} / {{ $kpi['avg_perjalanan'] }}</div>
                    <div class="kpi-sub">Rata-rata menit regu</div>
                </div>
                <i class="bi bi-truck kpi-icon text-info"></i>
            </div>
        </div>
    </div>

    {{-- NAVIGATION TABS --}}
    <ul class="nav nav-pills nav-pills-pln mb-3" id="dashboardTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#pane-overview" data-tab="overview" type="button">
                <i class="bi bi-grid-1x2-fill me-1"></i>Ringkasan &amp; Tren
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-performance" data-tab="performance" type="button">
                <i class="bi bi-speedometer2 me-1"></i>Kinerja Regu, SLA &amp; Jarak
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-temporal" data-tab="temporal" type="button">
                <i class="bi bi-calendar-week me-1"></i>Pola Waktu &amp; Heatmap
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-marking" data-tab="marking" type="button">
                <i class="bi bi-diagram-3-fill me-1"></i>Marking &amp; Pemadaman
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-explorer" data-tab="explorer" type="button">
                <i class="bi bi-table me-1"></i>Eksplorasi Data
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- ═══ TAB 1: OVERVIEW ═══ --}}
        <div class="tab-pane fade show active" id="pane-overview">
            <div class="row g-3 mb-3">
                <div class="col-lg-6">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-bar-chart-fill me-2"></i>Total Gangguan per POSKO/ULP</span>
                            <span class="card-subtitle-badge">Stacked Status</span>
                        </div>
                        <div class="chart-wrapper" style="height:310px">
                            <div class="chart-loading" id="loading-posko"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartPosko"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-graph-up-arrow me-2"></i>Tren Bulanan Gangguan &amp; Response Time</span>
                            <span class="card-subtitle-badge">Jan–Okt 2026</span>
                        </div>
                        <div class="chart-wrapper" style="height:310px">
                            <div class="chart-loading" id="loading-tren"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartTren"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-lg-4">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-pie-chart-fill me-2"></i>Komposisi Status Penyelesaian</span></div>
                        <div class="chart-wrapper" style="height:270px">
                            <div class="chart-loading" id="loading-status"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartStatus"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-telephone-fill me-2"></i>Sumber Lapor Pelanggan</span></div>
                        <div class="chart-wrapper" style="height:270px">
                            <div class="chart-loading" id="loading-sumber"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartSumber"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-tools me-2"></i>Top 10 Jenis Gangguan</span>
                            <span class="card-subtitle-badge">Data Selesai</span>
                        </div>
                        <div class="chart-wrapper" style="height:270px">
                            <div class="chart-loading" id="loading-jenis"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartJenis"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-exclamation-diamond-fill me-2"></i>Top 10 Penyebab Gangguan</span>
                        </div>
                        <div class="chart-wrapper" style="height:280px">
                            <div class="chart-loading" id="loading-penyebab"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartPenyebab"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-wrench-adjustable-circle-fill me-2"></i>Top 10 Tindakan Lapangan</span>
                        </div>
                        <div class="chart-wrapper" style="height:280px">
                            <div class="chart-loading" id="loading-tindakan"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartTindakan"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB 2: PERFORMANCE & DISTANCE ═══ --}}
        <div class="tab-pane fade" id="pane-performance">
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-stopwatch me-2"></i>Rata-rata 4 Tahap Durasi per POSKO (Menit)</span>
                            <span class="card-subtitle-badge">Penugasan · Perjalanan · Response · Recovery</span>
                        </div>
                        <div class="chart-wrapper" style="height:320px">
                            <div class="chart-loading" id="loading-rr"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartRR"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-award-fill me-2"></i>Kepatuhan SLA per POSKO (%)</span>
                            <span class="card-subtitle-badge">Resp ≤60m &amp; Rec ≤180m</span>
                        </div>
                        <div class="chart-wrapper" style="height:320px">
                            <div class="chart-loading" id="loading-sla"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartSla"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-lg-4">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-bar-chart-steps me-2"></i>Distribusi Response Time</span></div>
                        <div class="chart-wrapper" style="height:250px">
                            <div class="chart-loading" id="loading-dist-resp"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartDistResp"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-send-fill me-2"></i>Metode Dispatch &amp; Rata-rata Durasi</span></div>
                        <div class="chart-wrapper" style="height:190px">
                            <div class="chart-loading" id="loading-dispatch"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartDispatch"></canvas>
                        </div>
                        <div id="dispatchSummary" class="mt-2 small text-muted"></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-person-badge-fill me-2"></i>Diselesaikan Oleh</span></div>
                        <div class="chart-wrapper" style="height:250px">
                            <div class="chart-loading" id="loading-penyelesai"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartPenyelesai"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-5">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-geo-alt-fill me-2"></i>Distribusi Jarak Closing</span>
                            <span class="card-subtitle-badge">Deteksi Anomali &gt;50 km</span>
                        </div>
                        <div class="chart-wrapper" style="height:260px">
                            <div class="chart-loading" id="loading-jarak-bucket"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartJarakBucket"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-pin-map-fill me-2"></i>Rata-rata Jarak Closing Wajar (≤50 km) &amp; Anomali GPS per POSKO</span>
                        </div>
                        <div class="chart-wrapper" style="height:260px">
                            <div class="chart-loading" id="loading-jarak-posko"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartJarakPosko"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB 3: TEMPORAL & HEATMAP ═══ --}}
        <div class="tab-pane fade" id="pane-temporal">
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-clock-fill me-2"></i>Pola Gangguan &amp; Response Time per Jam Lapor</span>
                            <span class="card-subtitle-badge">00:00 – 23:00</span>
                        </div>
                        <div class="chart-wrapper" style="height:280px">
                            <div class="chart-loading" id="loading-jam"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartJam"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-calendar3 me-2"></i>Pola Gangguan per Hari</span>
                            <span class="card-subtitle-badge">Senin – Minggu</span>
                        </div>
                        <div class="chart-wrapper" style="height:280px">
                            <div class="chart-loading" id="loading-hari"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartHari"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-12">
                    <div class="chart-card p-3">
                        <div class="card-title">
                            <span><i class="bi bi-activity me-2"></i>Tren Volume Laporan Harian</span>
                            <span class="card-subtitle-badge">Total vs Pemadaman Meluas/Sistem</span>
                        </div>
                        <div class="chart-wrapper" style="height:260px">
                            <div class="chart-loading" id="loading-harian"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartHarian"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12">
                    <div class="chart-card p-3">
                        <div class="card-title">
                            <span><i class="bi bi-grid-3x3-gap-fill me-2"></i>Heatmap Intensitas Gangguan (Hari &times; Jam)</span>
                            <span class="card-subtitle-badge">Semakin gelap = semakin padat laporan</span>
                        </div>
                        <div class="position-relative table-responsive">
                            <div class="chart-loading" id="loading-heatmap"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <div id="heatmapContainer"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB 4: MARKING & OUTAGES ═══ --}}
        <div class="tab-pane fade" id="pane-marking">
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-percent me-2"></i>Rasio Selesai Individu vs Marking Meluas/Sistem per POSKO (%)</span>
                        </div>
                        <div class="chart-wrapper" style="height:290px">
                            <div class="chart-loading" id="loading-rasio-posko"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartRasioPosko"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title">
                            <span><i class="bi bi-tags-fill me-2"></i>Metode Marking (Manual vs Automarking)</span>
                        </div>
                        <div class="chart-wrapper" style="height:200px">
                            <div class="chart-loading" id="loading-marking"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartMarking"></canvas>
                        </div>
                        <div id="markingBreakdown" class="mt-2 table-responsive" style="max-height:110px;overflow:auto;"></div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-lg-6">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-broadcast-pin me-2"></i>Sebaran Pemadaman Meluas &amp; Sistem per POSKO</span></div>
                        <div class="chart-wrapper" style="height:290px">
                            <div class="chart-loading" id="loading-marking-posko"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartMarkingPosko"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="chart-card p-3 h-100">
                        <div class="card-title"><span><i class="bi bi-graph-up me-2"></i>Tren Bulanan Metode Marking</span></div>
                        <div class="chart-wrapper" style="height:290px">
                            <div class="chart-loading" id="loading-tren-marking"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <canvas id="chartTrenMarking"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12">
                    <div class="chart-card p-3">
                        <div class="card-title">
                            <span><i class="bi bi-link-45deg me-2"></i>Top 15 Referensi Marking Induk (Cascade Gangguan)</span>
                            <span class="card-subtitle-badge">Klik kode referensi untuk melihat tiket terkait di Eksplorasi Data</span>
                        </div>
                        <div class="position-relative table-responsive">
                            <div class="chart-loading" id="loading-ref-marking"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                            <table class="table table-hover table-sm table-sm-custom mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Referensi Marking</th>
                                        <th>Jumlah Laporan Anak</th>
                                        <th>POSKO</th>
                                        <th>Status</th>
                                        <th>Metode Marking</th>
                                        <th>Waktu Pertama</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyRefMarking"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB 5: DATA EXPLORER ═══ --}}
        <div class="tab-pane fade" id="pane-explorer">
            <div class="chart-card p-3">
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" id="explorerSearch" class="form-control" placeholder="Cari No Lapor, IDPEL, Nama, Alamat, Keterangan, atau Ref Marking...">
                            <button class="btn btn-primary" id="btnSearchExplorer" type="button">Cari</button>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <select id="explorerSort" class="form-select form-select-sm">
                            <option value="tgl_jam_lapor|desc">Terbaru</option>
                            <option value="tgl_jam_lapor|asc">Terlama</option>
                            <option value="jarak_closing_m|desc">Jarak Terjauh</option>
                            <option value="posko|asc">Posko (A-Z)</option>
                            <option value="status|asc">Status (A-Z)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select id="explorerPerPage" class="form-select form-select-sm">
                            <option value="20" selected>20 baris</option>
                            <option value="50">50 baris</option>
                            <option value="100">100 baris</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-md-end">
                        <button class="btn btn-sm btn-success" id="btnExportExplorer" type="button">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV Filter Ini
                        </button>
                    </div>
                </div>

                <div class="position-relative table-responsive">
                    <div class="chart-loading" id="loading-explorer" style="display:none"><div class="spinner-border text-primary spinner-border-sm"></div></div>
                    <table class="table table-hover table-sm table-sm-custom align-middle">
                        <thead>
                            <tr>
                                <th>No Lapor</th>
                                <th>Waktu Lapor</th>
                                <th>POSKO</th>
                                <th>Sumber</th>
                                <th>Status</th>
                                <th>Jenis / Penyebab</th>
                                <th>Resp / Rec (mnt)</th>
                                <th>Jarak (m)</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyExplorer"></tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 gap-2">
                    <div class="small text-muted" id="explorerInfo">-</div>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary" id="btnPrevPage" type="button"><i class="bi bi-chevron-left"></i> Prev</button>
                        <span class="btn btn-outline-secondary disabled" id="pageIndicator">1 / 1</span>
                        <button class="btn btn-outline-secondary" id="btnNextPage" type="button">Next <i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

{{-- DETAIL MODAL (28 KOLOM LENGKAP) --}}
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--pln-blue);color:#fff;">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-file-text-fill me-2 text-warning"></i>Detail Laporan Gangguan: <span id="modalNoLapor">-</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalDetailBody">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
            </div>
        </div>
    </div>
</div>

<footer class="text-center py-3 mt-4">
    Dashboard Analisis Gangguan PLN &bull; Rekapitulasi Gangguan Individu 2026 &bull; {{ $kpi['total_gangguan_fmt'] }} Records Aktif
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>
Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
Chart.defaults.font.size = 11;

const PLN_COLORS = [
    '#003B7A', '#005BBB', '#0072DE', '#38BDF8',
    '#FFD100', '#F59E0B', '#EA580C', '#DC2626',
    '#16A34A', '#0D9488', '#7C3AED', '#DB2777',
];

const API_KPI = "{{ route('data.kpi', [], false) }}";
const API_CHART = "{{ route('data.chart', [], false) }}";
const API_RECORDS = "{{ route('data.records', [], false) }}";
const API_DETAIL_BASE = "/data/records";
const EXPORT_URL = "{{ route('export.csv', [], false) }}";
const EXPORT_CHUNK_URL = "{{ route('data.export_chunk', [], false) }}";
let isExporting = false;

const charts = {};
const loadedTabs = { overview: false, performance: false, temporal: false, marking: false, explorer: false };
let activeTab = 'overview';
let explorerPage = 1;
let detailModalInstance = null;

function escapeHtml(val) {
    if (val === null || val === undefined) return '';
    return String(val)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function fmtNum(n) {
    return Number(n || 0).toLocaleString('id-ID');
}

function getFilters() {
    return {
        posko: document.getElementById('filterPosko').value,
        bulan: document.getElementById('filterBulan').value,
        status: document.getElementById('filterStatus').value,
        jenis: document.getElementById('filterJenis').value,
        sumber: document.getElementById('filterSumber').value,
        dispatch: document.getElementById('filterDispatch').value,
    };
}

function buildParams(extra = {}) {
    const f = getFilters();
    const p = new URLSearchParams();
    Object.entries({ ...f, ...extra }).forEach(([k, v]) => {
        if (v !== '' && v !== null && v !== undefined) p.set(k, v);
    });
    return p;
}

async function fetchChart(type) {
    const res = await fetch(`${API_CHART}?${buildParams({ type })}`);
    if (!res.ok) throw new Error(`HTTP ${res.status} (${type})`);
    return res.json();
}

function showLoading(id, visible = true) {
    const el = document.getElementById('loading-' + id);
    if (el) el.style.display = visible ? 'flex' : 'none';
}

function makeChart(key, canvasId, config) {
    if (charts[key]) charts[key].destroy();
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    charts[key] = new Chart(ctx, config);
}

async function refreshKpi() {
    try {
        const res = await fetch(`${API_KPI}?${buildParams()}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const k = await res.json();
        document.getElementById('kpiTotal').textContent = k.total_gangguan_fmt;
        document.getElementById('kpiPosko').textContent = k.total_posko;
        document.getElementById('kpiSelesai').textContent = k.selesai_individu_fmt;
        document.getElementById('kpiSelesaiPct').textContent = `${k.selesai_individu_pct}%`;
        document.getElementById('kpiMarking').textContent = k.selesai_marking_fmt;
        document.getElementById('kpiMarkingPct').textContent = `${k.selesai_marking_pct}%`;
        document.getElementById('kpiMeluas').textContent = k.meluas_fmt;
        document.getElementById('kpiResponse').innerHTML = `${k.avg_response} <small class="fs-6 fw-semibold">mnt</small>`;
        document.getElementById('kpiSlaResp').textContent = `${k.sla_resp_pct}%`;
        document.getElementById('kpiRecovery').innerHTML = `${k.avg_recovery} <small class="fs-6 fw-semibold">mnt</small>`;
        document.getElementById('kpiSlaRec').textContent = `${k.sla_rec_pct}%`;
        document.getElementById('kpiRegu').textContent = `${k.avg_penugasan} / ${k.avg_perjalanan}`;
    } catch (err) {
        console.error('Gagal memuat KPI:', err);
    }
}

/* ─── TAB 1: OVERVIEW ─── */
async function loadOverview() {
    ['posko', 'tren', 'status', 'sumber', 'jenis', 'penyebab', 'tindakan'].forEach(id => showLoading(id, true));

    await Promise.all([
        fetchChart('gangguan_per_posko').then(d => {
            showLoading('posko', false);
            makeChart('posko', 'chartPosko', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Selesai Individu', data: d.selesai, backgroundColor: '#16A34A', borderRadius: 3 },
                        { label: 'Meluas / Sistem / Terencana', data: d.meluas, backgroundColor: '#005BBB', borderRadius: 3 },
                    ]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: {
                        x: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' } },
                        y: { stacked: true, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }),
        fetchChart('tren_bulanan').then(d => {
            showLoading('tren', false);
            makeChart('tren', 'chartTren', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Selesai Individu', data: d.selesai, backgroundColor: '#16A34A', stack: 'vol', borderRadius: 3, yAxisID: 'y' },
                        { label: 'Meluas / Sistem', data: d.meluas, backgroundColor: '#005BBB', stack: 'vol', borderRadius: 3, yAxisID: 'y' },
                        {
                            type: 'line', label: 'Avg Response (mnt)', data: d.response,
                            borderColor: '#FFD100', backgroundColor: '#FFD100', borderWidth: 2.5,
                            tension: 0.35, pointRadius: 3, yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: {
                        x: { stacked: true },
                        y: { stacked: true, beginAtZero: true, title: { display: true, text: 'Jumlah Laporan' }, grid: { color: '#f1f5f9' } },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Menit' } }
                    }
                }
            });
        }),
        fetchChart('komposisi_status').then(d => {
            showLoading('status', false);
            makeChart('status', 'chartStatus', {
                type: 'doughnut',
                data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: ['#16A34A', '#005BBB', '#F59E0B', '#7C3AED', '#06B6D4', '#10B981'], borderWidth: 2 }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 9 }, padding: 6 } } }
                }
            });
        }),
        fetchChart('sumber_lapor').then(d => {
            showLoading('sumber', false);
            makeChart('sumber', 'chartSumber', {
                type: 'pie',
                data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: PLN_COLORS, borderWidth: 2 }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 9 }, padding: 5 } } }
                }
            });
        }),
        fetchChart('jenis_gangguan').then(d => {
            showLoading('jenis', false);
            const labelsWithCode = d.labels.map((lbl, idx) => d.kodes[idx] ? `${lbl} (${d.kodes[idx]})` : lbl);
            makeChart('jenis', 'chartJenis', {
                type: 'bar',
                data: { labels: labelsWithCode, datasets: [{ label: 'Jumlah', data: d.values, backgroundColor: '#005BBB', borderRadius: 4 }] },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, grid: { color: '#f1f5f9' } }, y: { ticks: { font: { size: 9 } } } }
                }
            });
        }),
        fetchChart('penyebab').then(d => {
            showLoading('penyebab', false);
            makeChart('penyebab', 'chartPenyebab', {
                type: 'bar',
                data: { labels: d.labels, datasets: [{ label: 'Jumlah', data: d.values, backgroundColor: '#F59E0B', borderRadius: 4 }] },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, grid: { color: '#f1f5f9' } }, y: { ticks: { font: { size: 9 } } } }
                }
            });
        }),
        fetchChart('tindakan').then(d => {
            showLoading('tindakan', false);
            makeChart('tindakan', 'chartTindakan', {
                type: 'bar',
                data: { labels: d.labels, datasets: [{ label: 'Jumlah', data: d.values, backgroundColor: '#16A34A', borderRadius: 4 }] },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, grid: { color: '#f1f5f9' } }, y: { ticks: { font: { size: 9 } } } }
                }
            });
        }),
    ]);

    loadedTabs.overview = true;
}

/* ─── TAB 2: PERFORMANCE & DISTANCE ─── */
async function loadPerformance() {
    ['rr', 'sla', 'dist-resp', 'dispatch', 'penyelesai', 'jarak-bucket', 'jarak-posko'].forEach(id => showLoading(id, true));

    await Promise.all([
        fetchChart('response_recovery').then(d => {
            showLoading('rr', false);
            makeChart('rr', 'chartRR', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Penugasan Regu', data: d.penugasan, backgroundColor: '#38BDF8', borderRadius: 3 },
                        { label: 'Perjalanan Regu', data: d.perjalanan, backgroundColor: '#F59E0B', borderRadius: 3 },
                        { label: 'Response Time', data: d.response, backgroundColor: '#005BBB', borderRadius: 3 },
                        { label: 'Recovery Time', data: d.recovery, backgroundColor: '#003B7A', borderRadius: 3 },
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: { x: { ticks: { font: { size: 9 } } }, y: { beginAtZero: true, title: { display: true, text: 'Menit' }, grid: { color: '#f1f5f9' } } }
                }
            });
        }),
        fetchChart('sla_per_posko').then(d => {
            showLoading('sla', false);
            makeChart('sla', 'chartSla', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'SLA Response ≤60m (%)', data: d.sla_response, backgroundColor: '#16A34A', borderRadius: 3 },
                        { label: 'SLA Recovery ≤180m (%)', data: d.sla_recovery, backgroundColor: '#005BBB', borderRadius: 3 },
                    ]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: { x: { min: 0, max: 100, title: { display: true, text: '%' } }, y: { ticks: { font: { size: 9 } } } }
                }
            });
        }),
        fetchChart('distribusi_response').then(d => {
            showLoading('dist-resp', false);
            makeChart('distResp', 'chartDistResp', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [{ label: 'Jumlah Tiket', data: d.values, backgroundColor: ['#16A34A', '#22C55E', '#FFD100', '#F97316', '#DC2626'], borderRadius: 5 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } } }
                }
            });
        }),
        fetchChart('dispatch_vs_penyelesai').then(d => {
            showLoading('dispatch', false);
            showLoading('penyelesai', false);

            makeChart('dispatch', 'chartDispatch', {
                type: 'doughnut',
                data: { labels: d.dispatch.labels, datasets: [{ data: d.dispatch.values, backgroundColor: ['#003B7A', '#FFD100'], borderWidth: 2 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
            });

            const summaryHtml = d.dispatch.labels.map((lbl, i) =>
                `<div><strong>${escapeHtml(lbl)}</strong>: ${fmtNum(d.dispatch.values[i])} tiket &bull; Resp ${d.dispatch.avg_resp[i]}m / Rec ${d.dispatch.avg_rec[i]}m</div>`
            ).join('');
            document.getElementById('dispatchSummary').innerHTML = summaryHtml;

            makeChart('penyelesai', 'chartPenyelesai', {
                type: 'doughnut',
                data: { labels: d.penyelesai.labels, datasets: [{ data: d.penyelesai.values, backgroundColor: ['#005BBB', '#16A34A', '#94A3B8'], borderWidth: 2 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
            });
        }),
        fetchChart('jarak_closing').then(d => {
            showLoading('jarak-bucket', false);
            showLoading('jarak-posko', false);

            makeChart('jarakBucket', 'chartJarakBucket', {
                type: 'bar',
                data: {
                    labels: d.buckets.labels,
                    datasets: [{ label: 'Jumlah Tiket', data: d.buckets.values, backgroundColor: ['#16A34A', '#005BBB', '#38BDF8', '#F59E0B', '#DC2626'], borderRadius: 5 }]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, grid: { color: '#f1f5f9' } }, y: { ticks: { font: { size: 9 } } } }
                }
            });

            makeChart('jarakPosko', 'chartJarakPosko', {
                type: 'bar',
                data: {
                    labels: d.per_posko.labels,
                    datasets: [
                        { label: 'Avg Jarak ≤50km (km)', data: d.per_posko.avg_km, backgroundColor: '#005BBB', borderRadius: 4, yAxisID: 'y' },
                        { type: 'line', label: 'Anomali >50km (tiket)', data: d.per_posko.anomali_cnt, borderColor: '#DC2626', backgroundColor: '#DC2626', borderWidth: 2, yAxisID: 'y1' }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: {
                        x: { ticks: { font: { size: 9 } } },
                        y: { beginAtZero: true, title: { display: true, text: 'km' }, grid: { color: '#f1f5f9' } },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Anomali' } }
                    }
                }
            });
        }),
    ]);

    loadedTabs.performance = true;
}

/* ─── TAB 3: TEMPORAL & HEATMAP ─── */
async function loadTemporal() {
    ['jam', 'hari', 'harian', 'heatmap'].forEach(id => showLoading(id, true));

    await Promise.all([
        fetchChart('pola_jam').then(d => {
            showLoading('jam', false);
            makeChart('jam', 'chartJam', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Jumlah Laporan', data: d.total, backgroundColor: 'rgba(0, 91, 187, .8)', borderRadius: 3, yAxisID: 'y' },
                        { type: 'line', label: 'Avg Response (mnt)', data: d.avg_resp, borderColor: '#F59E0B', backgroundColor: '#F59E0B', tension: 0.35, pointRadius: 2.5, yAxisID: 'y1' }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: {
                        x: { ticks: { font: { size: 9 } } },
                        y: { beginAtZero: true, title: { display: true, text: 'Laporan' }, grid: { color: '#f1f5f9' } },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Menit' } }
                    }
                }
            });
        }),
        fetchChart('pola_hari').then(d => {
            showLoading('hari', false);
            makeChart('hari', 'chartHari', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Total Laporan', data: d.total, backgroundColor: '#003B7A', borderRadius: 4 },
                        { label: 'Selesai Individu', data: d.selesai, backgroundColor: '#16A34A', borderRadius: 4 },
                        { label: 'Meluas / Sistem', data: d.meluas, backgroundColor: '#F59E0B', borderRadius: 4 },
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } } }
                }
            });
        }),
        fetchChart('tren_harian').then(d => {
            showLoading('harian', false);
            makeChart('harian', 'chartHarian', {
                type: 'line',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Total Harian', data: d.total, borderColor: '#003B7A', backgroundColor: 'rgba(0,59,122,.08)', fill: true, pointRadius: 0, borderWidth: 1.8, tension: 0.2 },
                        { label: 'Meluas / Sistem', data: d.meluas, borderColor: '#F59E0B', backgroundColor: 'transparent', pointRadius: 0, borderWidth: 1.5, tension: 0.2 },
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: {
                        x: { ticks: { maxTicksLimit: 16, font: { size: 9 } } },
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' } }
                    }
                }
            });
        }),
        fetchChart('heatmap_jam_hari').then(d => {
            showLoading('heatmap', false);
            const max = d.max || 1;
            let html = '<table class="heatmap-table"><thead><tr><th>Hari</th>';
            for (let h = 0; h < 24; h++) {
                html += `<th>${String(h).padStart(2, '0')}</th>`;
            }
            html += '</tr></thead><tbody>';
            d.matrix.forEach(row => {
                html += `<tr><td class="day-col">${escapeHtml(row.day)}</td>`;
                row.hours.forEach((val, h) => {
                    const ratio = val / max;
                    const alpha = val === 0 ? 0.04 : (0.1 + ratio * 0.85);
                    const textColor = ratio > 0.55 ? '#fff' : '#0f172a';
                    html += `<td class="heatmap-cell" style="background:rgba(0, 59, 122, ${alpha.toFixed(2)});color:${textColor}" title="${escapeHtml(row.day)} ${String(h).padStart(2, '0')}:00 → ${fmtNum(val)} laporan">${val}</td>`;
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            document.getElementById('heatmapContainer').innerHTML = html;
        }),
    ]);

    loadedTabs.temporal = true;
}

/* ─── TAB 4: MARKING & OUTAGES ─── */
async function loadMarking() {
    ['rasio-posko', 'marking', 'marking-posko', 'tren-marking', 'ref-marking'].forEach(id => showLoading(id, true));

    await Promise.all([
        fetchChart('rasio_posko').then(d => {
            showLoading('rasio-posko', false);
            makeChart('rasioPosko', 'chartRasioPosko', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Selesai Individu (%)', data: d.selesai_pct, backgroundColor: '#16A34A' },
                        { label: 'Marking Meluas/Sistem (%)', data: d.marking_pct, backgroundColor: '#005BBB' },
                    ]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: { x: { stacked: true, max: 100, title: { display: true, text: '%' } }, y: { stacked: true, ticks: { font: { size: 9 } } } }
                }
            });
        }),
        fetchChart('marking_overview').then(d => {
            showLoading('marking', false);
            makeChart('marking', 'chartMarking', {
                type: 'doughnut',
                data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: ['#005BBB', '#FFD100', '#94A3B8'], borderWidth: 2 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
            });
            if (!d.breakdown.length) {
                document.getElementById('markingBreakdown').innerHTML = '<div class="text-muted small py-2 text-center">Tidak ada data marking pada filter ini.</div>';
                return;
            }
            let tbl = '<table class="table table-sm table-sm-custom mb-0"><thead><tr><th>Keterangan</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>';
            d.breakdown.forEach(r => {
                tbl += `<tr><td>${escapeHtml(r.keterangan_marking)}</td><td>${escapeHtml(r.status)}</td><td class="text-end fw-semibold">${fmtNum(r.total)}</td></tr>`;
            });
            tbl += '</tbody></table>';
            document.getElementById('markingBreakdown').innerHTML = tbl;
        }),
        fetchChart('marking_per_posko').then(d => {
            showLoading('marking-posko', false);
            makeChart('markingPosko', 'chartMarkingPosko', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Pemadaman Meluas', data: d.meluas, backgroundColor: '#005BBB', borderRadius: 3 },
                        { label: 'Gangguan Sistem', data: d.sistem, backgroundColor: '#F59E0B', borderRadius: 3 },
                        { label: 'Pemadaman Terencana', data: d.terencana, backgroundColor: '#7C3AED', borderRadius: 3 },
                    ]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: { x: { stacked: true, beginAtZero: true }, y: { stacked: true, ticks: { font: { size: 9 } } } }
                }
            });
        }),
        fetchChart('tren_marking_bulanan').then(d => {
            showLoading('tren-marking', false);
            makeChart('trenMarking', 'chartTrenMarking', {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Manual Marking', data: d.manual_marking, backgroundColor: '#005BBB', borderRadius: 3 },
                        { label: 'Automarking', data: d.automarking, backgroundColor: '#FFD100', borderRadius: 3 },
                        { label: 'Tanpa Keterangan', data: d.tanpa_ket, backgroundColor: '#94A3B8', borderRadius: 3 },
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 10 } } } },
                    scales: { x: { stacked: true, ticks: { font: { size: 9 } } }, y: { stacked: true, beginAtZero: true } }
                }
            });
        }),
        fetchChart('top_referensi_marking').then(d => {
            showLoading('ref-marking', false);
            const tbody = document.getElementById('tbodyRefMarking');
            if (!d.items.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-3">Tidak ada data referensi marking pada filter ini.</td></tr>';
                return;
            }
            tbody.innerHTML = d.items.map((item, idx) => `
                <tr>
                    <td>${idx + 1}</td>
                    <td><code class="fw-bold">${escapeHtml(item.referensi_marking)}</code></td>
                    <td><span class="badge bg-primary">${fmtNum(item.total_anak)} tiket</span></td>
                    <td>${escapeHtml(item.posko)}</td>
                    <td><span class="badge bg-info text-dark">${escapeHtml(item.status)}</span></td>
                    <td>${escapeHtml(item.keterangan_marking)}</td>
                    <td>${escapeHtml(item.rentang)}</td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-jump-ref" data-ref="${escapeHtml(item.referensi_marking)}">
                            <i class="bi bi-search"></i> Cek
                        </button>
                    </td>
                </tr>
            `).join('');

            tbody.querySelectorAll('.btn-jump-ref').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('explorerSearch').value = btn.dataset.ref;
                    explorerPage = 1;
                    loadedTabs.explorer = false;
                    const tabBtn = document.querySelector('[data-tab="explorer"]');
                    bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                });
            });
        }),
    ]);

    loadedTabs.marking = true;
}

/* ─── TAB 5: DATA EXPLORER ─── */
function statusBadge(st) {
    if (!st) return '<span class="badge bg-secondary">-</span>';
    if (st === 'Selesai') return `<span class="badge bg-success">${escapeHtml(st)}</span>`;
    if (st === 'Dibatalkan') return `<span class="badge bg-danger">${escapeHtml(st)}</span>`;
    if (st.startsWith('Selesai(')) return `<span class="badge bg-primary">${escapeHtml(st)}</span>`;
    return `<span class="badge bg-warning text-dark">${escapeHtml(st)}</span>`;
}

async function loadExplorer() {
    showLoading('explorer', true);
    try {
        const search = document.getElementById('explorerSearch').value.trim();
        const perPage = document.getElementById('explorerPerPage').value;
        const [sortBy, sortDir] = document.getElementById('explorerSort').value.split('|');

        const params = buildParams({
            search,
            per_page: perPage,
            page: explorerPage,
            sort_by: sortBy,
            sort_dir: sortDir,
        });

        const res = await fetch(`${API_RECORDS}?${params}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const payload = await res.json();

        const tbody = document.getElementById('tbodyExplorer');
        if (!payload.data.length) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data ditemukan.</td></tr>';
        } else {
            tbody.innerHTML = payload.data.map(r => `
                <tr>
                    <td><code>${escapeHtml(r.no_lapor)}</code></td>
                    <td class="text-nowrap">${escapeHtml((r.tgl_jam_lapor || '-').replace('T', ' ').slice(0, 19))}</td>
                    <td>${escapeHtml(r.posko_short)}</td>
                    <td>${escapeHtml(r.sumber_lapor || '-')}</td>
                    <td>${statusBadge(r.status)}</td>
                    <td>
                        <div class="fw-semibold">${escapeHtml(r.jenis_gangguan || r.referensi_marking || '-')}</div>
                        <div class="text-muted" style="font-size:.72rem">${escapeHtml(r.penyebab || r.keterangan_marking || '')}</div>
                    </td>
                    <td>${r.response_menit !== null ? `${r.response_menit} / ${r.recovery_menit ?? '-'} m` : '-'}</td>
                    <td>${r.jarak_closing_m !== null ? fmtNum(r.jarak_closing_m) : '-'}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-detail" data-no="${r.no}">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
            `).join('');

            tbody.querySelectorAll('.btn-detail').forEach(btn => {
                btn.addEventListener('click', () => openDetail(btn.dataset.no));
            });
        }

        const start = payload.total === 0 ? 0 : ((payload.current_page - 1) * payload.per_page) + 1;
        const end = Math.min(payload.total, payload.current_page * payload.per_page);
        document.getElementById('explorerInfo').textContent = `Menampilkan ${fmtNum(start)}–${fmtNum(end)} dari ${fmtNum(payload.total)} laporan`;
        document.getElementById('pageIndicator').textContent = `${payload.current_page} / ${payload.last_page}`;
        document.getElementById('btnPrevPage').disabled = payload.current_page <= 1;
        document.getElementById('btnNextPage').disabled = payload.current_page >= payload.last_page;

        loadedTabs.explorer = true;
    } catch (err) {
        console.error('Gagal memuat eksplorasi data:', err);
        document.getElementById('tbodyExplorer').innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data. Silakan coba lagi.</td></tr>';
    } finally {
        showLoading('explorer', false);
    }
}

async function openDetail(no) {
    if (!detailModalInstance) {
        detailModalInstance = new bootstrap.Modal(document.getElementById('detailModal'));
    }
    document.getElementById('modalNoLapor').textContent = `#${no}`;
    document.getElementById('modalDetailBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    detailModalInstance.show();

    const res = await fetch(`${API_DETAIL_BASE}/${no}`);
    const d = await res.json();
    document.getElementById('modalNoLapor').textContent = d.no_lapor || `#${no}`;

    const fields = [
        ['No Urut', d.no],
        ['No Lapor', d.no_lapor],
        ['POSKO', d.posko],
        ['Status', d.status],
        ['Waktu Lapor', d.tgl_jam_lapor],
        ['Waktu Datang', d.tgl_jam_datang],
        ['Waktu Nyala', d.tgl_jam_nyala],
        ['Durasi Response Time', d.durasi_response_time],
        ['Durasi Recovery Time', d.durasi_recovery_time],
        ['Durasi Penugasan Regu', d.durasi_penugasan_regu],
        ['Durasi Perjalanan Regu', d.durasi_perjalanan_regu],
        ['Jarak Closing (m)', d.jarak_closing_m !== null ? fmtNum(d.jarak_closing_m) + ' m' : '-'],
        ['Dispatch Oleh', d.dispatch_oleh],
        ['Diselesaikan Oleh', d.diselesaikan_oleh],
        ['Sumber Lapor', d.sumber_lapor],
        ['IDPEL / No Meter', d.idpel_no_meter],
        ['Nama Pelapor', d.nama_pelapor],
        ['No Telp Pelapor', d.no_telp_pelapor],
        ['Alamat Pelapor', d.alamat_pelapor],
        ['Keterangan Pelapor', d.keterangan_pelapor],
        ['Kode Gangguan', d.kode_gangguan],
        ['Jenis Gangguan', d.jenis_gangguan],
        ['Penyebab', d.penyebab],
        ['Tindakan', d.tindakan],
        ['Referensi Marking', d.referensi_marking],
        ['Keterangan Marking', d.keterangan_marking],
        ['Batal Oleh', d.batal_oleh],
        ['Keterangan Batal', d.keterangan_batal],
    ];

    document.getElementById('modalDetailBody').innerHTML = `
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <tbody>
                    ${fields.map(([label, val]) => `
                        <tr>
                            <th class="bg-light text-nowrap" style="width:32%;font-size:.8rem">${escapeHtml(label)}</th>
                            <td style="font-size:.82rem;white-space:pre-wrap">${escapeHtml(val ?? '-')}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

async function activateTab(tabName) {
    activeTab = tabName;
    if (loadedTabs[tabName]) return;
    try {
        if (tabName === 'overview') await loadOverview();
        else if (tabName === 'performance') await loadPerformance();
        else if (tabName === 'temporal') await loadTemporal();
        else if (tabName === 'marking') await loadMarking();
        else if (tabName === 'explorer') await loadExplorer();
    } catch (err) {
        console.error(`Gagal memuat tab ${tabName}:`, err);
        document.querySelectorAll('.chart-loading').forEach(el => { el.style.display = 'none'; });
    }
}

function triggerFilterRefresh() {
    Object.keys(loadedTabs).forEach(k => { loadedTabs[k] = false; });
    explorerPage = 1;

    const params = buildParams();
    const qs = params.toString();
    history.replaceState(null, '', qs ? `?${qs}` : window.location.pathname);

    refreshKpi();
    activateTab(activeTab);
}

async function triggerExport() {
    if (isExporting) return;
    isExporting = true;

    const btnHeader = document.getElementById('btnExportHeader');
    const btnExplorer = document.getElementById('btnExportExplorer');
    const origHeaderHtml = btnHeader ? btnHeader.innerHTML : '';
    const origExplorerHtml = btnExplorer ? btnExplorer.innerHTML : '';

    const setExportProgress = (label) => {
        const html = `<span class="spinner-border spinner-border-sm me-1"></span>${label}`;
        if (btnHeader) {
            btnHeader.innerHTML = html;
            btnHeader.classList.add('disabled');
        }
        if (btnExplorer) {
            btnExplorer.innerHTML = html;
            btnExplorer.disabled = true;
        }
    };

    try {
        const search = document.getElementById('explorerSearch')?.value.trim() || '';
        const chunks = [];
        let after = 0;
        let hasMore = true;
        let totalRows = 0;

        setExportProgress('Menyiapkan CSV...');

        while (hasMore) {
            const params = buildParams({ search, after, limit: 3500 });
            const res = await fetch(`${EXPORT_CHUNK_URL}?${params}`);
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const text = await res.text();
            if (text) chunks.push(text);

            totalRows += Number(res.headers.get('X-Chunk-Count') || 0);
            hasMore = res.headers.get('X-Has-More') === '1';
            const nextAfter = Number(res.headers.get('X-Next-After') || 0);

            setExportProgress(`Mengunduh (${fmtNum(totalRows)} baris)...`);

            if (hasMore && nextAfter <= after) break;
            after = nextAfter;
        }

        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const stamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
        const filename = `rekapitulasi_gangguan_2026_${stamp}.csv`;

        const blob = new Blob(chunks, { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (err) {
        console.error('Gagal mengekspor CSV:', err);
        alert('Gagal mengekspor CSV: ' + (err.message || 'Terjadi kesalahan.'));
    } finally {
        if (btnHeader) {
            btnHeader.innerHTML = origHeaderHtml;
            btnHeader.classList.remove('disabled');
        }
        if (btnExplorer) {
            btnExplorer.innerHTML = origExplorerHtml;
            btnExplorer.disabled = false;
        }
        isExporting = false;
    }
}

['filterPosko', 'filterBulan', 'filterStatus', 'filterJenis', 'filterSumber', 'filterDispatch'].forEach(id => {
    document.getElementById(id).addEventListener('change', triggerFilterRefresh);
});

document.getElementById('btnReset').addEventListener('click', () => {
    ['filterPosko', 'filterBulan', 'filterStatus', 'filterJenis', 'filterSumber', 'filterDispatch'].forEach(id => {
        document.getElementById(id).value = '';
    });
    document.getElementById('explorerSearch').value = '';
    triggerFilterRefresh();
});

document.querySelectorAll('#dashboardTabs [data-bs-toggle="pill"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', e => {
        activateTab(e.target.dataset.tab);
    });
});

document.getElementById('btnSearchExplorer').addEventListener('click', () => { explorerPage = 1; loadExplorer(); });
document.getElementById('explorerSearch').addEventListener('keydown', e => {
    if (e.key === 'Enter') { explorerPage = 1; loadExplorer(); }
});
document.getElementById('explorerSort').addEventListener('change', () => { explorerPage = 1; loadExplorer(); });
document.getElementById('explorerPerPage').addEventListener('change', () => { explorerPage = 1; loadExplorer(); });
document.getElementById('btnPrevPage').addEventListener('click', () => { if (explorerPage > 1) { explorerPage--; loadExplorer(); } });
document.getElementById('btnNextPage').addEventListener('click', () => { explorerPage++; loadExplorer(); });
document.getElementById('btnExportHeader').addEventListener('click', e => { e.preventDefault(); triggerExport(); });
document.getElementById('btnExportExplorer').addEventListener('click', triggerExport);

function updateClock() {
    document.getElementById('live-clock').textContent =
        new Date().toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' });
}
updateClock();
setInterval(updateClock, 60000);

document.addEventListener('DOMContentLoaded', () => {
    const hashTab = (window.location.hash || '').replace('#tab=', '');
    const validTabs = ['overview', 'performance', 'temporal', 'marking', 'explorer'];
    if (validTabs.includes(hashTab) && hashTab !== 'overview') {
        const btn = document.querySelector(`#dashboardTabs [data-tab="${hashTab}"]`);
        if (btn) {
            bootstrap.Tab.getOrCreateInstance(btn).show();
            return;
        }
    }
    activateTab('overview');
});
</script>
</body>
</html>
