<?php

namespace App\Controllers;

use App\Libraries\EmailNotificationService;
use App\Libraries\NotificationService;
use App\Libraries\PimpinanRole;
use App\Libraries\TransaksiService;
use App\Models\BerkasPermohonanModel;
use App\Models\BuktiFisikPermohonanModel;
use App\Models\BuktiPengambilanPermohonanModel;
use App\Models\KomentarPermohonanModel;
use App\Models\PermohonanModel;
use App\Models\StatusModel;
use CodeIgniter\Controller;

class Pimpinan extends Controller
{
    public function index()
    {
        $role = (string) session('role');
        $targetName = PimpinanRole::targetName($role);

        if ($targetName === null) {
            return redirect()->to('/login')->with('error', 'Peran pimpinan tidak valid.');
        }

        $targetCondition = 'LOWER(TRIM(tujuan.nama_tujuan)) = '
            . db_connect()->escape(strtolower($targetName));

        $buildQuery = static function () use ($targetCondition) {
            return db_connect()
                ->table('permohonan')
                ->join('users', 'users.id_user = permohonan.id_user')
                ->join('tujuan', 'tujuan.id_tujuan = permohonan.id_tujuan')
                ->join('klasifikasi', 'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi', 'left')
                ->join('status', 'status.id_status = permohonan.id_status')
                ->where($targetCondition, null, false);
        };

        $statusCounts = $buildQuery()
            ->select('LOWER(TRIM(status.nama_status)) AS status_key, COUNT(*) AS total', false)
            ->groupBy('status_key')
            ->get()
            ->getResultArray();

        $statistik = [
            'total'    => 0,
            'diajukan' => 0,
            'diproses' => 0,
            'selesai'  => 0,
            'diambil'  => 0,
        ];

        foreach ($statusCounts as $row) {
            $count = (int) $row['total'];
            $statistik['total'] += $count;

            $key = match ($row['status_key']) {
                'diajukan' => 'diajukan',
                'diproses' => 'diproses',
                'selesai'  => 'selesai',
                'diambil'  => 'diambil',
                default    => null,
            };

            if ($key !== null) {
                $statistik[$key] = $count;
            }
        }

        $keyword = trim((string) $this->request->getGet('keyword'));
        $statusFilter = trim((string) $this->request->getGet('status'));
        $query = $buildQuery()
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.nim,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 status.nama_status'
            );

        if ($keyword !== '') {
            $query->groupStart()
                ->like('users.nama_lengkap', $keyword)
                ->orLike('users.nim', $keyword)
                ->orLike('klasifikasi.nama_klasifikasi', $keyword)
                ->orLike('permohonan.keperluan', $keyword)
                ->groupEnd();
        }

        if ($statusFilter !== '' && ctype_digit($statusFilter)) {
            $query->where('permohonan.id_status', (int) $statusFilter);
        }

        $permohonan = $query
            ->orderBy('permohonan.id_permohonan', 'DESC')
            ->get()
            ->getResultArray();

