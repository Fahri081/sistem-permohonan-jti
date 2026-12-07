<?php

namespace App\Models;

use CodeIgniter\Model;

class RiwayatLaporanModel extends Model
{
    protected $table = 'riwayat_laporan';
    protected $primaryKey = 'id_riwayat_laporan';
    protected $allowedFields = [
        'id_user',
        'judul_laporan',
        'tanggal_mulai',
        'tanggal_akhir',
        'id_klasifikasi',
        'total_permohonan',
        'total_transaksi',
        'ringkasan_json',
        'created_at',
    ];
    protected $useTimestamps = false;
    protected $returnType = 'array';
}
