<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model mapped to the rekapitulasi_gangguan_individu_2026 table.
 */
class Gangguan extends Model
{
    protected $table = 'rekapitulasi_gangguan_individu_2026';

    protected $primaryKey = 'no';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'no',
        'posko',
        'no_lapor',
        'tgl_jam_lapor',
        'tgl_jam_datang',
        'tgl_jam_nyala',
        'durasi_response_time',
        'durasi_recovery_time',
        'durasi_penugasan_regu',
        'durasi_perjalanan_regu',
        'jarak_closing_m',
        'dispatch_oleh',
        'idpel_no_meter',
        'nama_pelapor',
        'alamat_pelapor',
        'no_telp_pelapor',
        'keterangan_pelapor',
        'sumber_lapor',
        'diselesaikan_oleh',
        'status',
        'referensi_marking',
        'kode_gangguan',
        'jenis_gangguan',
        'penyebab',
        'tindakan',
        'keterangan_batal',
        'batal_oleh',
        'keterangan_marking',
    ];

    protected $casts = [
        'no' => 'integer',
        'jarak_closing_m' => 'integer',
        'tgl_jam_lapor' => 'datetime',
        'tgl_jam_datang' => 'datetime',
        'tgl_jam_nyala' => 'datetime',
    ];
}
