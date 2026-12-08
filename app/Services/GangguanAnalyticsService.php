<?php

namespace App\Services;

use App\Models\Gangguan;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Analytics and query service for rekapitulasi_gangguan_individu_2026.
 */
class GangguanAnalyticsService
{
    public const TABLE = 'rekapitulasi_gangguan_individu_2026';

    private const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    private const BULAN_PANJANG = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const NAMA_HARI = [1 => 'Minggu', 2 => 'Senin', 3 => 'Selasa', 4 => 'Rabu', 5 => 'Kamis', 6 => 'Jumat', 7 => 'Sabtu'];

    /**
     * Retrieve dropdown options for the dashboard filter bar (cached).
     */
    public function getFilterOptions(): array
    {
        return Cache::remember('gangguan_filter_options_v1', 600, function () {
            $poskoList = DB::table(self::TABLE)
                ->select('posko')
                ->whereNotNull('posko')
                ->distinct()
                ->orderBy('posko')
                ->pluck('posko')
                ->all();

            $bulanList = DB::table(self::TABLE)
                ->selectRaw("YEAR(tgl_jam_lapor) as tahun, MONTH(tgl_jam_lapor) as bulan")
                ->whereNotNull('tgl_jam_lapor')
                ->groupBy('tahun', 'bulan')
                ->orderBy('tahun')
                ->orderBy('bulan')
                ->get()
                ->map(fn ($r) => [
                    'value' => $r->tahun . '-' . str_pad((string) $r->bulan, 2, '0', STR_PAD_LEFT),
                    'label' => (self::BULAN_PANJANG[(int) $r->bulan] ?? $r->bulan) . ' ' . $r->tahun,
                ])
                ->all();

            $statusList = DB::table(self::TABLE)
                ->select('status', DB::raw('COUNT(*) as cnt'))
                ->whereNotNull('status')
                ->where('status', '<>', 'Dibatalkan')
                ->groupBy('status')
                ->orderByDesc('cnt')
                ->pluck('status')
                ->all();

            $jenisList = DB::table(self::TABLE)
                ->select('jenis_gangguan', DB::raw('COUNT(*) as cnt'))
                ->whereNotNull('jenis_gangguan')
                ->where('jenis_gangguan', '<>', 'Pelanggan')
                ->groupBy('jenis_gangguan')
                ->orderByDesc('cnt')
                ->pluck('jenis_gangguan')
                ->all();

            $sumberList = DB::table(self::TABLE)
                ->select('sumber_lapor', DB::raw('COUNT(*) as cnt'))
                ->whereNotNull('sumber_lapor')
                ->groupBy('sumber_lapor')
                ->orderByDesc('cnt')
                ->pluck('sumber_lapor')
                ->all();

            $dispatchList = DB::table(self::TABLE)
                ->select('dispatch_oleh')
                ->whereNotNull('dispatch_oleh')
                ->distinct()
                ->orderBy('dispatch_oleh')
                ->pluck('dispatch_oleh')
                ->all();

            return compact('poskoList', 'bulanList', 'statusList', 'jenisList', 'sumberList', 'dispatchList');
        });
    }

    /**
     * Build base query applying active dashboard filters.
     */
    public function baseQuery(array $filters, string $search = ''): Builder
    {
        $q = DB::table(self::TABLE)
            ->where(function (Builder $sub) {
                $sub->whereNull('status')->orWhere('status', '<>', 'Dibatalkan');
            });

        if (! empty($filters['posko'])) {
            $q->where('posko', $filters['posko']);
        }

        if (! empty($filters['bulan']) && preg_match('/^(\d{4})-(\d{2})$/', $filters['bulan'], $m)
            && checkdate((int) $m[2], 1, (int) $m[1])) {
            $start = Carbon::createFromDate((int) $m[1], (int) $m[2], 1)->startOfMonth();
            $end = (clone $start)->addMonth();
            $q->where('tgl_jam_lapor', '>=', $start->format('Y-m-d H:i:s'))
              ->where('tgl_jam_lapor', '<', $end->format('Y-m-d H:i:s'));
        }

        if (! empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }

        if (! empty($filters['jenis'])) {
            $q->where('jenis_gangguan', $filters['jenis']);
        }

        if (! empty($filters['sumber'])) {
            $q->where('sumber_lapor', $filters['sumber']);
        }

        if (! empty($filters['dispatch'])) {
            $q->where('dispatch_oleh', $filters['dispatch']);
        }

        $search = trim($search);
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $q->where(function (Builder $sub) use ($like) {
                $sub->where('no_lapor', 'like', $like)
                    ->orWhere('idpel_no_meter', 'like', $like)
                    ->orWhere('nama_pelapor', 'like', $like)
                    ->orWhere('alamat_pelapor', 'like', $like)
                    ->orWhere('keterangan_pelapor', 'like', $like)
                    ->orWhere('referensi_marking', 'like', $like);
            });
        }

