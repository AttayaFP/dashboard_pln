<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Processes an uploaded Excel (.xlsx) or CSV file and updates rekapitulasi_gangguan_individu_2026.
 */
class GangguanExcelImportService
{
    public const TABLE = 'rekapitulasi_gangguan_individu_2026';

    private const DB_COLUMNS = [
        'no', 'posko', 'no_lapor', 'tgl_jam_lapor', 'tgl_jam_datang', 'tgl_jam_nyala',
        'durasi_response_time', 'durasi_recovery_time', 'durasi_penugasan_regu', 'durasi_perjalanan_regu',
        'jarak_closing_m', 'dispatch_oleh', 'idpel_no_meter', 'nama_pelapor', 'alamat_pelapor',
        'no_telp_pelapor', 'keterangan_pelapor', 'sumber_lapor', 'diselesaikan_oleh', 'status',
        'referensi_marking', 'kode_gangguan', 'jenis_gangguan', 'penyebab', 'tindakan',
        'keterangan_batal', 'batal_oleh', 'keterangan_marking',
    ];

    /**
     * Normalized header aliases -> database column name.
     */
    private const HEADER_ALIASES = [
        'no' => 'no',
        'nomor' => 'no',
        'posko' => 'posko',
        'posko_ulp' => 'posko',
        'ulp' => 'posko',
        'no_lapor' => 'no_lapor',
        'nomor_lapor' => 'no_lapor',
        'no_laporan' => 'no_lapor',
        'tgl_jam_lapor' => 'tgl_jam_lapor',
        'tanggal_jam_lapor' => 'tgl_jam_lapor',
        'waktu_lapor' => 'tgl_jam_lapor',
        'tgl_lapor' => 'tgl_jam_lapor',
        'tgl_jam_datang' => 'tgl_jam_datang',
        'tanggal_jam_datang' => 'tgl_jam_datang',
        'waktu_datang' => 'tgl_jam_datang',
        'tgl_jam_nyala' => 'tgl_jam_nyala',
        'tanggal_jam_nyala' => 'tgl_jam_nyala',
        'waktu_nyala' => 'tgl_jam_nyala',
        'durasi_response_time' => 'durasi_response_time',
        'response_time' => 'durasi_response_time',
        'durasi_recovery_time' => 'durasi_recovery_time',
        'recovery_time' => 'durasi_recovery_time',
        'durasi_penugasan_regu' => 'durasi_penugasan_regu',
        'penugasan_regu' => 'durasi_penugasan_regu',
        'durasi_perjalanan_regu' => 'durasi_perjalanan_regu',
        'perjalanan_regu' => 'durasi_perjalanan_regu',
        'jarak_closing_m' => 'jarak_closing_m',
        'jarak_closing' => 'jarak_closing_m',
        'jarak' => 'jarak_closing_m',
        'dispatch_oleh' => 'dispatch_oleh',
        'dispatch' => 'dispatch_oleh',
        'idpel_no_meter' => 'idpel_no_meter',
        'idpel' => 'idpel_no_meter',
        'no_meter' => 'idpel_no_meter',
        'idpel_no_meter_' => 'idpel_no_meter',
        'nama_pelapor' => 'nama_pelapor',
        'alamat_pelapor' => 'alamat_pelapor',
        'no_telp_pelapor' => 'no_telp_pelapor',
        'no_telepon_pelapor' => 'no_telp_pelapor',
        'telepon_pelapor' => 'no_telp_pelapor',
        'keterangan_pelapor' => 'keterangan_pelapor',
        'sumber_lapor' => 'sumber_lapor',
        'diselesaikan_oleh' => 'diselesaikan_oleh',
        'status' => 'status',
        'referensi_marking' => 'referensi_marking',
        'kode_gangguan' => 'kode_gangguan',
        'jenis_gangguan' => 'jenis_gangguan',
        'penyebab' => 'penyebab',
        'tindakan' => 'tindakan',
        'keterangan_batal' => 'keterangan_batal',
        'batal_oleh' => 'batal_oleh',
        'keterangan_marking' => 'keterangan_marking',
    ];

