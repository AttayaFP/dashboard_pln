<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadExcelRequest;
use App\Services\GangguanAnalyticsService;
use App\Services\GangguanExcelImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GangguanAnalyticsService $analytics,
        private readonly GangguanExcelImportService $importer
    ) {}

    public function index(Request $request)
    {
        $options = $this->analytics->getFilterOptions();
        $filters = $this->getFilters($request);
        $kpi = $this->analytics->getKpi($filters);

        return view('dashboard.index', [
            'poskoList' => $options['poskoList'],
            'bulanList' => $options['bulanList'],
            'statusList' => $options['statusList'],
            'jenisList' => $options['jenisList'],
            'sumberList' => $options['sumberList'],
            'dispatchList' => $options['dispatchList'],
            'kpi' => $kpi,
            'filters' => $filters,
        ]);
    }

    public function uploadForm()
    {
        $totalRows = $this->analytics->getKpi([])['total_gangguan_fmt'];

        return view('dashboard.upload', compact('totalRows'));
    }

    public function uploadStore(UploadExcelRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mode = (string) $request->input('mode', 'replace');

        try {
            $stats = $this->importer->import($file->getRealPath(), $ext, $mode);
        } catch (Throwable $e) {
            return redirect()
                ->route('gangguan.upload')
                ->withInput()
                ->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('import_summary', $stats);
    }

    public function kpi(Request $request): JsonResponse
    {
        $filters = $this->getFilters($request);

        return response()->json($this->analytics->getKpi($filters));
    }

    public function chartData(Request $request): JsonResponse
    {
        $filters = $this->getFilters($request);
        $type = (string) $request->get('type', '');

        $data = $this->analytics->getChartData($type, $filters);

        if (isset($data['error'])) {
            return response()->json($data, 400);
        }

        return response()->json($data);
    }

    public function records(Request $request): JsonResponse
    {
        $filters = $this->getFilters($request);
        $search = (string) $request->get('search', '');
        $perPage = (int) $request->get('per_page', 20);
        $page = (int) $request->get('page', 1);
        $sortBy = (string) $request->get('sort_by', 'tgl_jam_lapor');
        $sortDir = (string) $request->get('sort_dir', 'desc');

        return response()->json(
            $this->analytics->getRecords($filters, $search, $perPage, $page, $sortBy, $sortDir)
        );
    }

    public function detail(int $no): JsonResponse
    {
        $record = $this->analytics->getDetail($no);

        if (! $record) {
            return response()->json(['error' => 'Data gangguan tidak ditemukan'], 404);
        }

        return response()->json($record);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->getFilters($request);
        $search = (string) $request->get('search', '');
        $filename = 'rekapitulasi_gangguan_2026_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($filters, $search) {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            $columns = [
                'no', 'posko', 'no_lapor', 'tgl_jam_lapor', 'tgl_jam_datang', 'tgl_jam_nyala',
                'durasi_response_time', 'durasi_recovery_time', 'durasi_penugasan_regu', 'durasi_perjalanan_regu',
                'jarak_closing_m', 'dispatch_oleh', 'idpel_no_meter', 'nama_pelapor', 'alamat_pelapor',
                'no_telp_pelapor', 'keterangan_pelapor', 'sumber_lapor', 'diselesaikan_oleh', 'status',
                'referensi_marking', 'kode_gangguan', 'jenis_gangguan', 'penyebab', 'tindakan',
                'keterangan_batal', 'batal_oleh', 'keterangan_marking',
            ];
            fputcsv($out, $columns);

            $this->analytics->baseQuery($filters, $search)
                ->orderBy('no')
                ->chunk(1000, function ($rows) use ($out, $columns) {
                    foreach ($rows as $row) {
                        $line = [];
                        foreach ($columns as $col) {
                            $line[] = $row->{$col};
                        }
                        fputcsv($out, $line);
                    }
                    fflush($out);
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function getFilters(Request $request): array
    {
        return [
            'posko' => $request->get('posko'),
            'bulan' => $request->get('bulan'),
            'status' => $request->get('status'),
            'jenis' => $request->get('jenis'),
            'sumber' => $request->get('sumber'),
            'dispatch' => $request->get('dispatch'),
        ];
    }
}
