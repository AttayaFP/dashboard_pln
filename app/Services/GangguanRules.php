<?php

namespace App\Services;

/**
 * Business rules for normalizing disturbance categories and filtering cancelled reports.
 */
class GangguanRules
{
    public const KODE_BY_JENIS = [
        'Kabel SR' => '11521',
        'APP' => '11522',
        'Periksa Meter' => '99112',
        'Kabel JTR' => '11412',
        'Drop Tegangan' => '99113',
        'IML' => '99111',
        'JTR' => '13400',
        'Informasi Salah' => '99115',
        'PHB TR' => '11414',
    ];

    /**
     * Exact (penyebab, tindakan) -> jenis_gangguan mapping from Revisi Dashboard.md.
     * Keys are normalized lowercase strings.
     */
    private static ?array $pairMap = null;

    /**
     * Fallback tindakan -> jenis_gangguan mapping following the table pattern.
     */
    private const TINDAKAN_FALLBACK = [
        // APP
        'clear temper' => 'APP',
        'ganti kwh meter' => 'APP',
        'app' => 'APP',
        'ganti mcb' => 'APP',
        'alih bidang te' => 'APP',
        'perbaiki pengawatan oka/app' => 'APP',
        'pengaman ct/lepas ct' => 'APP',
        'by pass' => 'APP',
        'siaga pengamanan' => 'APP',
        'nyala sementara' => 'APP',

        // IML
        'penyampaian informasi' => 'IML',

        // PHB TR
        'ganti fuse' => 'PHB TR',
        'ganti nh fuse' => 'PHB TR',
        'emergency naik rate nh sementara' => 'PHB TR',

        // Kabel JTR
        'pecah beban' => 'Kabel JTR',
        'penggantian & perbaikan' => 'Kabel JTR',
        'perbaiki sutr/twisted' => 'Kabel JTR',
        'pemindahan jalur jtr' => 'Kabel JTR',

        // Periksa Meter
        '' => 'Periksa Meter',

        // Kabel SR (physical service line & general repairs)
        'diperbaiki' => 'Kabel SR',
        'perbaiki sr' => 'Kabel SR',
        'perbaiki clem' => 'Kabel SR',
        'pemeliharaan' => 'Kabel SR',
        'perbaikan' => 'Kabel SR',
        'perbaikan sementara' => 'Kabel SR',
        'perencanaan' => 'Kabel SR',
        'ganti kabel' => 'Kabel SR',
        'ganti sr' => 'Kabel SR',
        'pindah sr' => 'Kabel SR',
        'pemindahan jalur sr' => 'Kabel SR',
        'penambahan sr' => 'Kabel SR',
        'ganti klamp' => 'Kabel SR',
        'ganti konektor' => 'Kabel SR',
        'ganti kawat kabel' => 'Kabel SR',
        'pengamanan' => 'Kabel SR',
        'pembebasan segmen' => 'Kabel SR',
        'perbaikan dan penyambungan' => 'Kabel SR',
        'penggantian terganggu' => 'Kabel SR',
    ];

    public static function isCancelled(?string $status): bool
    {
        return self::norm($status) === 'dibatalkan';
    }

    /**
     * Resolve jenis_gangguan and kode_gangguan when jenis_gangguan is "Pelanggan".
     *
     * @return array{jenis_gangguan: ?string, kode_gangguan: ?string, remapped: bool}
     */
    public static function normalizeClassification(?string $jenis, ?string $kode, ?string $penyebab, ?string $tindakan): array
    {
        if (self::norm($jenis) !== 'pelanggan') {
            return [
                'jenis_gangguan' => $jenis,
                'kode_gangguan' => $kode,
                'remapped' => false,
            ];
        }

        $p = self::norm($penyebab);
        $t = self::norm($tindakan);
        $map = self::getPairMap();

        if (isset($map[$p][$t])) {
            $newJenis = $map[$p][$t];
        } elseif (isset(self::TINDAKAN_FALLBACK[$t])) {
            $newJenis = self::TINDAKAN_FALLBACK[$t];
        } else {
            $newJenis = 'Kabel SR';
        }

        $newKode = self::KODE_BY_JENIS[$newJenis] ?? $kode;

        return [
            'jenis_gangguan' => $newJenis,
            'kode_gangguan' => $newKode,
            'remapped' => true,
        ];
    }