        return view('pimpinan/index', [
            'permohonan'   => $permohonan,
            'statistik'    => $statistik,
            'statusList'   => (new StatusModel())->orderBy('id_status', 'ASC')->findAll(),
            'keyword'      => $keyword,
            'statusFilter' => $statusFilter,
            'role'         => $role,
            'targetName'   => $targetName,
        ]);
    }

    public function show(int $id)
    {
        $role = (string) session('role');
        $targetName = PimpinanRole::targetName($role);

        if ($targetName === null) {
            return redirect()->to('/pimpinan')->with('error', 'Dokumen tidak ditemukan atau bukan ditujukan untuk peran Anda.');
        }

        $permohonan = (new PermohonanModel())
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.nim,
                 users.email,
                 users.no_hp,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 klasifikasi.kode_klasifikasi,
                 status.nama_status'
            )
            ->join('users', 'users.id_user = permohonan.id_user')
            ->join('tujuan', 'tujuan.id_tujuan = permohonan.id_tujuan')
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi', 'left')
            ->join('status', 'status.id_status = permohonan.id_status')
            ->where('permohonan.id_permohonan', $id)
            ->where(
                'LOWER(TRIM(tujuan.nama_tujuan)) = ' . db_connect()->escape(strtolower($targetName)),
                null,
                false
            )
            ->first();

        if (! $permohonan) {
            return redirect()
                ->to('/pimpinan')
                ->with('error', 'Dokumen tidak ditemukan atau bukan ditujukan untuk peran Anda.');
        }

        $buktiFisik = (new BuktiFisikPermohonanModel())
            ->where('id_permohonan', $id)
            ->orderBy('id_bukti', 'ASC')
            ->findAll();

        if (empty($buktiFisik) && ! empty($permohonan['bukti_fisik'])) {
            $buktiFisik[] = [
                'id_bukti'       => null,
                'id_permohonan'  => $id,
                'nama_file'      => $permohonan['bukti_fisik'],
            ];
        }

        return view('pimpinan/show', [
            'permohonan'       => $permohonan,
            'berkas'           => (new BerkasPermohonanModel())->where('id_permohonan', $id)->findAll(),
            'buktiFisik'       => $buktiFisik,
            'buktiPengambilan' => (new BuktiPengambilanPermohonanModel())
                ->where('id_permohonan', $id)
                ->orderBy('id_bukti_pengambilan', 'ASC')
                ->findAll(),
            'transaksiHistory' => (new TransaksiService())->getHistory($id),
            'transaksiLoops'   => (new TransaksiService())->getLoops($id),
            'komentarList'     => (new KomentarPermohonanModel())
                ->select('komentar_permohonan.*, users.nama_lengkap, users.role')
                ->join('users', 'users.id_user = komentar_permohonan.id_user', 'left')
                ->where('komentar_permohonan.id_permohonan', $id)
                ->orderBy('komentar_permohonan.id_komentar', 'ASC')
                ->findAll(),
            'canExecute'       => false,
            'canComment'       => true,
            'viewContext'      => 'pimpinan',
            'komentarActionUrl' => site_url('pimpinan/permohonan/' . $id . '/komentar'),
        ]);
    }

    public function postKomentar(int $id)
    {
        $role = (string) session('role');
        $targetName = PimpinanRole::targetName($role);

        if ($targetName === null) {
            return redirect()->to('/login')->with('error', 'Peran pimpinan tidak valid.');
        }

        $permohonan = (new PermohonanModel())
            ->select('permohonan.*, tujuan.nama_tujuan, status.nama_status')
            ->join('tujuan', 'tujuan.id_tujuan = permohonan.id_tujuan')
            ->join('status', 'status.id_status = permohonan.id_status')
            ->where('permohonan.id_permohonan', $id)
            ->where(
                'LOWER(TRIM(tujuan.nama_tujuan)) = ' . db_connect()->escape(strtolower($targetName)),
                null,
                false
            )
            ->first();

        if (! $permohonan) {
            return redirect()
                ->to('/pimpinan')
                ->with('error', 'Dokumen tidak ditemukan atau bukan ditujukan untuk peran Anda.');
        }

        $komentarText = trim((string) $this->request->getPost('komentar'));

        if ($komentarText === '') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Komentar tidak boleh kosong.');
        }

        $senderId = (int) session('id_user');
        $senderName = (string) (session('nama_lengkap') ?? strtoupper($role));
        $roleLabel = $targetName;
        $db = db_connect();
        $db->transBegin();

        $saved = (new KomentarPermohonanModel())->insert([
            'id_permohonan'  => $id,
            'id_user'        => $senderId,
            'peran_pengirim' => $role,
            'komentar'       => $komentarText,
        ]);

        if ($saved === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal menyimpan komentar.');
        }

        $recorded = (new TransaksiService())->record([
            'id_permohonan'          => $id,
            'id_user'                => $senderId,
            'peran_aktor'            => $role,
            'nama_aktor'             => $senderName,
            'loop_ke'                => max(1, (int) ($permohonan['loop_ke'] ?? 1)),
            'id_status_sebelumnya'   => (int) $permohonan['id_status'],
            'id_status_sesudahnya'   => (int) $permohonan['id_status'],
            'nama_status_sebelumnya' => (string) ($permohonan['nama_status'] ?? ''),
            'nama_status_sesudahnya' => (string) ($permohonan['nama_status'] ?? ''),
            'tahap'                  => 'Catatan Internal Pimpinan (' . $roleLabel . ')',
            'aksi'                   => 'KOMENTAR_' . strtoupper($role),
            'catatan'                => $komentarText,
        ]);

        if (! $recorded) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal mencatat riwayat komentar.');
        }

        if (! $db->transCommit() || ! $db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal menyimpan komentar.');
        }

        $notification = new NotificationService();
        $admins = $db->table('users')
            ->select('id_user')
            ->where('role', 'admin')
            ->where('id_status_akun', 1)
            ->get()
            ->getResultArray();

        $title = 'Catatan Internal dari ' . $roleLabel;
        $message = $senderName . ' (' . $roleLabel . ') mengomentari permohonan #' . $id . ': "' . $komentarText . '"';

        foreach ($admins as $admin) {
            if (! $notification->create(
                (int) $admin['id_user'],
                $title,
                $message,
                'admin/permohonan/' . $id
            )) {
                log_message('error', 'Gagal mengirim notifikasi pimpinan untuk permohonan #{id} ke user #{user}.', [
                    'id'   => $id,
                    'user' => $admin['id_user'],
                ]);
            }
        }

        $emailSent = (new EmailNotificationService())->notifyAdminsActivity(
            $id,
            $senderName,
            $title,
            $message
        );

        if (! $emailSent) {
            log_message('warning', 'Gagal mengirim email catatan pimpinan untuk permohonan #{id}.', [
                'id' => $id,
            ]);
        }

        return redirect()
            ->to(site_url('pimpinan/permohonan/' . $id))
            ->with('success', 'Catatan internal berhasil dikirim.');
    }
}