    public function __construct(
        private readonly SpreadsheetReader $reader
    ) {}

    /**
     * Import an Excel/CSV file, enforcing Revisi Dashboard rules.
     *
     * @return array{total_read:int, imported:int, skipped_cancelled:int, skipped_empty:int, remapped_pelanggan:int, mode:string}
     */
    public function import(string $filePath, string $extension, string $mode = 'replace'): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $stats = [
            'total_read' => 0,
            'imported' => 0,
            'skipped_cancelled' => 0,
            'skipped_empty' => 0,
            'remapped_pelanggan' => 0,
            'mode' => $mode,
        ];

        $colMap = null;
        $headerRowNumber = -1;
        $scanCount = 0;

        $tmpTable = 'tmp_gangguan_import_' . getmypid();
        DB::statement("DROP TEMPORARY TABLE IF EXISTS `{$tmpTable}`");
        DB::statement("CREATE TEMPORARY TABLE `{$tmpTable}` LIKE `" . self::TABLE . '`');

        try {
            $batch = [];
            $seenNoLapor = [];
            $seqNo = $mode === 'replace' ? 0 : (int) DB::table(self::TABLE)->max('no');

            foreach ($this->reader->readRows($filePath, $extension) as $rowIdx => $rawRow) {
                if ($colMap === null) {
                    $scanCount++;
                    $detected = $this->detectHeaderMap($rawRow);
                    if ($detected !== null) {
                        $colMap = $detected;
                        $headerRowNumber = $rowIdx;
                        continue;
                    }
                    if ($scanCount >= 25) {
                        throw new RuntimeException('Header kolom tidak dikenali pada 25 baris pertama. Pastikan file memiliki kolom seperti no_lapor, posko, tgl_jam_lapor, dan status.');
                    }
                    continue;
                }

                if ($rowIdx <= $headerRowNumber) {
                    continue;
                }

                if ($this->isRowEmpty($rawRow)) {
                    continue;
                }

                $stats['total_read']++;
                $assoc = $this->mapRow($rawRow, $colMap);

                $noLapor = $this->cleanText($assoc['no_lapor'] ?? null, 30);
                if ($noLapor === null) {
                    $stats['skipped_empty']++;
                    continue;
                }

                $status = $this->cleanText($assoc['status'] ?? null, 50);
                if (GangguanRules::isCancelled($status)) {
                    $stats['skipped_cancelled']++;
                    continue;
                }

                $penyebab = $this->cleanText($assoc['penyebab'] ?? null, 100);
                $tindakan = $this->cleanText($assoc['tindakan'] ?? null, 100);
                $rawJenis = $this->cleanText($assoc['jenis_gangguan'] ?? null, 100);
                $rawKode = $this->cleanText($assoc['kode_gangguan'] ?? null, 20);

                $classif = GangguanRules::normalizeClassification($rawJenis, $rawKode, $penyebab, $tindakan);
                if ($classif['remapped']) {
                    $stats['remapped_pelanggan']++;
                }

                if (isset($seenNoLapor[$noLapor])) {
                    // Replace duplicate within same upload with latest occurrence
                    unset($batch[$seenNoLapor[$noLapor]]);
                }

                $seqNo++;
                $record = [
                    'no' => $seqNo,
                    'posko' => $this->cleanText($assoc['posko'] ?? null, 50),
                    'no_lapor' => $noLapor,
                    'tgl_jam_lapor' => $this->parseDateTime($assoc['tgl_jam_lapor'] ?? null),
                    'tgl_jam_datang' => $this->parseDateTime($assoc['tgl_jam_datang'] ?? null),
                    'tgl_jam_nyala' => $this->parseDateTime($assoc['tgl_jam_nyala'] ?? null),
                    'durasi_response_time' => $this->cleanText($assoc['durasi_response_time'] ?? null, 30) ?? '-',
                    'durasi_recovery_time' => $this->cleanText($assoc['durasi_recovery_time'] ?? null, 30) ?? '-',
                    'durasi_penugasan_regu' => $this->cleanText($assoc['durasi_penugasan_regu'] ?? null, 30) ?? '-',
                    'durasi_perjalanan_regu' => $this->cleanText($assoc['durasi_perjalanan_regu'] ?? null, 30) ?? '-',
                    'jarak_closing_m' => $this->parseIntOrNull($assoc['jarak_closing_m'] ?? null),
                    'dispatch_oleh' => $this->cleanText($assoc['dispatch_oleh'] ?? null, 30),
                    'idpel_no_meter' => $this->cleanText($assoc['idpel_no_meter'] ?? null, 30),
                    'nama_pelapor' => $this->cleanText($assoc['nama_pelapor'] ?? null, 100),
                    'alamat_pelapor' => $this->cleanText($assoc['alamat_pelapor'] ?? null, 255),
                    'no_telp_pelapor' => $this->cleanText($assoc['no_telp_pelapor'] ?? null, 30),
                    'keterangan_pelapor' => $this->cleanText($assoc['keterangan_pelapor'] ?? null),
                    'sumber_lapor' => $this->cleanText($assoc['sumber_lapor'] ?? null, 50),
                    'diselesaikan_oleh' => $this->cleanText($assoc['diselesaikan_oleh'] ?? null, 50),
                    'status' => $status,
                    'referensi_marking' => $this->cleanText($assoc['referensi_marking'] ?? null, 30),
                    'kode_gangguan' => $this->cleanText($classif['kode_gangguan'], 20),
                    'jenis_gangguan' => $this->cleanText($classif['jenis_gangguan'], 100),
                    'penyebab' => $penyebab,
                    'tindakan' => $tindakan,
                    'keterangan_batal' => $this->cleanText($assoc['keterangan_batal'] ?? null),
                    'batal_oleh' => $this->cleanText($assoc['batal_oleh'] ?? null, 50),
                    'keterangan_marking' => $this->cleanText($assoc['keterangan_marking'] ?? null, 50),
                ];

                $batchKey = $noLapor;
                $batch[$batchKey] = $record;
                $seenNoLapor[$noLapor] = $batchKey;

                if (count($batch) >= 500) {
                    $this->flushToStaging($tmpTable, array_values($batch));
                    $stats['imported'] += count($batch);
                    $batch = [];
                    $seenNoLapor = [];
                }
            }

            if ($colMap === null) {
                throw new RuntimeException('File kosong atau header kolom tidak ditemukan.');
            }

            if (! empty($batch)) {
                $this->flushToStaging($tmpTable, array_values($batch));
                $stats['imported'] += count($batch);
            }

            $stagedCount = (int) DB::table($tmpTable)->count();
            if ($stagedCount === 0) {
                throw new RuntimeException('Tidak ada baris data valid yang dapat diimpor (atau seluruh baris berstatus Dibatalkan). Data dashboard lama tetap dipertahankan.');
            }

            $stats['imported'] = $stagedCount;

            DB::transaction(function () use ($tmpTable, $mode) {
                if ($mode === 'replace') {
                    DB::table(self::TABLE)->delete();
                    DB::statement("INSERT INTO `" . self::TABLE . "` SELECT * FROM `{$tmpTable}`");
                } else {
                    $cols = array_values(array_filter(self::DB_COLUMNS, fn ($c) => $c !== 'no'));
                    $updateAssignments = implode(', ', array_map(fn ($c) => "`{$c}` = VALUES(`{$c}`)", $cols));
                    $colList = implode(', ', array_map(fn ($c) => "`{$c}`", self::DB_COLUMNS));

                    // Re-number newly inserted rows safely so `no` stays unique after existing rows
                    $maxNo = (int) DB::table(self::TABLE)->lockForUpdate()->max('no');
                    DB::statement("SET @row_no := {$maxNo}");
                    DB::statement("UPDATE `{$tmpTable}` SET `no` = (@row_no := @row_no + 1) ORDER BY `no` ASC");
                    DB::statement("INSERT INTO `" . self::TABLE . "` ({$colList}) SELECT {$colList} FROM `{$tmpTable}` ON DUPLICATE KEY UPDATE {$updateAssignments}");
                }
            });

            Cache::forget('gangguan_filter_options_v1');
            Cache::forget('gangguan_form_options_v1');
        } catch (Throwable $e) {
            DB::statement("DROP TEMPORARY TABLE IF EXISTS `{$tmpTable}`");
            throw $e;
        }

