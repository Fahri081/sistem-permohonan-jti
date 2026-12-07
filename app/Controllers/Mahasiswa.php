<?php

namespace App\Controllers;

use App\Libraries\EmailNotificationService;
use App\Libraries\NotificationService;
use App\Libraries\TransaksiService;
use App\Models\BuktiFisikPermohonanModel;
use App\Models\BuktiPengambilanPermohonanModel;
use App\Models\KlasifikasiModel;
use App\Models\KomentarPermohonanModel;
use App\Models\PermohonanModel;
use App\Models\TujuanModel;
use App\Models\UserModel;
use CodeIgniter\Controller;
use CodeIgniter\Files\FileSizeUnit;

class Mahasiswa extends Controller
{
    /**
     * =====================================================
     * HELPER USER
     * =====================================================
     */
    private function getUserId(): ?int
    {
        $idUser = session('id_user');

        if ($idUser === null || $idUser === '') {
            return null;
        }

        return (int) $idUser;
    }


    /**
     * =====================================================
     * DATA NOTIFIKASI
     * =====================================================
     */
    private function notificationData(int $userId): array
    {
        $notification = new NotificationService();

        return [
            'notifications' => $notification->getForUser($userId, 5),
            'unreadCount' => $notification->unreadCount($userId),
        ];
    }


    /**
     * =====================================================
     * DASHBOARD MAHASISWA
     * =====================================================
     */
    public function index()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $permohonanModel = new PermohonanModel();

        $data['permohonan'] = $permohonanModel
            ->select(
                'permohonan.*,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 status.nama_status'
            )
            ->join(
                'tujuan',
                'tujuan.id_tujuan = permohonan.id_tujuan'
            )
            ->join(
                'klasifikasi',
                'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi',
                'left'
            )
            ->join(
                'status',
                'status.id_status = permohonan.id_status'
            )
            ->where(
                'permohonan.id_user',
                $userId
            )
            ->orderBy(
                'permohonan.id_permohonan',
                'DESC'
            )
            ->findAll();

        $data['total'] = count(
            $data['permohonan']
        );

        $data['totalDiproses'] =
            (new PermohonanModel())
                ->where(
                    'id_user',
                    $userId
                )
                ->where(
                    'id_status',
                    2
                )
                ->countAllResults();

        $data['totalSiapDiambil'] =
            (new PermohonanModel())
                ->where(
                    'id_user',
                    $userId
                )
                ->whereIn(
                    'id_status',
                    [4, 5]
                )
                ->countAllResults();

        $data = array_merge(
            $data,
            $this->notificationData($userId)
        );

