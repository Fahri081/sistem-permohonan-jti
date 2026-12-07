<?php

namespace App\Models;

use CodeIgniter\Model;

class KomentarPermohonanModel extends Model
{
    protected $table = 'komentar_permohonan';
    protected $primaryKey = 'id_komentar';
    protected $allowedFields = [
        'id_permohonan',
        'id_user',
        'peran_pengirim',
        'komentar',
    ];
    protected $useTimestamps = true;
    protected $returnType = 'array';
}