        DB::statement("DROP TEMPORARY TABLE IF EXISTS `{$tmpTable}`");

        return $stats;
    }

    private function flushToStaging(string $tmpTable, array $rows): void
    {
        $cols = self::DB_COLUMNS;
        $colList = implode(', ', array_map(fn ($c) => "`{$c}`", $cols));
        $updateAssignments = implode(', ', array_map(fn ($c) => "`{$c}` = VALUES(`{$c}`)", array_filter($cols, fn ($c) => $c !== 'no')));

        $placeholders = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $allPlaceholders = implode(', ', array_fill(0, count($rows), $placeholders));

        $bindings = [];
        foreach ($rows as $row) {
            foreach ($cols as $col) {
                $bindings[] = $row[$col];
            }
        }

        DB::insert(
            "INSERT INTO `{$tmpTable}` ({$colList}) VALUES {$allPlaceholders} ON DUPLICATE KEY UPDATE {$updateAssignments}",
            $bindings
        );
    }

    private function detectHeaderMap(array $row): ?array
    {
        $map = [];
        foreach ($row as $idx => $cell) {
            if ($cell === null) {
                continue;
            }
            $norm = $this->normalizeHeader((string) $cell);
            if ($norm !== '' && isset(self::HEADER_ALIASES[$norm])) {
                $dbCol = self::HEADER_ALIASES[$norm];
                if (! isset($map[$dbCol])) {
                    $map[$dbCol] = $idx;
                }
            }
        }

        if (isset($map['no_lapor']) && (isset($map['posko']) || isset($map['status']) || isset($map['tgl_jam_lapor']))) {
            return $map;
        }

        return null;
    }

    private function normalizeHeader(string $header): string
    {
        $s = mb_strtolower(trim($header));
        $s = str_replace(['/', '-', '.', '(', ')'], ' ', $s);
        $s = preg_replace('/\s+/', '_', trim($s));

        return (string) $s;
    }

    private function mapRow(array $row, array $colMap): array
    {
        $out = [];
        foreach ($colMap as $dbCol => $idx) {
            $out[$dbCol] = $row[$idx] ?? null;
        }

        return $out;
    }

    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function cleanText(?string $val, ?int $maxLen = null): ?string
    {
        if ($val === null) {
            return null;
        }
        $t = trim($val);
        if ($t === '' || strtoupper($t) === 'NULL' || $t === '{space=preserve}') {
            return null;
        }
        if ($maxLen !== null && mb_strlen($t) > $maxLen) {
            return mb_substr($t, 0, $maxLen);
        }

        return $t;
    }

    private function parseIntOrNull(?string $val): ?int
    {
        if ($val === null) {
            return null;
        }
        $t = trim($val);
        if ($t === '' || $t === '-' || strtoupper($t) === 'NULL') {
            return null;
        }
        if (is_numeric($t)) {
            return (int) round((float) $t);
        }

        return null;
    }

    private function parseDateTime(?string $val): ?string
    {
        $t = $this->cleanText($val);
        if ($t === null || $t === '-') {
            return null;
        }

        try {
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}/', $t)) {
                return Carbon::createFromFormat('d/m/Y H:i:s', strlen($t) === 10 ? $t . ' 00:00:00' : $t)->format('Y-m-d H:i:s');
            }

            return Carbon::parse($t)->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }
}