        return view(
            'mahasiswa/dashboard',
            $data
        );
    }


    /**
     * =====================================================
     * DAFTAR PERMOHONAN SAYA
     * =====================================================
     */
    public function permohonan()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $permohonanModel = new PermohonanModel();

        $data['permohonan'] = $permohonanModel
            ->select(
                'permohonan.*,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 status.nama_status'
            )
            ->join(
                'tujuan',
                'tujuan.id_tujuan = permohonan.id_tujuan'
            )
            ->join(
                'klasifikasi',
                'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi',
                'left'
            )
            ->join(
                'status',
                'status.id_status = permohonan.id_status'
            )
            ->where(
                'permohonan.id_user',
                $userId
            )
            ->orderBy(
                'permohonan.id_permohonan',
                'DESC'
            )
            ->findAll();

        $data = array_merge(
            $data,
            $this->notificationData($userId)
        );

        return view(
            'mahasiswa/permohonan',
            $data
        );
    }


    /**
     * =====================================================
     * FORM AJUKAN PERMOHONAN
     * =====================================================
     */
    public function create()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $tujuanRows = (new TujuanModel())
            ->orderBy('nama_tujuan', 'ASC')
            ->findAll();

        // Hilangkan tujuan yang memiliki nama sama
        // tanpa mengubah data tujuan di database.
        $data['tujuan'] = [];
        $seenTujuan = [];

        foreach ($tujuanRows as $row) {
            $namaTujuan = trim((string) ($row['nama_tujuan'] ?? ''));

            $keyTujuan = function_exists('mb_strtolower')
                ? mb_strtolower($namaTujuan, 'UTF-8')
                : strtolower($namaTujuan);

            if ($namaTujuan === '' || isset($seenTujuan[$keyTujuan])) {
                continue;
            }

            $seenTujuan[$keyTujuan] = true;
            $data['tujuan'][] = $row;
        }

        $data['klasifikasi'] = (new KlasifikasiModel())
            ->where('is_active', 1)
            ->orderBy('id_klasifikasi', 'ASC')
            ->findAll();

        // Ambil data notifikasi agar icon/badge
        // notifikasi tetap muncul di halaman Ajukan Permohonan.
        $data = array_merge(
            $data,
            $this->notificationData($userId)
        );

        return view('mahasiswa/create', $data);
    }


    /**
     * =====================================================
     * SIMPAN PERMOHONAN BARU
     * =====================================================
     *
     * Alur baru:
     * - Mahasiswa mengisi tujuan
     * - Mahasiswa mengisi keperluan
     * - Mahasiswa dapat mengisi deskripsi
     * - Mahasiswa upload foto bukti pengumpulan
     *   berkas fisik
     *
     * Tidak ada lagi upload dokumen digital.
     */
    public function store()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $keperluan = trim(
            (string) $this->request
                ->getPost('keperluan')
        );

        $deskripsi = trim(
            (string) $this->request
                ->getPost('deskripsi')
        );

        $idTujuan = (int) $this->request
            ->getPost('id_tujuan');

        $idKlasifikasi = (int) $this->request
            ->getPost('id_klasifikasi');

        /*
         * Validasi data utama
         */
        if (
            $idTujuan <= 0 ||
            $idKlasifikasi <= 0 ||
            $keperluan === ''
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Tujuan, klasifikasi, dan keperluan wajib diisi.'
                );
        }

        /*
         * Pastikan tujuan dan klasifikasi benar-benar ada
         */
        $tujuanModel = new TujuanModel();
        $tujuanRow = $tujuanModel->find($idTujuan);

        if (!$tujuanRow) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Tujuan permohonan tidak valid.'
                );
        }

        $klasifikasiModel = new KlasifikasiModel();
        $klasifikasiRow = $klasifikasiModel
            ->where('id_klasifikasi', $idKlasifikasi)
            ->where('is_active', 1)
            ->first();

        if (!$klasifikasiRow) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Klasifikasi permohonan tidak valid atau sudah dinonaktifkan.'
                );
        }

        /*
         * Ambil semua foto bukti fisik
         */
        $buktiFisikFiles =
            $this->request
                ->getFileMultiple('foto_bukti');

        $buktiFisikFiles =
            is_array($buktiFisikFiles)
            ? $buktiFisikFiles
            : [];

        /*
         * Buang input file yang kosong
         */
        $buktiFisikFiles = array_values(
            array_filter(
                $buktiFisikFiles,
                static function ($file) {
                    return $file &&
                        $file->getError()
                        !== UPLOAD_ERR_NO_FILE;
                }
            )
        );

        /*
         * Minimal 1 foto
         */
        if (
            count($buktiFisikFiles) === 0
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Minimal upload 1 foto bukti pengumpulan berkas fisik.'
                );
        }

        /*
         * Maksimal 10 foto
         */
        $maxFoto = 10;

        if (
            count($buktiFisikFiles) >
            $maxFoto
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Maksimal ' .
                    $maxFoto .
                    ' foto bukti yang dapat diunggah.'
                );
        }

        /*
         * Format foto yang diperbolehkan
         */
        $allowedMime = [
            'image/jpeg',
            'image/png',
            'image/jpg',
            'image/webp',
        ];

        /*
         * Validasi SEMUA foto terlebih dahulu.
         * Tujuannya supaya tidak ada upload setengah jalan.
         */
        foreach ($buktiFisikFiles as $file) {

            if (
                !$file ||
                !$file->isValid() ||
                $file->hasMoved()
            ) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Salah satu foto bukti tidak dapat dibaca. Silakan pilih ulang.'
                    );
            }

            if (
                !in_array(
                    $file->getMimeType(),
                    $allowedMime,
                    true
                )
            ) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Foto bukti harus berupa JPG, JPEG, PNG, atau WEBP.'
                    );
            }

            if (
                $file->getSizeByUnit('mb') > 5
            ) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Ukuran setiap foto bukti maksimal 5 MB.'
                    );
            }
        }

        $permohonanModel =
            new PermohonanModel();

        /*
         * Simpan permohonan
         */
        $idPermohonan =
            $permohonanModel->insert(
                [
                    'id_user'        => $userId,
                    'id_tujuan'      => $idTujuan,
                    'id_klasifikasi' => $idKlasifikasi,
                    'id_status'      => 1,
                    'loop_ke'        => 1,
                    'keperluan'      => $keperluan,
                    'deskripsi'      =>
                        $deskripsi !== ''
                        ? $deskripsi
                        : null,

                    /*
                     * Kolom lama tetap diisi
                     * dengan foto pertama.
                     */
                    'bukti_fisik' => null,

                    'tanggal_pengajuan' =>
                        date(
                            'Y-m-d H:i:s'
                        ),
                ],
                true
            );

        if (!$idPermohonan) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Permohonan gagal disimpan.'
                );
        }

        /*
         * Folder penyimpanan foto
         */
        $buktiModel =
            new BuktiFisikPermohonanModel();

        $folderBukti =
            WRITEPATH .
            'uploads' .
            DIRECTORY_SEPARATOR .
            'bukti_fisik';

        if (
            !is_dir($folderBukti)
        ) {
            mkdir(
                $folderBukti,
                0750,
                true
            );
        }

        $fotoPertama = null;

        /*
         * Simpan semua foto ke tabel
         * bukti_fisik_permohonan
         */
        foreach (
            $buktiFisikFiles
            as $index => $file
        ) {
            $namaFoto =
                $file->getRandomName();

            $file->move(
                $folderBukti,
                $namaFoto
            );

            $buktiModel->insert(
                [
                    'id_permohonan' =>
                        $idPermohonan,

                    'nama_file' =>
                        $namaFoto,
                ]
            );

            if ($index === 0) {
                $fotoPertama =
                    $namaFoto;
            }
        }

        /*
         * Simpan foto pertama ke kolom lama
         */
        if (
            $fotoPertama !== null
        ) {
            $permohonanModel->update(
                $idPermohonan,
                [
                    'bukti_fisik' =>
                        $fotoPertama,
                ]
            );
        }

        /*
         * =================================================
         * NOTIFIKASI ADMIN
         * =================================================
         */
        $notification =
            new NotificationService();

        $admins = db_connect()
            ->table('users')
            ->select('id_user')
            ->where('role', 'admin')
            ->where('id_status_akun', 1)
            ->get()
            ->getResultArray();

        $namaMahasiswa =
            (string) (
                session(
                    'nama_lengkap'
                ) ?? 'Mahasiswa'
            );

        $nimMahasiswa = (string) (session('nim') ?? '');

        (new TransaksiService())->record([
            'id_permohonan'          => (int) $idPermohonan,
            'id_user'                => $userId,
            'peran_aktor'            => 'mahasiswa',
            'nama_aktor'             => $namaMahasiswa,
            'loop_ke'                => 1,
            'id_status_sebelumnya'   => null,
            'id_status_sesudahnya'   => 1,
            'nama_status_sebelumnya' => null,
            'nama_status_sesudahnya' => 'DIAJUKAN',
            'tahap'                  => 'Pengajuan Awal',
            'aksi'                   => 'AJUKAN_PERMOHONAN',
            'catatan'                => $keperluan,
        ]);

        foreach (
            $admins as $admin
        ) {
            $notification->create(
                (int) $admin['id_user'],
                'Permohonan Baru',
                $namaMahasiswa .
                ' mengajukan permohonan baru #' .
                $idPermohonan .
                '. Silakan periksa permohonan tersebut.',
                'admin/permohonan/' .
                $idPermohonan
            );
        }

        // Revisi 9: Kirim email otomatis ke Admin (Mbak Yuyun) saat mahasiswa mengajukan permohonan
        (new EmailNotificationService())->notifyAdminsNewPermohonan(
            (int) $idPermohonan,
            $namaMahasiswa,
            $nimMahasiswa,
            (string) ($klasifikasiRow['nama_klasifikasi'] ?? '-'),
            (string) ($tujuanRow['nama_tujuan'] ?? '-'),
            $keperluan
        );

        /*
         * Redirect ke detail
         */
        return redirect()
            ->to(
                site_url(
                    'mahasiswa/permohonan/' .
                    $idPermohonan
                )
            )
            ->with(
                'success',
                'Permohonan berhasil diajukan.'
            );
    }


    /**
     * =====================================================
     * DETAIL PERMOHONAN
     * =====================================================
     */
    public function show(int $id)
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        /*
         * Ambil permohonan milik mahasiswa
         */
        $permohonan =
            (new PermohonanModel())
                ->select(
                    'permohonan.*,
                     tujuan.nama_tujuan,
                     klasifikasi.nama_klasifikasi,
                     klasifikasi.kode_klasifikasi,
                     status.nama_status'
                )
                ->join(
                    'tujuan',
                    'tujuan.id_tujuan = permohonan.id_tujuan'
                )
                ->join(
                    'klasifikasi',
                    'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi',
                    'left'
                )
                ->join(
                    'status',
                    'status.id_status = permohonan.id_status'
                )
                ->where(
                    'permohonan.id_permohonan',
                    $id
                )
                ->where(
                    'permohonan.id_user',
                    $userId
                )
                ->first();

        if (!$permohonan) {
            return redirect()
                ->to(
                    site_url(
                        'mahasiswa/permohonan'
                    )
                )
                ->with(
                    'error',
                    'Permohonan tidak ditemukan.'
                );
        }

        /*
         * Ambil semua bukti fisik
         */
        $buktiFisik =
            (new BuktiFisikPermohonanModel())
                ->where(
                    'id_permohonan',
                    $id
                )
                ->orderBy(
                    'id_bukti',
                    'ASC'
                )
                ->findAll();

        /*
         * Fallback data lama
         */
        if (
            empty($buktiFisik) &&
            !empty(
            $permohonan['bukti_fisik']
        )
        ) {
            $buktiFisik = [
                [
                    'id_bukti' =>
                        null,

                    'id_permohonan' =>
                        $id,

                    'nama_file' =>
                        $permohonan[
                            'bukti_fisik'
                        ],
                ],
            ];
        }

        $totalBuktiFisik =
            count($buktiFisik);

        // Status setelah mahasiswa mengirim bukti pengambilan.
        $pendingPickupStatus = db_connect()
            ->table('status')
            ->where('nama_status', 'MENUNGGU VERIFIKASI PENGAMBILAN')
            ->get()
            ->getRowArray();

        $pendingPickupStatusId = $pendingPickupStatus
            ? (int) $pendingPickupStatus['id_status']
            : 0;

        $buktiPengambilan = (new BuktiPengambilanPermohonanModel())
            ->where('id_permohonan', $id)
            ->orderBy('id_bukti_pengambilan', 'DESC')
            ->first();

        /*
         * Progress berdasarkan status
         */
        $progress = match ((int) $permohonan['id_status']) {
            1 => 25,
            2 => 50,
            3 => 25,
            4 => 80,
            $pendingPickupStatusId => 90,
            5 => 100,
            default => 0,
        };

        $transaksiService = new TransaksiService();
        $transaksiHistory = $transaksiService->getHistory($id);
        $transaksiLoops = $transaksiService->getLoops($id);

        $komentarList = (new KomentarPermohonanModel())
            ->select('komentar_permohonan.*, users.nama_lengkap, users.role')
            ->join('users', 'users.id_user = komentar_permohonan.id_user', 'left')
            ->where('komentar_permohonan.id_permohonan', $id)
            ->whereIn('komentar_permohonan.peran_pengirim', ['mahasiswa', 'admin', 'super_admin'])
            ->orderBy('komentar_permohonan.id_komentar', 'ASC')
            ->findAll();

        /*
         * Data dikirim ke view.
         *
         * 'berkas' tetap dikirim sebagai array kosong
         * agar view lama yang masih memakai variabel
         * tersebut tidak langsung menghasilkan undefined variable.
         */
        return view(
            'mahasiswa/show',
            [
                'permohonan' =>
                    $permohonan,

                'berkas' => [],

                'buktiFisik' =>
                    $buktiFisik,

                'totalBuktiFisik' =>
                    $totalBuktiFisik,

                'buktiPengambilan' =>
                    $buktiPengambilan,

                'pendingPickupStatusId' =>
                    $pendingPickupStatusId,

                'transaksiHistory' =>
                    $transaksiHistory,

                'transaksiLoops' =>
                    $transaksiLoops,

                'komentarList' =>
                    $komentarList,

                'totalBerkas' => 0,

                'selesaiBerkas' => 0,

                'progress' =>
                    $progress,

                ...$this->notificationData(
                    $userId
                ),
            ]
        );
    }


    /**
     * =====================================================
     * UPDATE / UBAH BUKTI FISIK
     * =====================================================
     *
     * Mahasiswa dapat:
     * - mempertahankan foto lama
     * - menghapus foto lama
     * - menambahkan foto baru
     *
     * Maksimal total tetap 10 foto.
     */
    public function updateBuktiFisik(int $id)
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $permohonanModel = new PermohonanModel();

        /*
         * Pastikan permohonan memang milik
         * mahasiswa yang sedang login.
         */
        $permohonan = $permohonanModel
            ->where('id_permohonan', $id)
            ->where('id_user', $userId)
            ->first();

        if (!$permohonan) {
            return redirect()
                ->to(site_url('mahasiswa/permohonan'))
                ->with(
                    'error',
                    'Permohonan tidak ditemukan.'
                );
        }

        /*
         * Bukti fisik hanya boleh diubah
         * ketika status Diajukan atau Ditolak.
         */
        if (
            !in_array(
                (int) $permohonan['id_status'],
                [1, 3],
                true
            )
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Bukti fisik tidak dapat diubah pada status permohonan ini.'
                );
        }

        $buktiModel = new BuktiFisikPermohonanModel();

        /*
         * Ambil semua foto lama.
         */
        $existing = $buktiModel
            ->where('id_permohonan', $id)
            ->orderBy('id_bukti', 'ASC')
            ->findAll();

        /*
         * ID foto yang ingin dipertahankan.
         * Hanya ID yang benar-benar milik permohonan ini
         * yang akan dianggap valid.
         */
        $keepIds = array_map(
            'intval',
            (array) $this->request->getPost('keep_bukti')
        );

        $keptExisting = array_values(
            array_filter(
                $existing,
                static function (array $row) use ($keepIds): bool {
                    return in_array(
                        (int) $row['id_bukti'],
                        $keepIds,
                        true
                    );
                }
            )
        );

        /*
         * File tambahan.
         */
        $files = $this->request
            ->getFileMultiple('foto_bukti_tambahan');

        $files = is_array($files) ? $files : [];

        $files = array_values(
            array_filter(
                $files,
                static function ($file): bool {
                    return $file
                        && $file->getError() !== UPLOAD_ERR_NO_FILE;
                }
            )
        );

        /*
         * Validasi jumlah akhir SEBELUM menghapus foto lama.
         */
        $finalCount = count($keptExisting) + count($files);

        if ($finalCount > 10) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Maksimal total 10 foto bukti fisik.'
                );
        }

        if ($finalCount === 0) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Minimal harus ada 1 foto bukti fisik.'
                );
        }

        /*
         * Validasi seluruh file tambahan SEBELUM
         * ada foto lama yang dihapus.
         */
        $allowedMime = [
            'image/jpeg',
            'image/png',
            'image/jpg',
            'image/webp',
        ];

        foreach ($files as $file) {
            if (
                !$file->isValid()
                || $file->hasMoved()
            ) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'Salah satu foto tambahan tidak dapat dibaca.'
                    );
            }

            if (
                !in_array(
                    $file->getMimeType(),
                    $allowedMime,
                    true
                )
            ) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'Foto harus berupa JPG, JPEG, PNG, atau WEBP.'
                    );
            }

            if ($file->getSizeByUnit('mb') > 5) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'Ukuran setiap foto maksimal 5 MB.'
                    );
            }
        }

        /*
         * Folder foto.
         */
        $folder =
            WRITEPATH .
            'uploads' .
            DIRECTORY_SEPARATOR .
            'bukti_fisik';

        if (!is_dir($folder)) {
            mkdir(
                $folder,
                0750,
                true
            );
        }

        /*
         * Simpan nama file lama yang nantinya memang akan dihapus.
         * File fisik TIDAK dihapus sebelum transaksi database berhasil.
         */
        $keptIdsLookup = array_fill_keys(
            array_map(
                static fn(array $row): int => (int) $row['id_bukti'],
                $keptExisting
            ),
            true
        );

        $oldFilesToDelete = [];

        foreach ($existing as $row) {
            $idBukti = (int) $row['id_bukti'];

            if (!isset($keptIdsLookup[$idBukti])) {
                $oldFilesToDelete[] = $folder
                    . DIRECTORY_SEPARATOR
                    . $row['nama_file'];
            }
        }

        /*
         * Mulai transaksi database.
         */
        $db = db_connect();
        $db->transBegin();

        $newFilePaths = [];
        $insertedIds = [];

        try {
            /*
             * Hapus record foto lama yang tidak dipertahankan.
             * File fisiknya masih dipertahankan sementara.
             */
            foreach ($existing as $row) {
                $idBukti = (int) $row['id_bukti'];

                if (!isset($keptIdsLookup[$idBukti])) {
                    $buktiModel->delete($idBukti);
                }
            }

            /*
             * Pindahkan dan simpan foto baru.
             */
            foreach ($files as $file) {
                $namaFoto = $file->getRandomName();

                $file->move(
                    $folder,
                    $namaFoto
                );

                $newFilePaths[] = $folder
                    . DIRECTORY_SEPARATOR
                    . $namaFoto;

                $insertedId = $buktiModel->insert(
                    [
                        'id_permohonan' => $id,
                        'nama_file' => $namaFoto,
                    ],
                    true
                );

                if (!$insertedId) {
                    throw new \RuntimeException(
                        'Gagal menyimpan data foto bukti fisik.'
                    );
                }

                $insertedIds[] = (int) $insertedId;
            }

            /*
             * Ambil foto final dari database.
             */
            $finalPhotos = $buktiModel
                ->where('id_permohonan', $id)
                ->orderBy('id_bukti', 'ASC')
                ->findAll();

            if (count($finalPhotos) === 0) {
                throw new \RuntimeException(
                    'Minimal harus ada 1 foto bukti fisik.'
                );
            }

            /*
             * Update kolom legacy dengan foto pertama.
             */
            $updateData = [
                'bukti_fisik' => $finalPhotos[0]['nama_file'],
            ];

            /*
             * Jika sebelumnya ditolak,
             * setelah diperbaiki kembali ke Diproses dan loop bertambah.
             */
            $currentLoop = max(1, (int) ($permohonan['loop_ke'] ?? 1));
            $isResubmitAfterReject = ((int) $permohonan['id_status'] === 3);
            $newLoop = $isResubmitAfterReject ? ($currentLoop + 1) : $currentLoop;
            $newStatusId = $isResubmitAfterReject ? 2 : (int) $permohonan['id_status'];

            if ($isResubmitAfterReject) {
                $updateData['id_status'] = 2;
                $updateData['loop_ke'] = $newLoop;
                $updateData['keterangan_penolakan'] = null;
            }

            if (!$permohonanModel->update($id, $updateData)) {
                throw new \RuntimeException(
                    'Gagal memperbarui permohonan.'
                );
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            /*
             * Bersihkan file baru yang sempat dipindahkan
             * supaya tidak meninggalkan file yatim.
             */
            foreach ($newFilePaths as $newFilePath) {
                if (is_file($newFilePath)) {
                    @unlink($newFilePath);
                }
            }

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Bukti fisik gagal diperbarui. Tidak ada foto lama yang dihapus.'
                );
        }

        /*
         * Setelah commit sukses, baru hapus file fisik lama
         * yang memang tidak lagi digunakan.
         */
        foreach ($oldFilesToDelete as $oldPath) {
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        /*
         * Notifikasi admin.
         */
        $notification = new NotificationService();

        $admins = db_connect()
            ->table('users')
            ->select('id_user')
            ->where('role', 'admin')
            ->where('id_status_akun', 1)
            ->get()
            ->getResultArray();

        $namaMahasiswa = (string) (
            session('nama_lengkap') ?? 'Mahasiswa'
        );

        (new TransaksiService())->record([
            'id_permohonan'          => $id,
            'id_user'                => $userId,
            'peran_aktor'            => 'mahasiswa',
            'nama_aktor'             => $namaMahasiswa,
            'loop_ke'                => $newLoop,
            'id_status_sebelumnya'   => (int) $permohonan['id_status'],
            'id_status_sesudahnya'   => $newStatusId,
            'tahap'                  => $isResubmitAfterReject ? 'Perbaikan Bukti Fisik' : 'Pembaruan Bukti Fisik',
            'aksi'                   => $isResubmitAfterReject ? 'PERBAIKI_BUKTI_FISIK' : 'UPDATE_BUKTI_FISIK',
            'catatan'                => 'Mahasiswa memperbarui foto bukti fisik (' . count($finalPhotos) . ' foto).',
        ]);

        foreach ($admins as $admin) {
            $notification->create(
                (int) $admin['id_user'],
                'Bukti Fisik Diperbarui',
                $namaMahasiswa .
                ' memperbarui bukti fisik permohonan #' .
                $id .
                '. Silakan periksa kembali.',
                'admin/permohonan/' . $id
            );
        }

        (new EmailNotificationService())->notifyAdminsActivity(
            $id,
            $namaMahasiswa,
            'Bukti Fisik Diperbarui',
            $namaMahasiswa . ' memperbarui foto bukti fisik untuk permohonan #' . $id . '.'
        );

        return redirect()
            ->to(
                site_url(
                    'mahasiswa/permohonan/' . $id
                )
            )
            ->with(
                'success',
                'Bukti fisik berhasil diperbarui.'
            );
    }

    /**
     * =====================================================
     * REUPLOAD LAMA
     * =====================================================
     *
     * Method ini dipertahankan supaya route lama
     * tidak menghasilkan "method not found".
     *
     * Sistem baru menggunakan updateBuktiFisik().
     */

    /**
     * =====================================================
     * KONFIRMASI PENGAMBILAN DOKUMEN
     * =====================================================
     *
     * Mahasiswa mengunggah foto bukti pengambilan.
     * Setelah foto berhasil disimpan:
     * - Bukti otomatis dianggap diterima
     * - Status permohonan langsung menjadi Diambil
     */
    public function submitBuktiPengambilan(int $id)
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $permohonanModel = new PermohonanModel();

        /*
         * Pastikan permohonan milik mahasiswa yang login.
         */
        $permohonan = $permohonanModel
            ->where('id_permohonan', $id)
            ->where('id_user', $userId)
            ->first();

        if (!$permohonan) {
            return redirect()
                ->to(site_url('mahasiswa/permohonan'))
                ->with(
                    'error',
                    'Permohonan tidak ditemukan.'
                );
        }

        /*
         * Bukti pengambilan hanya boleh dikirim
         * ketika status permohonan = Selesai.
         *
         * 4 = Selesai
         */
        if ((int) $permohonan['id_status'] !== 4) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Bukti pengambilan hanya dapat dikirim setelah permohonan berstatus Selesai.'
                );
        }

        /*
         * Ambil beberapa foto sekaligus.
         */
        $files = $this->request
            ->getFileMultiple('bukti_pengambilan');

        if (empty($files)) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Silakan pilih minimal satu foto bukti pengambilan.'
                );
        }

        /*
         * Maksimal 10 foto.
         */
        if (count($files) > 10) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Maksimal 10 foto bukti pengambilan dalam satu kali pengiriman.'
                );
        }

        /*
         * Jenis file yang diizinkan.
         */
        $allowedMime = [
            'image/jpeg',
            'image/png',
            'image/jpg',
            'image/webp',
        ];

        /*
         * Validasi SEMUA file terlebih dahulu.
         */
        foreach ($files as $file) {

            if (
                !$file ||
                $file->getError() !== UPLOAD_ERR_OK ||
                $file->hasMoved()
            ) {
                $uploadError = $file
                    ? $file->getError()
                    : null;

                $message = match ($uploadError) {

                    UPLOAD_ERR_INI_SIZE,
                    UPLOAD_ERR_FORM_SIZE =>
                        'Ada foto yang melebihi batas ukuran upload server.',

                    UPLOAD_ERR_PARTIAL =>
                        'Ada foto yang hanya terupload sebagian. Silakan pilih ulang foto.',

                    UPLOAD_ERR_NO_FILE =>
                        'Silakan pilih minimal satu foto bukti pengambilan.',

                    default =>
                        'Ada file bukti pengambilan yang tidak valid.',
                };

                return redirect()
                    ->back()
                    ->with(
                        'error',
                        $message
                    );
            }

            if (
                !in_array(
                    $file->getMimeType(),
                    $allowedMime,
                    true
                )
            ) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'Semua foto harus berupa JPG, JPEG, PNG, atau WEBP.'
                    );
            }

            if (
                $file->getSizeByUnit('mb') > 5
            ) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'Setiap foto maksimal berukuran 5 MB.'
                    );
            }
        }

        /*
         * Folder penyimpanan.
         */
        $folder =
            WRITEPATH .
            'uploads' .
            DIRECTORY_SEPARATOR .
            'bukti_pengambilan';

        if (!is_dir($folder)) {
            mkdir(
                $folder,
                0750,
                true
            );
        }

        $buktiModel =
            new BuktiPengambilanPermohonanModel();

        $pendingPickupStatus = db_connect()
            ->table('status')
            ->where('nama_status', 'MENUNGGU VERIFIKASI PENGAMBILAN')
            ->get()
            ->getRowArray();

        if (! $pendingPickupStatus) {
            $now = date('Y-m-d H:i:s');
            db_connect()->table('status')->insert([
                'nama_status' => 'MENUNGGU VERIFIKASI PENGAMBILAN',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $pendingStatusId = (int) db_connect()->insertID();
        } else {
            $pendingStatusId = (int) $pendingPickupStatus['id_status'];
        }

        /*
         * Simpan semua foto dengan status menunggu verifikasi admin (Tahap 4).
         */
        foreach ($files as $file) {

            $namaFile =
                $file->getRandomName();

            $file->move(
                $folder,
                $namaFile
            );

            $buktiModel->insert(
                [
                    'id_permohonan'     => $id,
                    'nama_file'         => $namaFile,
                    'status_verifikasi' => 'menunggu',
                    'keterangan'        => 'Bukti pengambilan diunggah mahasiswa, menunggu verifikasi admin.',
                ]
            );
        }

        /*
         * Ubah status menjadi MENUNGGU VERIFIKASI PENGAMBILAN (Tahap 4)
         */
        $updated =
            $permohonanModel->update(
                $id,
                [
                    'id_status' => $pendingStatusId,
                ]
            );

        if (!$updated) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Foto berhasil diunggah tetapi status permohonan gagal diperbarui.'
                );
        }

        $jumlahFoto =
            count($files);

        $namaMahasiswa = (string) (session('nama_lengkap') ?? 'Mahasiswa');
        $currentLoop = max(1, (int) ($permohonan['loop_ke'] ?? 1));

        (new TransaksiService())->record([
            'id_permohonan'          => $id,
            'id_user'                => $userId,
            'peran_aktor'            => 'mahasiswa',
            'nama_aktor'             => $namaMahasiswa,
            'loop_ke'                => $currentLoop,
            'id_status_sebelumnya'   => (int) $permohonan['id_status'],
            'id_status_sesudahnya'   => $pendingStatusId,
            'nama_status_sebelumnya' => 'SELESAI',
            'nama_status_sesudahnya' => 'MENUNGGU VERIFIKASI PENGAMBILAN',
            'tahap'                  => 'Tahap 4 - Upload Bukti Pengambilan',
            'aksi'                   => 'UPLOAD_BUKTI_PENGAMBILAN',
            'catatan'                => $jumlahFoto . ' foto bukti pengambilan dikirim mahasiswa.',
        ]);

        $notification = new NotificationService();
        $admins = db_connect()
            ->table('users')
            ->select('id_user')
            ->where('role', 'admin')
            ->where('id_status_akun', 1)
            ->get()
            ->getResultArray();

        foreach ($admins as $adm) {
            $notification->create(
                (int) $adm['id_user'],
                'Verifikasi Bukti Pengambilan',
                $namaMahasiswa . ' mengirim ' . $jumlahFoto . ' foto bukti pengambilan untuk permohonan #' . $id . '.',
                'admin/permohonan/' . $id
            );
        }

        (new EmailNotificationService())->notifyAdminsActivity(
            $id,
            $namaMahasiswa,
            'Bukti Pengambilan Menunggu Verifikasi',
            $namaMahasiswa . ' mengunggah ' . $jumlahFoto . ' foto bukti pengambilan pada permohonan #' . $id . '. Silakan verifikasi di tahap 4.'
        );

        /*
         * Redirect kembali ke detail permohonan.
         */
        return redirect()
            ->to(
                site_url(
                    'mahasiswa/permohonan/' .
                    $id
                )
            )
            ->with(
                'success',
                $jumlahFoto .
                ' foto bukti pengambilan berhasil dikirim. Menunggu verifikasi admin.'
            );
    }

    public function reupload(int $id)
    {
        return redirect()
            ->to(
                site_url(
                    'mahasiswa/permohonan/' .
                    $id
                )
            )
            ->with(
                'error',
                'Fitur pengajuan ulang dokumen digital sudah tidak digunakan. Silakan gunakan fitur Ubah Bukti Fisik.'
            );
    }


    /**
     * =====================================================
     * PROFIL MAHASISWA
     * =====================================================
     */
    public function profil()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $user =
            (new UserModel())
                ->find($userId);

        if (
            !$user ||
            $user['role'] !==
            'mahasiswa'
        ) {
            return redirect()
                ->to(
                    site_url('mahasiswa')
                )
                ->with(
                    'error',
                    'Data profil tidak ditemukan.'
                );
        }

        return view(
            'mahasiswa/profil',
            [
                'user' => $user,

                ...$this->notificationData(
                    $userId
                ),
            ]
        );
    }


    /**
     * =====================================================
     * UPDATE PROFIL MAHASISWA
     * =====================================================
     */
    public function updateProfil()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $nama =
            trim(
                (string) $this->request
                    ->getPost(
                        'nama_lengkap'
                    )
            );

        $email =
            trim(
                (string) $this->request
                    ->getPost(
                        'email'
                    )
            );

        $noHp =
            trim(
                (string) $this->request
                    ->getPost(
                        'no_hp'
                    )
            );

        if (
            $nama === '' ||
            $email === ''
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Nama lengkap dan email wajib diisi.'
                );
        }

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Format email tidak valid.'
                );
        }

        $userModel =
            new UserModel();

        $existing =
            $userModel
                ->where(
                    'email',
                    $email
                )
                ->where(
                    'id_user !=',
                    $userId
                )
                ->first();

        if ($existing) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Email tersebut sudah digunakan akun lain.'
                );
        }

        $userModel->update(
            $userId,
            [
                'nama_lengkap' =>
                    $nama,

                'email' =>
                    $email,

                'no_hp' =>
                    $noHp !== ''
                    ? $noHp
                    : null,
            ]
        );

        session()->set(
            [
                'nama_lengkap' =>
                    $nama,
            ]
        );

        return redirect()
            ->to(
                site_url(
                    'mahasiswa/profil'
                )
            )
            ->with(
                'success',
                'Profil berhasil diperbarui.'
            );
    }
    /**
     * =====================================================
     * UPDATE FOTO PROFIL MAHASISWA
     * =====================================================
     */
    public function updateFotoProfil()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $file = $this->request->getFile('foto_profil');

        // Pastikan file memang dipilih
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()
                ->to(site_url('mahasiswa/profil'))
                ->with(
                    'error',
                    'Silakan pilih foto terlebih dahulu.'
                );
        }

        // Validasi upload
        if (!$file->isValid() || $file->hasMoved()) {
            return redirect()
                ->to(site_url('mahasiswa/profil'))
                ->with(
                    'error',
                    'Foto tidak dapat dibaca. Silakan pilih foto lain.'
                );
        }

        // Maksimal 2 MB
        if ($file->getSize() > (2 * 1024 * 1024)) {
            return redirect()
                ->to(site_url('mahasiswa/profil'))
                ->with(
                    'error',
                    'Ukuran foto maksimal 2 MB.'
                );
        }

        // Format yang diperbolehkan
        $allowedMime = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        $mimeType = strtolower(
            (string) $file->getMimeType()
        );

        if (!in_array($mimeType, $allowedMime, true)) {
            return redirect()
                ->to(site_url('mahasiswa/profil'))
                ->with(
                    'error',
                    'Format foto harus JPG, JPEG, PNG, atau WEBP.'
                );
        }

        $userModel = new UserModel();

        $user = $userModel->find($userId);

        if (!$user || $user['role'] !== 'mahasiswa') {
            return redirect()
                ->to(site_url('mahasiswa'))
                ->with(
                    'error',
                    'Data profil tidak ditemukan.'
                );
        }

        /*
         * Folder penyimpanan foto profil
         */
        $folder = FCPATH . 'uploads/profil';

        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        /*
         * Nama file acak agar aman dan tidak bentrok
         */
        $namaFileBaru = $file->getRandomName();

        /*
         * Simpan file ke:
         * public/uploads/profil/
         */
        if (!$file->move($folder, $namaFileBaru)) {
            return redirect()
                ->to(site_url('mahasiswa/profil'))
                ->with(
                    'error',
                    'Gagal menyimpan foto profil.'
                );
        }

        /*
         * Nama foto lama
         */
        $namaFileLama = trim(
            (string) ($user['foto_profil'] ?? '')
        );

        /*
         * Update database
         */
        $updated = $userModel->update(
            $userId,
            [
                'foto_profil' => $namaFileBaru,
            ]
        );

        if (!$updated) {

            // Hapus foto baru jika database gagal di-update
            $fileBaru = $folder . DIRECTORY_SEPARATOR . $namaFileBaru;

            if (is_file($fileBaru)) {
                @unlink($fileBaru);
            }

            return redirect()
                ->to(site_url('mahasiswa/profil'))
                ->with(
                    'error',
                    'Gagal memperbarui foto profil.'
                );
        }

        /*
         * Hapus foto lama setelah
         * database berhasil diperbarui
         */
        if ($namaFileLama !== '') {

            $fileLama = $folder
                . DIRECTORY_SEPARATOR
                . basename($namaFileLama);

            if (is_file($fileLama)) {
                @unlink($fileLama);
            }
        }

        /*
         * Simpan ke session supaya topbar
         * bisa langsung menggunakan foto baru.
         */
        session()->set([
            'foto_profil' => $namaFileBaru,
        ]);

        return redirect()
            ->to(site_url('mahasiswa/profil'))
            ->with(
                'success',
                'Foto profil berhasil diperbarui.'
            );
    }

    /**
     * =====================================================
     * PENGATURAN AKUN
     * =====================================================
     */
    public function pengaturan()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        return view(
            'mahasiswa/pengaturan',
            [
                ...$this->notificationData(
                    $userId
                ),
            ]
        );
    }


    /**
     * =====================================================
     * UPDATE PASSWORD
     * =====================================================
     */
    public function updatePassword()
    {
        $userId = $this->getUserId();

        if (!$userId) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $passwordLama =
            (string) $this->request
                ->getPost(
                    'password_lama'
                );

        $passwordBaru =
            (string) $this->request
                ->getPost(
                    'password_baru'
                );

        $konfirmasi =
            (string) $this->request
                ->getPost(
                    'konfirmasi_password'
                );

        if (
            $passwordLama === '' ||
            $passwordBaru === '' ||
            $konfirmasi === ''
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Semua kolom password wajib diisi.'
                );
        }

        if (
            strlen($passwordBaru) <
            6
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Password baru minimal 6 karakter.'
                );
        }

        if (
            $passwordBaru !==
            $konfirmasi
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Konfirmasi password tidak sama.'
                );
        }

        $userModel =
            new UserModel();

        $user =
            $userModel->find(
                $userId
            );

        if (
            !$user ||
            !password_verify(
                $passwordLama,
                $user['password']
            )
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Password lama yang kamu masukkan salah.'
                );
        }

        $userModel->update(
            $userId,
            [
                'password' =>
                    password_hash(
                        $passwordBaru,
                        PASSWORD_DEFAULT
                    ),
            ]
        );

        return redirect()
            ->to(
                site_url(
                    'mahasiswa/pengaturan'
                )
            )
            ->with(
                'success',
                'Password berhasil diubah.'
            );
    }

    /**
     * =====================================================
     * KOMENTAR / PESAN MAHASISWA KE ADMIN
     * =====================================================
     */
    public function postKomentar(int $id)
    {
        $userId = $this->getUserId();

        if (! $userId) {
            return redirect()
                ->to('/login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $komentarText = trim((string) $this->request->getPost('komentar'));

        if ($komentarText === '') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Pesan atau komentar tidak boleh kosong.');
        }

        $permohonan = (new PermohonanModel())
            ->select('permohonan.*, status.nama_status')
            ->join('status', 'status.id_status = permohonan.id_status')
            ->where('permohonan.id_permohonan', $id)
            ->where('permohonan.id_user', $userId)
            ->first();

        if (! $permohonan) {
            return redirect()
                ->to(site_url('mahasiswa/permohonan'))
                ->with('error', 'Permohonan tidak ditemukan.');
        }

        $namaMahasiswa = (string) (session('nama_lengkap') ?? 'Mahasiswa');

        (new KomentarPermohonanModel())->insert([
            'id_permohonan'  => $id,
            'id_user'        => $userId,
            'peran_pengirim' => 'mahasiswa',
            'komentar'       => $komentarText,
        ]);

        (new TransaksiService())->record([
            'id_permohonan'          => $id,
            'id_user'                => $userId,
            'peran_aktor'            => 'mahasiswa',
            'nama_aktor'             => $namaMahasiswa,
            'loop_ke'                => max(1, (int) ($permohonan['loop_ke'] ?? 1)),
            'id_status_sebelumnya'   => (int) $permohonan['id_status'],
            'id_status_sesudahnya'   => (int) $permohonan['id_status'],
            'nama_status_sebelumnya' => (string) ($permohonan['nama_status'] ?? ''),
            'nama_status_sesudahnya' => (string) ($permohonan['nama_status'] ?? ''),
            'tahap'                  => 'Komentar (Mahasiswa)',
            'aksi'                   => 'KOMENTAR_MAHASISWA',
            'catatan'                => $komentarText,
        ]);

        $notification = new NotificationService();
        $admins = db_connect()
            ->table('users')
            ->select('id_user')
            ->where('role', 'admin')
            ->where('id_status_akun', 1)
            ->get()
            ->getResultArray();

        $judul = 'Pesan Baru dari Mahasiswa';
        $pesan = $namaMahasiswa . ' mengirim pesan pada permohonan #' . $id . ': "' . $komentarText . '"';

        foreach ($admins as $adm) {
            $notification->create(
                (int) $adm['id_user'],
                $judul,
                $pesan,
                'admin/permohonan/' . $id
            );
        }

        (new EmailNotificationService())->notifyAdminsActivity(
            $id,
            $namaMahasiswa,
            $judul,
            $pesan
        );

        return redirect()
            ->back()
            ->with('success', 'Pesan berhasil dikirim ke Admin.');
    }
}