    public static function norm(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    private static function getPairMap(): array
    {
        if (self::$pairMap !== null) {
            return self::$pairMap;
        }

        $map = [];
        $add = static function (array|string $penyebabList, array $tindakans, string $target) use (&$map): void {
            foreach ((array) $penyebabList as $p) {
                foreach ($tindakans as $t) {
                    $map[$p][$t] = $target;
                }
            }
        };

        $add('kesalahan pemasangan', [
            'diperbaiki', 'pemeliharaan', 'pengamanan', '', 'perbaikan', 'perbaikan sementara',
            'ganti kabel', 'ganti sr', 'perencanaan', 'perbaikan dan penyambungan',
        ], 'Kabel SR');
        $add('kesalahan pemasangan', [
            'clear temper', 'ganti kwh meter', 'app', 'ganti mcb', 'alih bidang te', 'perbaiki pengawatan oka/app',
        ], 'APP');
        $add('kesalahan pemasangan', ['penyampaian informasi'], 'IML');
        $add('kesalahan pemasangan', ['ganti nh fuse', 'ganti fuse'], 'PHB TR');
        $add('kesalahan pemasangan', ['pecah beban', 'penggantian & perbaikan'], 'Kabel JTR');

        $add(['kesalahan prosedur', 'kesalahan procedure'], [
            'diperbaiki', 'pemeliharaan', '', 'nyala sementara', 'perencanaan', 'perbaikan',
        ], 'Periksa Meter');
        $add(['kesalahan prosedur', 'kesalahan procedure'], [
            'clear temper', 'ganti kwh meter', 'app', 'ganti mcb', 'alih bidang te', 'pengaman ct/lepas ct',
        ], 'APP');
        $add(['kesalahan prosedur', 'kesalahan procedure'], ['penyampaian informasi'], 'IML');
        $add(['kesalahan prosedur', 'kesalahan procedure'], ['ganti kabel', 'pemindahan jalur sr'], 'Kabel SR');
        $add(['kesalahan prosedur', 'kesalahan procedure'], ['ganti fuse'], 'PHB TR');

        $add('gangguan tidak diketahui', ['', 'pemeliharaan', 'diperbaiki', 'perencanaan', 'pengamanan'], 'Periksa Meter');
        $add('gangguan tidak diketahui', ['clear temper', 'app', 'ganti kwh meter', 'alih bidang te', 'ganti mcb'], 'APP');
        $add('gangguan tidak diketahui', ['penyampaian informasi'], 'IML');
        $add('gangguan tidak diketahui', ['emergency naik rate nh sementara'], 'PHB TR');

        $add('overload', ['penyampaian informasi'], 'IML');
        $add('overload', [
            'ganti kwh meter', 'clear temper', 'ganti mcb', 'pemeliharaan', 'by pass', 'app',
            'nyala sementara', 'alih bidang te', 'siaga pengamanan', 'perbaikan', 'perbaikan sementara',
        ], 'APP');
        $add('overload', ['diperbaiki', 'ganti kabel'], 'Kabel SR');
        $add('overload', ['ganti fuse', 'ganti nh fuse'], 'PHB TR');

        $add('lifetime', ['diperbaiki', 'ganti kabel', 'ganti konektor'], 'Kabel SR');
        $add('lifetime', ['app', 'ganti kwh meter', 'ganti mcb', 'pemeliharaan', 'clear temper', 'perbaiki pengawatan oka/app'], 'APP');
        $add('lifetime', ['penyampaian informasi'], 'IML');
        $add('lifetime', ['ganti fuse'], 'PHB TR');

        $add('korosif / penggaraman', ['diperbaiki', 'perbaikan', 'pemeliharaan', ''], 'Drop Tegangan');
        $add('korosif / penggaraman', ['clear temper', 'app', 'alih bidang te'], 'APP');
        $add('korosif / penggaraman', ['penyampaian informasi'], 'IML');

        $add('keluhan pelanggan', ['diperbaiki', 'penyampaian informasi', 'pemeliharaan', 'pengamanan'], 'Informasi Salah');
        $add('keluhan pelanggan', ['app', 'ganti mcb', 'ganti kwh meter', 'clear temper'], 'APP');

        $add('kegagalan peralatan proteksi petir', ['diperbaiki', 'ganti mcb', 'perbaikan sementara'], 'APP');
        $add('kegagalan peralatan proteksi petir', ['penyampaian informasi'], 'IML');
        $add('kegagalan peralatan proteksi petir', ['ganti nh fuse'], 'PHB TR');

        $add('media isolasi bocor / gagal', ['penyampaian informasi'], 'IML');
        $add('media isolasi bocor / gagal', ['clear temper', 'ganti mcb'], 'APP');
        $add('media isolasi bocor / gagal', ['diperbaiki', 'pembebasan segmen', 'perencanaan'], 'Kabel SR');

        $add('koordinasi proteksi', ['diperbaiki'], 'APP');
        $add('koordinasi proteksi', ['penyampaian informasi'], 'IML');
        $add('koordinasi proteksi', ['ganti kabel'], 'Kabel SR');

        $add('longsor', ['diperbaiki', ''], 'JTR');
        $add('kendaraan', ['diperbaiki', 'pemeliharaan'], 'Kabel SR');
        $add('pohon', ['diperbaiki', ''], 'Kabel SR');
        $add('pohon', ['perbaiki sutr/twisted'], 'Kabel JTR');
        $add('binatang', ['diperbaiki'], 'Kabel SR');
        $add('kebakaran', ['diperbaiki', 'pengamanan'], 'Kabel SR');
        $add('kebakaran', ['ganti kwh meter'], 'APP');
        $add('vandalisme (perusakan oleh orang)', ['penyampaian informasi'], 'IML');
        $add('vandalisme (perusakan oleh orang)', ['diperbaiki'], 'Kabel SR');
        $add('banjir', ['diperbaiki'], 'APP');
        $add('gempa bumi', ['diperbaiki'], 'Kabel SR');

        return self::$pairMap = $map;
    }
}
