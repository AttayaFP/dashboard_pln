<?php

namespace App\Console\Commands;

use App\Services\GangguanRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ApplyGangguanRevisiCommand extends Command
{
    protected $signature = 'gangguan:apply-revisi';

    protected $description = 'Hapus jenis gangguan Pelanggan sesuai aturan Penyebab+Tindakan dan hapus status Dibatalkan';

    public function handle(): int
    {
        $table = 'rekapitulasi_gangguan_individu_2026';

        $beforeTotal = DB::table($table)->count();
        $beforePelanggan = DB::table($table)->where('jenis_gangguan', 'Pelanggan')->count();
        $beforeBatal = DB::table($table)->where('status', 'Dibatalkan')->count();

        $this->info("Sebelum revisi -> Total: {$beforeTotal}, Pelanggan: {$beforePelanggan}, Dibatalkan: {$beforeBatal}");

        $remappedCount = 0;
        $deletedCount = 0;

        DB::transaction(function () use ($table, &$remappedCount, &$deletedCount) {
            $pairs = DB::table($table)
                ->select('penyebab', 'tindakan')
                ->where('jenis_gangguan', 'Pelanggan')
                ->groupBy('penyebab', 'tindakan')
                ->get();

            foreach ($pairs as $pair) {
                $res = GangguanRules::normalizeClassification('Pelanggan', null, $pair->penyebab, $pair->tindakan);

                $q = DB::table($table)->where('jenis_gangguan', 'Pelanggan');
                $pair->penyebab === null ? $q->whereNull('penyebab') : $q->where('penyebab', $pair->penyebab);
                $pair->tindakan === null ? $q->whereNull('tindakan') : $q->where('tindakan', $pair->tindakan);

                $updated = $q->update([
                    'jenis_gangguan' => $res['jenis_gangguan'],
                    'kode_gangguan' => $res['kode_gangguan'],
                ]);
                $remappedCount += $updated;
            }

            $deletedCount = DB::table($table)->where('status', 'Dibatalkan')->delete();
        });

        Cache::forget('gangguan_filter_options_v1');
        Cache::forget('gangguan_form_options_v1');

        $afterTotal = DB::table($table)->count();
        $afterPelanggan = DB::table($table)->where('jenis_gangguan', 'Pelanggan')->count();
        $afterBatal = DB::table($table)->where('status', 'Dibatalkan')->count();

        $this->info("Selesai -> Remapped Pelanggan: {$remappedCount}, Dihapus Dibatalkan: {$deletedCount}");
        $this->info("Sesudah revisi -> Total: {$afterTotal}, Pelanggan: {$afterPelanggan}, Dibatalkan: {$afterBatal}");

        return self::SUCCESS;
    }
}
