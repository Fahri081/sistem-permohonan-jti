<?php

namespace App\Models;

use CodeIgniter\Model;

class TransaksiPermohonanModel extends Model
{
    protected $table = 'transaksi_permohonan';
    protected $primaryKey = 'id_transaksi';
    protected $allowedFields = [
        'id_permohonan',
        'id_user',
        'peran_aktor',
        'nama_aktor',
        'loop_ke',
        'id_status_sebelumnya',
        'id_status_sesudahnya',
        'nama_status_sebelumnya',
        'nama_status_sesudahnya',
        'tahap',
        'aksi',
        'catatan',
        'created_at',
    ];
    protected $useTimestamps = false;
    protected $returnType = 'array';
}