        return $q;
    }

    /**
     * Compute comprehensive KPI summary in a single database pass.
     */
    public function getKpi(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $recExpr = $this->recoveryMinutesExpr();
        $penugasanExpr = $this->parseDurationMinutesExpr('durasi_penugasan_regu');
        $perjalananExpr = $this->parseDurationMinutesExpr('durasi_perjalanan_regu');

        $row = $this->baseQuery($filters)->selectRaw("
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai_individu,
            SUM(CASE WHEN status LIKE 'Selesai(%' OR status IN ('Nyala', 'Nyala Sementara') THEN 1 ELSE 0 END) AS selesai_marking,
            SUM(CASE WHEN status = 'Selesai(PEMADAMAN MELUAS)' THEN 1 ELSE 0 END) AS meluas_cnt,
            SUM(CASE WHEN status = 'Selesai(GANGGUAN SISTEM)' THEN 1 ELSE 0 END) AS sistem_cnt,
            COUNT(DISTINCT posko) AS total_posko,
            ROUND(AVG($respExpr), 1) AS avg_response,
            ROUND(AVG($recExpr), 1) AS avg_recovery,
            ROUND(AVG($penugasanExpr), 1) AS avg_penugasan,
            ROUND(AVG($perjalananExpr), 1) AS avg_perjalanan,
            SUM(CASE WHEN $respExpr IS NOT NULL THEN 1 ELSE 0 END) AS resp_count,
            SUM(CASE WHEN $respExpr IS NOT NULL AND $respExpr <= 60 THEN 1 ELSE 0 END) AS sla_resp_ok,
            SUM(CASE WHEN $recExpr IS NOT NULL THEN 1 ELSE 0 END) AS rec_count,
            SUM(CASE WHEN $recExpr IS NOT NULL AND $recExpr <= 180 THEN 1 ELSE 0 END) AS sla_rec_ok
        ")->first();

        $total = (int) ($row->total ?? 0);
        $selesaiIndividu = (int) ($row->selesai_individu ?? 0);
        $selesaiMarking = (int) ($row->selesai_marking ?? 0);
        $meluasCnt = (int) ($row->meluas_cnt ?? 0);
        $sistemCnt = (int) ($row->sistem_cnt ?? 0);

        $respCount = (int) ($row->resp_count ?? 0);
        $recCount = (int) ($row->rec_count ?? 0);

        return [
            'total_gangguan' => $total,
            'total_gangguan_fmt' => number_format($total, 0, ',', '.'),
            'selesai_individu' => $selesaiIndividu,
            'selesai_individu_fmt' => number_format($selesaiIndividu, 0, ',', '.'),
            'selesai_individu_pct' => $total > 0 ? round(($selesaiIndividu / $total) * 100, 1) : 0,
            'selesai_marking' => $selesaiMarking,
            'selesai_marking_fmt' => number_format($selesaiMarking, 0, ',', '.'),
            'selesai_marking_pct' => $total > 0 ? round(($selesaiMarking / $total) * 100, 1) : 0,
            'meluas_fmt' => number_format($meluasCnt, 0, ',', '.'),
            'sistem_fmt' => number_format($sistemCnt, 0, ',', '.'),
            'total_posko' => (int) ($row->total_posko ?? 0),
            'avg_response' => $row->avg_response !== null ? (float) $row->avg_response : 0,
            'avg_recovery' => $row->avg_recovery !== null ? (float) $row->avg_recovery : 0,
            'avg_penugasan' => $row->avg_penugasan !== null ? (float) $row->avg_penugasan : 0,
            'avg_perjalanan' => $row->avg_perjalanan !== null ? (float) $row->avg_perjalanan : 0,
            'sla_resp_pct' => $respCount > 0 ? round(((int) $row->sla_resp_ok / $respCount) * 100, 1) : 0,
            'sla_rec_pct' => $recCount > 0 ? round(((int) $row->sla_rec_ok / $recCount) * 100, 1) : 0,
            'resp_count_fmt' => number_format($respCount, 0, ',', '.'),
        ];
    }

    /**
     * Dispatch chart endpoint by chart type.
     */
    public function getChartData(string $type, array $filters): array
    {
        return match ($type) {
            'gangguan_per_posko' => $this->gangguanPerPosko($filters),
            'tren_bulanan' => $this->trenBulanan($filters),
            'komposisi_status' => $this->komposisiStatus($filters),
            'sumber_lapor' => $this->sumberLapor($filters),
            'jenis_gangguan' => $this->jenisGangguan($filters),
            'penyebab' => $this->penyebabTerbanyak($filters),
            'tindakan' => $this->tindakanTerbanyak($filters),
            'response_recovery' => $this->responseRecoveryDetail($filters),
            'sla_per_posko' => $this->slaPerPosko($filters),
            'distribusi_response' => $this->distribusiResponse($filters),
            'dispatch_vs_penyelesai' => $this->dispatchVsPenyelesai($filters),
            'jarak_closing' => $this->jarakClosing($filters),
            'pola_jam' => $this->polaJam($filters),
            'pola_hari' => $this->polaHari($filters),
            'tren_harian' => $this->trenHarian($filters),
            'heatmap_jam_hari' => $this->heatmapJamHari($filters),
            'marking_overview' => $this->markingOverview($filters),
            'top_referensi_marking' => $this->topReferensiMarking($filters),
            'marking_per_posko' => $this->markingPerPosko($filters),
            'tren_marking_bulanan' => $this->trenMarkingBulanan($filters),
            'rasio_posko' => $this->rasioPosko($filters),
            default => ['error' => 'Unknown chart type'],
        };
    }

    private function gangguanPerPosko(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                posko,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status LIKE 'Selesai(%' OR status IN ('Nyala', 'Nyala Sementara') THEN 1 ELSE 0 END) AS meluas
            ")
            ->whereNotNull('posko')
            ->groupBy('posko')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('posko')->map(fn ($p) => $this->shortPosko($p))->all(),
            'raw_labels' => $rows->pluck('posko')->all(),
            'selesai' => $rows->pluck('selesai')->map(fn ($v) => (int) $v)->all(),
            'meluas' => $rows->pluck('meluas')->map(fn ($v) => (int) $v)->all(),
            'total' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function trenBulanan(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                YEAR(tgl_jam_lapor) AS tahun,
                MONTH(tgl_jam_lapor) AS bulan,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status LIKE 'Selesai(%' OR status IN ('Nyala', 'Nyala Sementara') THEN 1 ELSE 0 END) AS meluas,
                ROUND(AVG($respExpr), 1) AS avg_response
            ")
            ->whereNotNull('tgl_jam_lapor')
            ->groupBy('tahun', 'bulan')
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        return [
            'labels' => $rows->map(fn ($r) => (self::BULAN_PENDEK[(int) $r->bulan - 1] ?? $r->bulan) . ' ' . $r->tahun)->all(),
            'total' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
            'selesai' => $rows->pluck('selesai')->map(fn ($v) => (int) $v)->all(),
            'meluas' => $rows->pluck('meluas')->map(fn ($v) => (int) $v)->all(),
            'response' => $rows->pluck('avg_response')->map(fn ($v) => $v !== null ? (float) $v : 0)->all(),
        ];
    }

    private function komposisiStatus(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("COALESCE(status, 'Tidak Diketahui') AS label, COUNT(*) AS total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function sumberLapor(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("COALESCE(sumber_lapor, 'Tidak Diketahui') AS label, COUNT(*) AS total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function jenisGangguan(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("jenis_gangguan AS label, MAX(kode_gangguan) AS kode, COUNT(*) AS total")
            ->whereNotNull('jenis_gangguan')
            ->groupBy('jenis_gangguan')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'kodes' => $rows->pluck('kode')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function penyebabTerbanyak(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("penyebab AS label, COUNT(*) AS total")
            ->whereNotNull('penyebab')
            ->groupBy('penyebab')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function tindakanTerbanyak(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("tindakan AS label, COUNT(*) AS total")
            ->whereNotNull('tindakan')
            ->groupBy('tindakan')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function responseRecoveryDetail(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $recExpr = $this->recoveryMinutesExpr();
        $penExpr = $this->parseDurationMinutesExpr('durasi_penugasan_regu');
        $perjExpr = $this->parseDurationMinutesExpr('durasi_perjalanan_regu');

        $rows = $this->baseQuery($filters)
            ->selectRaw("
                posko,
                ROUND(AVG($penExpr), 1) AS avg_penugasan,
                ROUND(AVG($perjExpr), 1) AS avg_perjalanan,
                ROUND(AVG($respExpr), 1) AS avg_response,
                ROUND(AVG($recExpr), 1) AS avg_recovery
            ")
            ->whereNotNull('posko')
            ->groupBy('posko')
            ->orderByDesc('avg_recovery')
            ->get();

        return [
            'labels' => $rows->pluck('posko')->map(fn ($p) => $this->shortPosko($p))->all(),
            'penugasan' => $rows->pluck('avg_penugasan')->map(fn ($v) => (float) ($v ?? 0))->all(),
            'perjalanan' => $rows->pluck('avg_perjalanan')->map(fn ($v) => (float) ($v ?? 0))->all(),
            'response' => $rows->pluck('avg_response')->map(fn ($v) => (float) ($v ?? 0))->all(),
            'recovery' => $rows->pluck('avg_recovery')->map(fn ($v) => (float) ($v ?? 0))->all(),
        ];
    }

    private function slaPerPosko(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $recExpr = $this->recoveryMinutesExpr();

        $rows = $this->baseQuery($filters)
            ->selectRaw("
                posko,
                SUM(CASE WHEN $respExpr IS NOT NULL THEN 1 ELSE 0 END) AS resp_cnt,
                SUM(CASE WHEN $respExpr IS NOT NULL AND $respExpr <= 60 THEN 1 ELSE 0 END) AS resp_ok,
                SUM(CASE WHEN $recExpr IS NOT NULL THEN 1 ELSE 0 END) AS rec_cnt,
                SUM(CASE WHEN $recExpr IS NOT NULL AND $recExpr <= 180 THEN 1 ELSE 0 END) AS rec_ok
            ")
            ->whereNotNull('posko')
            ->groupBy('posko')
            ->get()
            ->map(function ($r) {
                $r->sla_resp = $r->resp_cnt > 0 ? round(($r->resp_ok / $r->resp_cnt) * 100, 1) : 0;
                $r->sla_rec = $r->rec_cnt > 0 ? round(($r->rec_ok / $r->rec_cnt) * 100, 1) : 0;

                return $r;
            })
            ->sortByDesc('sla_resp')
            ->values();

        return [
            'labels' => $rows->pluck('posko')->map(fn ($p) => $this->shortPosko($p))->all(),
            'sla_response' => $rows->pluck('sla_resp')->all(),
            'sla_recovery' => $rows->pluck('sla_rec')->all(),
            'counts' => $rows->pluck('resp_cnt')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function distribusiResponse(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $row = $this->baseQuery($filters)
            ->selectRaw("
                SUM(CASE WHEN $respExpr IS NOT NULL AND $respExpr <= 15 THEN 1 ELSE 0 END) AS b1,
                SUM(CASE WHEN $respExpr > 15 AND $respExpr <= 30 THEN 1 ELSE 0 END) AS b2,
                SUM(CASE WHEN $respExpr > 30 AND $respExpr <= 60 THEN 1 ELSE 0 END) AS b3,
                SUM(CASE WHEN $respExpr > 60 AND $respExpr <= 120 THEN 1 ELSE 0 END) AS b4,
                SUM(CASE WHEN $respExpr > 120 THEN 1 ELSE 0 END) AS b5
            ")
            ->first();

        return [
            'labels' => ['0 - 15 mnt', '15 - 30 mnt', '30 - 60 mnt', '60 - 120 mnt', '> 120 mnt'],
            'values' => [
                (int) ($row->b1 ?? 0),
                (int) ($row->b2 ?? 0),
                (int) ($row->b3 ?? 0),
                (int) ($row->b4 ?? 0),
                (int) ($row->b5 ?? 0),
            ],
        ];
    }

    private function dispatchVsPenyelesai(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $recExpr = $this->recoveryMinutesExpr();

        $dispatch = $this->baseQuery($filters)
            ->selectRaw("
                COALESCE(dispatch_oleh, 'Tidak Diketahui') AS label,
                COUNT(*) AS total,
                ROUND(AVG($respExpr), 1) AS avg_resp,
                ROUND(AVG($recExpr), 1) AS avg_rec
            ")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        $penyelesai = $this->baseQuery($filters)
            ->selectRaw("COALESCE(diselesaikan_oleh, 'Belum Diisi') AS label, COUNT(*) AS total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        return [
            'dispatch' => [
                'labels' => $dispatch->pluck('label')->all(),
                'values' => $dispatch->pluck('total')->map(fn ($v) => (int) $v)->all(),
                'avg_resp' => $dispatch->pluck('avg_resp')->map(fn ($v) => (float) ($v ?? 0))->all(),
                'avg_rec' => $dispatch->pluck('avg_rec')->map(fn ($v) => (float) ($v ?? 0))->all(),
            ],
            'penyelesai' => [
                'labels' => $penyelesai->pluck('label')->all(),
                'values' => $penyelesai->pluck('total')->map(fn ($v) => (int) $v)->all(),
            ],
        ];
    }

    private function jarakClosing(array $filters): array
    {
        $buckets = $this->baseQuery($filters)
            ->selectRaw("
                SUM(CASE WHEN jarak_closing_m IS NOT NULL AND jarak_closing_m <= 500 THEN 1 ELSE 0 END) AS j1,
                SUM(CASE WHEN jarak_closing_m > 500 AND jarak_closing_m <= 2000 THEN 1 ELSE 0 END) AS j2,
                SUM(CASE WHEN jarak_closing_m > 2000 AND jarak_closing_m <= 10000 THEN 1 ELSE 0 END) AS j3,
                SUM(CASE WHEN jarak_closing_m > 10000 AND jarak_closing_m <= 50000 THEN 1 ELSE 0 END) AS j4,
                SUM(CASE WHEN jarak_closing_m > 50000 THEN 1 ELSE 0 END) AS j5
            ")
            ->first();

        $perPosko = $this->baseQuery($filters)
            ->selectRaw("
                posko,
                ROUND(AVG(CASE WHEN jarak_closing_m <= 50000 THEN jarak_closing_m END) / 1000, 2) AS avg_km,
                SUM(CASE WHEN jarak_closing_m > 50000 THEN 1 ELSE 0 END) AS anomali_cnt
            ")
            ->whereNotNull('posko')
            ->whereNotNull('jarak_closing_m')
            ->groupBy('posko')
            ->orderByDesc('avg_km')
            ->get();

        return [
            'buckets' => [
                'labels' => ['≤ 500 m', '500 m – 2 km', '2 – 10 km', '10 – 50 km', '> 50 km (Anomali GPS)'],
                'values' => [
                    (int) ($buckets->j1 ?? 0),
                    (int) ($buckets->j2 ?? 0),
                    (int) ($buckets->j3 ?? 0),
                    (int) ($buckets->j4 ?? 0),
                    (int) ($buckets->j5 ?? 0),
                ],
            ],
            'per_posko' => [
                'labels' => $perPosko->pluck('posko')->map(fn ($p) => $this->shortPosko($p))->all(),
                'avg_km' => $perPosko->pluck('avg_km')->map(fn ($v) => (float) ($v ?? 0))->all(),
                'anomali_cnt' => $perPosko->pluck('anomali_cnt')->map(fn ($v) => (int) $v)->all(),
            ],
        ];
    }

    private function polaJam(array $filters): array
    {
        $respExpr = $this->responseMinutesExpr();
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                HOUR(tgl_jam_lapor) AS jam,
                COUNT(*) AS total,
                ROUND(AVG($respExpr), 1) AS avg_resp
            ")
            ->whereNotNull('tgl_jam_lapor')
            ->groupBy('jam')
            ->orderBy('jam')
            ->get()
            ->keyBy('jam');

        $labels = [];
        $totals = [];
        $avgs = [];
        for ($h = 0; $h < 24; $h++) {
            $labels[] = str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00';
            $totals[] = isset($rows[$h]) ? (int) $rows[$h]->total : 0;
            $avgs[] = isset($rows[$h]) && $rows[$h]->avg_resp !== null ? (float) $rows[$h]->avg_resp : 0;
        }

        return [
            'labels' => $labels,
            'total' => $totals,
            'avg_resp' => $avgs,
        ];
    }

    private function polaHari(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                DAYOFWEEK(tgl_jam_lapor) AS dow,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status LIKE 'Selesai(%' OR status IN ('Nyala', 'Nyala Sementara') THEN 1 ELSE 0 END) AS meluas
            ")
            ->whereNotNull('tgl_jam_lapor')
            ->groupBy('dow')
            ->orderBy('dow')
            ->get()
            ->keyBy('dow');

        // Order Monday (2) through Sunday (1)
        $order = [2, 3, 4, 5, 6, 7, 1];
        $labels = [];
        $total = [];
        $selesai = [];
        $meluas = [];
        foreach ($order as $d) {
            $labels[] = self::NAMA_HARI[$d];
            $total[] = isset($rows[$d]) ? (int) $rows[$d]->total : 0;
            $selesai[] = isset($rows[$d]) ? (int) $rows[$d]->selesai : 0;
            $meluas[] = isset($rows[$d]) ? (int) $rows[$d]->meluas : 0;
        }

        return compact('labels', 'total', 'selesai', 'meluas');
    }

    private function trenHarian(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                DATE(tgl_jam_lapor) AS tanggal,
                COUNT(*) AS total,
                SUM(CASE WHEN status LIKE 'Selesai(%' THEN 1 ELSE 0 END) AS meluas
            ")
            ->whereNotNull('tgl_jam_lapor')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        return [
            'labels' => $rows->pluck('tanggal')->all(),
            'total' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
            'meluas' => $rows->pluck('meluas')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function heatmapJamHari(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("DAYOFWEEK(tgl_jam_lapor) AS dow, HOUR(tgl_jam_lapor) AS jam, COUNT(*) AS total")
            ->whereNotNull('tgl_jam_lapor')
            ->groupBy('dow', 'jam')
            ->get();

        $grid = [];
        $max = 0;
        foreach ($rows as $r) {
            $val = (int) $r->total;
            $grid[(int) $r->dow][(int) $r->jam] = $val;
            if ($val > $max) {
                $max = $val;
            }
        }

        $order = [2, 3, 4, 5, 6, 7, 1];
        $matrix = [];
        foreach ($order as $d) {
            $hours = [];
            for ($h = 0; $h < 24; $h++) {
                $hours[] = $grid[$d][$h] ?? 0;
            }
            $matrix[] = [
                'day' => self::NAMA_HARI[$d],
                'hours' => $hours,
            ];
        }

        return ['matrix' => $matrix, 'max' => $max];
    }

    private function markingOverview(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                COALESCE(keterangan_marking, 'Tidak Ada Keterangan') AS ket,
                status,
                COUNT(*) AS total
            ")
            ->where(function (Builder $q) {
                $q->whereNotNull('keterangan_marking')
                  ->orWhereNotNull('referensi_marking')
                  ->orWhere('status', 'like', 'Selesai(%');
            })
            ->groupBy('ket', 'status')
            ->orderByDesc('total')
            ->get();

        $byKet = [];
        foreach ($rows as $r) {
            $byKet[$r->ket] = ($byKet[$r->ket] ?? 0) + (int) $r->total;
        }
        arsort($byKet);

        return [
            'labels' => array_keys($byKet),
            'values' => array_values($byKet),
            'breakdown' => $rows->map(fn ($r) => [
                'keterangan_marking' => $r->ket,
                'status' => $r->status,
                'total' => (int) $r->total,
            ])->all(),
        ];
    }

    private function topReferensiMarking(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                referensi_marking,
                COUNT(*) AS total_anak,
                MAX(posko) AS posko,
                MAX(status) AS status,
                MAX(keterangan_marking) AS keterangan_marking,
                MIN(tgl_jam_lapor) AS pertama,
                MAX(tgl_jam_lapor) AS terakhir
            ")
            ->whereNotNull('referensi_marking')
            ->groupBy('referensi_marking')
            ->orderByDesc('total_anak')
            ->limit(15)
            ->get();

        return [
            'items' => $rows->map(fn ($r) => [
                'referensi_marking' => $r->referensi_marking,
                'total_anak' => (int) $r->total_anak,
                'posko' => $this->shortPosko($r->posko ?? '-'),
                'status' => $r->status,
                'keterangan_marking' => $r->keterangan_marking ?? '-',
                'rentang' => $r->pertama ? substr($r->pertama, 0, 16) : '-',
            ])->all(),
        ];
    }

    private function markingPerPosko(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                posko,
                SUM(CASE WHEN status = 'Selesai(PEMADAMAN MELUAS)' THEN 1 ELSE 0 END) AS meluas,
                SUM(CASE WHEN status = 'Selesai(GANGGUAN SISTEM)' THEN 1 ELSE 0 END) AS sistem,
                SUM(CASE WHEN status = 'Selesai(PEMADAMAN TERENCANA)' THEN 1 ELSE 0 END) AS terencana,
                COUNT(*) AS total
            ")
            ->where('status', 'like', 'Selesai(%')
            ->whereNotNull('posko')
            ->groupBy('posko')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('posko')->map(fn ($p) => $this->shortPosko($p))->all(),
            'meluas' => $rows->pluck('meluas')->map(fn ($v) => (int) $v)->all(),
            'sistem' => $rows->pluck('sistem')->map(fn ($v) => (int) $v)->all(),
            'terencana' => $rows->pluck('terencana')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function trenMarkingBulanan(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                YEAR(tgl_jam_lapor) AS tahun,
                MONTH(tgl_jam_lapor) AS bulan,
                SUM(CASE WHEN keterangan_marking = 'MANUAL MARKING' THEN 1 ELSE 0 END) AS manual_marking,
                SUM(CASE WHEN keterangan_marking = 'AUTOMARKING' THEN 1 ELSE 0 END) AS automarking,
                SUM(CASE WHEN keterangan_marking IS NULL THEN 1 ELSE 0 END) AS tanpa_ket
            ")
            ->where('status', 'like', 'Selesai(%')
            ->whereNotNull('tgl_jam_lapor')
            ->groupBy('tahun', 'bulan')
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        return [
            'labels' => $rows->map(fn ($r) => (self::BULAN_PENDEK[(int) $r->bulan - 1] ?? $r->bulan) . ' ' . $r->tahun)->all(),
            'manual_marking' => $rows->pluck('manual_marking')->map(fn ($v) => (int) $v)->all(),
            'automarking' => $rows->pluck('automarking')->map(fn ($v) => (int) $v)->all(),
            'tanpa_ket' => $rows->pluck('tanpa_ket')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function rasioPosko(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw("
                posko,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status LIKE 'Selesai(%' OR status IN ('Nyala', 'Nyala Sementara') THEN 1 ELSE 0 END) AS marking
            ")
            ->whereNotNull('posko')
            ->groupBy('posko')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('posko')->map(fn ($p) => $this->shortPosko($p))->all(),
            'selesai_pct' => $rows->map(fn ($r) => $r->total > 0 ? round(($r->selesai / $r->total) * 100, 1) : 0)->all(),
            'marking_pct' => $rows->map(fn ($r) => $r->total > 0 ? round(($r->marking / $r->total) * 100, 1) : 0)->all(),
        ];
    }

    /**
     * Paginated explorer data with search and safe sorting.
     */
    public function getRecords(
        array $filters,
        string $search = '',
        int $perPage = 20,
        int $page = 1,
        string $sortBy = 'tgl_jam_lapor',
        string $sortDir = 'desc'
    ): array {
        $allowedSorts = ['no', 'tgl_jam_lapor', 'posko', 'status', 'sumber_lapor', 'jenis_gangguan', 'jarak_closing_m'];
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'tgl_jam_lapor';
        }
        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';
        $perPage = max(10, min(100, $perPage));
        $page = max(1, $page);

        $q = $this->baseQuery($filters, $search);
        $total = (clone $q)->count();

        $respExpr = $this->responseMinutesExpr();
        $recExpr = $this->recoveryMinutesExpr();

        $items = $q->selectRaw("
                no, posko, no_lapor, tgl_jam_lapor, status, sumber_lapor,
                dispatch_oleh, diselesaikan_oleh, idpel_no_meter, nama_pelapor,
                alamat_pelapor, jenis_gangguan, penyebab, tindakan,
                referensi_marking, keterangan_marking, batal_oleh, jarak_closing_m,
                ROUND($respExpr, 1) AS response_menit,
                ROUND($recExpr, 1) AS recovery_menit
            ")
            ->orderBy($sortBy, $sortDir)
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(function ($r) {
                $r->posko_short = $this->shortPosko($r->posko ?? '-');

                return $r;
            });

        return [
            'data' => $items,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * Fetch all 28 columns of a single record by primary key.
     */
    public function getDetail(int $no): ?object
    {
        return Gangguan::query()->where('no', $no)->first();
    }

    private function responseMinutesExpr(): string
    {
        return "(CASE WHEN durasi_response_time IS NOT NULL AND durasi_response_time <> '-' AND tgl_jam_lapor IS NOT NULL AND tgl_jam_datang IS NOT NULL THEN TIMESTAMPDIFF(SECOND, tgl_jam_lapor, tgl_jam_datang) / 60.0 ELSE NULL END)";
    }

    private function recoveryMinutesExpr(): string
    {
        return "(CASE WHEN durasi_recovery_time IS NOT NULL AND durasi_recovery_time <> '-' AND tgl_jam_lapor IS NOT NULL AND tgl_jam_nyala IS NOT NULL THEN TIMESTAMPDIFF(SECOND, tgl_jam_lapor, tgl_jam_nyala) / 60.0 ELSE NULL END)";
    }

    private function parseDurationMinutesExpr(string $col): string
    {
        return "(CASE WHEN {$col} IS NOT NULL AND {$col} <> '-' AND LEFT({$col}, 1) <> '-' THEN (
            CAST(SUBSTRING_INDEX({$col}, ' - ', 1) AS UNSIGNED) * 1440 +
            CAST(SUBSTRING_INDEX(SUBSTRING_INDEX({$col}, ' - ', -1), ' : ', 1) AS UNSIGNED) * 60 +
            CAST(SUBSTRING_INDEX(SUBSTRING_INDEX({$col}, ' : ', 2), ' : ', -1) AS UNSIGNED) +
            CAST(SUBSTRING_INDEX({$col}, ' : ', -1) AS UNSIGNED) / 60.0
        ) ELSE NULL END)";
    }

    private function shortPosko(string $posko): string
    {
        return str_replace('POSKO ULP ', '', $posko);
    }
}
