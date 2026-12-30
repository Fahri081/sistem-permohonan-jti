<?php

namespace App\Controllers;

use App\Libraries\EmailNotificationService;
use App\Libraries\NotificationService;
use App\Libraries\TransaksiService;
use App\Models\BerkasPermohonanModel;
use App\Models\BuktiFisikPermohonanModel;
use App\Models\BuktiPengambilanPermohonanModel;
use App\Models\KlasifikasiModel;
use App\Models\KomentarPermohonanModel;
use App\Models\PermohonanModel;
use App\Models\RiwayatLaporanModel;
use App\Models\TransaksiPermohonanModel;
use App\Models\UserModel;
use CodeIgniter\Controller;

class Admin extends Controller
{
    private function isReadOnlyViewer(): bool
    {
        return in_array(
            (string) (session('role') ?? ''),
            ['kajur', 'sekjur', 'kps_sib', 'kps_ti'],
            true
        );
    }

    /**
     * =====================================================
     * DASHBOARD ADMIN
     * =====================================================
     */
    public function index()
    {
        $permohonan = new PermohonanModel();

        /*
         * =====================================================
         * DATA PERMOHONAN TERBARU
         * =====================================================
         */
        $data['permohonan'] = $permohonan
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.nim,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 status.nama_status'
            )
            ->join(
                'users',
                'users.id_user = permohonan.id_user'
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
            ->orderBy(
                'permohonan.id_permohonan',
                'DESC'
            )
            ->findAll();

        /*
         * =====================================================
         * STATUS MENUNGGU VERIFIKASI PENGAMBILAN
         * =====================================================
         */
        $pendingPickupStatus = db_connect()
            ->table('status')
            ->where(
                'nama_status',
                'MENUNGGU VERIFIKASI PENGAMBILAN'
            )
            ->get()
            ->getRowArray();

        $pendingPickupStatusId = $pendingPickupStatus
            ? (int) $pendingPickupStatus['id_status']
            : 0;

        /*
         * =====================================================
         * STATISTIK
         *
         * 1 = Diajukan
         * 2 = Diproses
         * 3 = Ditolak
         * 4 = Selesai
         * 5 = Diambil
         * =====================================================
         */
        $data['statistik'] = [
            'total' => (new PermohonanModel())
                ->countAll(),

            'diajukan' => (new PermohonanModel())
                ->where('id_status', 1)
                ->countAllResults(),

            'diproses' => (new PermohonanModel())
                ->where('id_status', 2)
                ->countAllResults(),

            'ditolak' => (new PermohonanModel())
                ->where('id_status', 3)
                ->countAllResults(),

            'selesai' => (new PermohonanModel())
                ->where('id_status', 4)
                ->countAllResults(),

            'diambil' => (new PermohonanModel())
                ->where('id_status', 5)
                ->countAllResults(),

            'menunggu_pengambilan' => 0,
        ];

        /*
         * =====================================================
         * HITUNG MENUNGGU VERIFIKASI PENGAMBILAN
         * =====================================================
         */
        if ($pendingPickupStatusId > 0) {
            $data['statistik']['menunggu_pengambilan'] =
                (new PermohonanModel())
                    ->where(
                        'id_status',
                        $pendingPickupStatusId
                    )
                    ->countAllResults();
        }

        /*
         * Kirim ID status ke dashboard
         * agar tombol "Verifikasi Pengambilan"
         * bisa mengarah ke filter yang benar.
         */
        $data['pendingPickupStatusId'] = $pendingPickupStatusId;

        /*
         * =====================================================
         * LIMA AKTIVITAS TERBARU
         * =====================================================
         */
        $data['aktivitas'] = array_slice(
            $data['permohonan'],
            0,
            5
        );

        /*
         * =====================================================
         * PERMOHONAN PERLU PERHATIAN
         *
         * Diajukan:
         * - Menunggu pemeriksaan admin
         *
         * Menunggu Verifikasi Pengambilan:
         * - Menunggu pemeriksaan bukti pengambilan
         * =====================================================
         */
        $perluPerhatian = array_filter(
            $data['permohonan'],
            static function (array $item) use ($pendingPickupStatusId): bool {
                $statusId = (int) ($item['id_status'] ?? 0);

                return $statusId === 1
                    || (
                        $pendingPickupStatusId > 0
                        && $statusId === $pendingPickupStatusId
                    );
            }
        );

        usort(
            $perluPerhatian,
            static function (array $a, array $b) use ($pendingPickupStatusId): int {
                $statusA = (int) ($a['id_status'] ?? 0);
                $statusB = (int) ($b['id_status'] ?? 0);

                $priorityA = $statusA === $pendingPickupStatusId ? 1 : 2;
                $priorityB = $statusB === $pendingPickupStatusId ? 1 : 2;

                if ($priorityA !== $priorityB) {
                    return $priorityA <=> $priorityB;
                }

                return (int) ($b['id_permohonan'] ?? 0)
                    <=> (int) ($a['id_permohonan'] ?? 0);
            }
        );

        $data['perluPerhatian'] = array_slice(
            array_values($perluPerhatian),
            0,
            5
        );
        $data['isReadOnly'] = $this->isReadOnlyViewer();

        return view(
            'admin/dashboard',
            $data
        );
    }

    /**
     * =====================================================
     * SEMUA PERMOHONAN
     * =====================================================
     */
    public function all()
    {
        $permohonanModel = new PermohonanModel();

        /*
         * =====================================================
         * FILTER DARI URL
         * =====================================================
         */
        $keyword = trim(
            (string) $this->request->getGet('keyword')
        );

        $statusFilter = trim(
            (string) $this->request->getGet('status')
        );

        $klasifikasiFilter = trim(
            (string) $this->request->getGet('klasifikasi')
        );

        /*
         * =====================================================
         * STATUS MENUNGGU VERIFIKASI PENGAMBILAN
         * =====================================================
         */
        $pendingPickupStatus = db_connect()
            ->table('status')
            ->where(
                'nama_status',
                'MENUNGGU VERIFIKASI PENGAMBILAN'
            )
            ->get()
            ->getRowArray();

        $pendingPickupStatusId = $pendingPickupStatus
            ? (int) $pendingPickupStatus['id_status']
            : 0;

        /*
         * =====================================================
         * STATISTIK GLOBAL
         *
         * Statistik ini TIDAK BOLEH terkena filter.
         * =====================================================
         */
        $statistik = [
            'total' => (new PermohonanModel())
                ->countAll(),

            'diajukan' => (new PermohonanModel())
                ->where('id_status', 1)
                ->countAllResults(),

            'diproses' => (new PermohonanModel())
                ->where('id_status', 2)
                ->countAllResults(),

            'ditolak' => (new PermohonanModel())
                ->where('id_status', 3)
                ->countAllResults(),

            'selesai' => (new PermohonanModel())
                ->where('id_status', 4)
                ->countAllResults(),

            'diambil' => (new PermohonanModel())
                ->where('id_status', 5)
                ->countAllResults(),

            'menunggu_pengambilan' => 0,
        ];

        /*
         * Hitung status menunggu verifikasi pengambilan
         */
        if ($pendingPickupStatus) {
            $statistik['menunggu_pengambilan'] =
                (new PermohonanModel())
                    ->where(
                        'id_status',
                        (int) $pendingPickupStatus['id_status']
                    )
                    ->countAllResults();
        }

        /*
         * =====================================================
         * QUERY UTAMA DAFTAR PERMOHONAN
         *
         * Query ini BOLEH terkena filter.
         * =====================================================
         */
        $builder = $permohonanModel
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.nim,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 status.nama_status'
            )
            ->join(
                'users',
                'users.id_user = permohonan.id_user'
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
            );

        /*
         * =====================================================
         * SEARCH
         * =====================================================
         */
        if ($keyword !== '') {
            $builder
                ->groupStart()
                ->like(
                    'users.nama_lengkap',
                    $keyword
                )
                ->orLike(
                    'users.nim',
                    $keyword
                )
                ->orLike(
                    'permohonan.id_permohonan',
                    $keyword
                )
                ->orLike(
                    'tujuan.nama_tujuan',
                    $keyword
                )
                ->orLike(
                    'klasifikasi.nama_klasifikasi',
                    $keyword
                )
                ->orLike(
                    'status.nama_status',
                    $keyword
                )
                ->groupEnd();
        }

        /*
         * =====================================================
         * FILTER STATUS
         * =====================================================
         */
        $allowedStatusFilters = [
            '1',
            '2',
            '3',
            '4',
            '5',
        ];

        if ($pendingPickupStatus) {
            $allowedStatusFilters[] =
                (string) $pendingPickupStatus['id_status'];
        }

        if (
            $statusFilter !== '' &&
            in_array(
                $statusFilter,
                $allowedStatusFilters,
                true
            )
        ) {
            $builder->where(
                'permohonan.id_status',
                (int) $statusFilter
            );
        }

        if ($klasifikasiFilter !== '' && ctype_digit($klasifikasiFilter)) {
            $builder->where(
                'permohonan.id_klasifikasi',
                (int) $klasifikasiFilter
            );
        }

        /*
         * =====================================================
         * PAGINATION HASIL FILTER
         * =====================================================
         */
        $page = max(1, (int) $this->request->getGet('page'));
        $perPage = 10;
        $totalFiltered = (clone $builder)->countAllResults(false);
        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        $currentPage = min($page, $totalPages);

        $data['permohonan'] = $builder
            ->orderBy(
                'permohonan.id_permohonan',
                'DESC'
            )
            ->findAll($perPage, ($currentPage - 1) * $perPage);

        /*
         * =====================================================
         * KIRIM DATA KE VIEW
         * =====================================================
         */
        $data['keyword'] = $keyword;
        $data['statusFilter'] = $statusFilter;
        $data['klasifikasiFilter'] = $klasifikasiFilter;
        $data['klasifikasiList'] = (new KlasifikasiModel())->orderBy('nama_klasifikasi', 'ASC')->findAll();
        $data['statistik'] = $statistik;
        $data['pendingPickupStatusId'] = $pendingPickupStatusId;
        $data['isReadOnly'] = $this->isReadOnlyViewer();
        $data['totalFiltered'] = $totalFiltered;
        $data['currentPage'] = $currentPage;
        $data['totalPages'] = $totalPages;
        $data['perPage'] = $perPage;

        return view(
            'admin/permohonan',
            $data
        );
    }

    /**
     * =====================================================
     * DETAIL PERMOHONAN
     * =====================================================
     */
    public function show(int $id)
    {
        $permohonan = new PermohonanModel();

        /*
         * Ambil data permohonan + mahasiswa
         */
        $row = $permohonan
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
            ->join(
                'users',
                'users.id_user = permohonan.id_user'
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
            ->find($id);

        /*
         * Jika tidak ditemukan
         */
        if (! $row) {
            return redirect()
                ->to('/admin/permohonan')
                ->with(
                    'error',
                    'Permohonan tidak ditemukan.'
                );
        }

        /*
         * Ambil seluruh berkas
         */
        $berkas = (new BerkasPermohonanModel())
            ->where(
                'id_permohonan',
                $id
            )
            ->findAll();

        $buktiFisik = (new BuktiFisikPermohonanModel())
            ->where('id_permohonan', $id)
            ->orderBy('id_bukti', 'ASC')
            ->findAll();

        if (empty($buktiFisik) && ! empty($row['bukti_fisik'])) {
            $buktiFisik = [[
                'id_bukti' => null,
                'id_permohonan' => $id,
                'nama_file' => $row['bukti_fisik'],
            ]];
        }

        /*
         * Ambil SEMUA bukti pengambilan
         */
        $buktiPengambilan = (new BuktiPengambilanPermohonanModel())
            ->where('id_permohonan', $id)
            ->orderBy('id_bukti_pengambilan', 'ASC')
            ->findAll();

        $transaksiService = new TransaksiService();
        $transaksiHistory = $transaksiService->getHistory($id);
        $transaksiLoops = $transaksiService->getLoops($id);

        $komentarList = (new KomentarPermohonanModel())
            ->select('komentar_permohonan.*, users.nama_lengkap, users.role')
            ->join('users', 'users.id_user = komentar_permohonan.id_user', 'left')
            ->where('komentar_permohonan.id_permohonan', $id)
            ->orderBy('komentar_permohonan.id_komentar', 'ASC')
            ->findAll();

        return view(
            'admin/show',
            [
                'permohonan'       => $row,
                'berkas'           => [],
                'buktiFisik'       => $buktiFisik,
                'buktiPengambilan' => $buktiPengambilan,
                'transaksiHistory' => $transaksiHistory,
                'transaksiLoops'   => $transaksiLoops,
                'komentarList'     => $komentarList,
                'canExecute'       => ! $this->isReadOnlyViewer(),
                'canComment'       => true,
            ]
        );
    }

    /**
     * =====================================================
     * UPDATE STATUS PERMOHONAN
     * =====================================================
     */
    public function updateStatus(int $id)
    {
        if ($this->isReadOnlyViewer()) {
            return redirect()
                ->back()
                ->with('error', 'Akun pimpinan hanya memiliki akses melihat dan berkomentar.');
        }

        $permohonanModel = new PermohonanModel();
        $notification = new NotificationService();
        $transaksiService = new TransaksiService();
        $emailService = new EmailNotificationService();

        $permohonan = $permohonanModel
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.email AS student_email,
                 tujuan.nama_tujuan,
                 status.nama_status'
            )
            ->join('users', 'users.id_user = permohonan.id_user')
            ->join('tujuan', 'tujuan.id_tujuan = permohonan.id_tujuan')
            ->join('status', 'status.id_status = permohonan.id_status')
            ->find($id);

        if (! $permohonan) {
            return redirect()
                ->back()
                ->with('error', 'Permohonan tidak ditemukan.');
        }

        $statusLama = (int) $permohonan['id_status'];
        $currentLoop = max(1, (int) ($permohonan['loop_ke'] ?? 1));

        $statusName = strtoupper(
            trim(
                (string) $this->request->getPost('status')
            )
        );

        $keteranganPenolakan = trim(
            (string) $this->request->getPost('keterangan_penolakan')
        );

        $catatanStatus = trim(
            (string) $this->request->getPost('catatan_status')
        );

        /*
         * Mapping sesuai database:
         *
         * 1 = Diajukan
         * 2 = Diproses
         * 3 = Ditolak
         * 4 = Selesai
         * 5 = Diambil
         */
        $map = [
            'DIAJUKAN' => 1,
            'DIPROSES' => 2,
            'DITOLAK'  => 3,
            'SELESAI'  => 4,
        ];

        if ($statusName === 'DIAMBIL') {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Status Diambil ditentukan melalui verifikasi bukti pengambilan mahasiswa.'
                );
        }

        $pendingPickupStatus = db_connect()
            ->table('status')
            ->where(
                'nama_status',
                'MENUNGGU VERIFIKASI PENGAMBILAN'
            )
            ->get()
            ->getRowArray();

        $pendingPickupStatusId = $pendingPickupStatus
            ? (int) $pendingPickupStatus['id_status']
            : 0;

        $statusId = $map[$statusName] ?? null;

        if (! $statusId) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Status tidak valid.'
                );
        }

        /*
         * Alur status fleksibel (status bisa kembali ke tahap sebelumnya / revisi):
         * - 1 (Diajukan)  -> 2 (Diproses), 3 (Ditolak)
         * - 2 (Diproses)  -> 1 (Diajukan), 3 (Ditolak), 4 (Selesai)
         * - 3 (Ditolak)   -> 1 (Diajukan), 2 (Diproses)
         * - 4 (Selesai)   -> 2 (Diproses), 3 (Ditolak)
         * - 5 (Diambil)   -> 4 (Selesai), 2 (Diproses)
         * - PendingVerif  -> 2 (Diproses), 4 (Selesai)
         */
        if ($statusLama !== $statusId) {
            $allowedTransitions = [
                1 => [2, 3],
                2 => [1, 3, 4],
                3 => [1, 2],
                4 => [2, 3],
                5 => [2, 4],
            ];

            if ($pendingPickupStatusId > 0) {
                $allowedTransitions[$pendingPickupStatusId] = [2, 4];
            }

            $allowed = $allowedTransitions[$statusLama] ?? [];

            if (! in_array($statusId, $allowed, true)) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'Perubahan status tidak mengikuti alur permohonan.'
                    );
            }
        }

        /*
         * Alasan penolakan wajib diisi.
         */
        if (
            $statusName === 'DITOLAK' &&
            $keteranganPenolakan === ''
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Alasan penolakan wajib diisi terlebih dahulu.'
                );
        }

        /*
         * Hitung apakah perubahan status merupakan pengembalian / putaran baru (loop)
         */
        $isBackwardOrReopen = (
            ($statusLama === 2 && $statusId === 1)
            || ($statusLama === 3 && in_array($statusId, [1, 2], true))
            || ($statusLama === 4 && in_array($statusId, [2, 3], true))
            || ($statusLama === 5 && in_array($statusId, [2, 4], true))
            || ($pendingPickupStatusId > 0 && $statusLama === $pendingPickupStatusId && in_array($statusId, [2, 4], true))
        );

        $newLoop = $isBackwardOrReopen ? ($currentLoop + 1) : $currentLoop;

        $data = [
            'id_status' => $statusId,
            'loop_ke'   => $newLoop,
        ];

        if ($statusName === 'DITOLAK') {
            $data['keterangan_penolakan'] = $keteranganPenolakan;
            $data['tanggal_selesai'] = null;
            $data['tanggal_diambil'] = null;
        } elseif ($statusLama === 3 || $isBackwardOrReopen) {
            $data['keterangan_penolakan'] = null;
        }

        if ($statusName === 'SELESAI' && $statusLama !== $statusId) {
            $data['tanggal_selesai'] = date('Y-m-d H:i:s');
            $data['tanggal_diambil'] = null;
        } elseif (in_array($statusId, [1, 2], true)) {
            $data['tanggal_selesai'] = null;
            $data['tanggal_diambil'] = null;
        }

        /*
         * Update database.
         */
        if (! $permohonanModel->update($id, $data)) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Gagal memperbarui status permohonan.'
                );
        }

        /*
         * Catat transaksi ke history + kirim notifikasi & email ketika status berubah.
         */
        if ($statusLama !== $statusId) {
            $tahap = $isBackwardOrReopen
                ? 'Pengembalian Status'
                : match ($statusName) {
                    'DIPROSES' => 'Pemeriksaan Admin',
                    'DITOLAK'  => 'Penolakan Admin',
                    'SELESAI'  => 'Dokumen Selesai',
                    default    => 'Perubahan Status',
                };

            $aksi = $isBackwardOrReopen
                ? 'KEMBALIKAN_STATUS'
                : 'UBAH_STATUS_' . $statusName;

            $noteTransaksi = $statusName === 'DITOLAK'
                ? $keteranganPenolakan
                : ($catatanStatus !== '' ? $catatanStatus : ($isBackwardOrReopen ? 'Status dikembalikan ke ' . ucfirst(strtolower($statusName)) . '.' : null));

            $transaksiService->record([
                'id_permohonan'          => $id,
                'id_user'                => (int) session('id_user'),
                'peran_aktor'            => (string) session('role'),
                'nama_aktor'             => (string) (session('nama_lengkap') ?? 'Admin'),
                'loop_ke'                => $newLoop,
                'id_status_sebelumnya'   => $statusLama,
                'id_status_sesudahnya'   => $statusId,
                'nama_status_sebelumnya' => (string) ($permohonan['nama_status'] ?? ''),
                'nama_status_sesudahnya' => $statusName,
                'tahap'                  => $tahap,
                'aksi'                   => $aksi,
                'catatan'                => $noteTransaksi,
            ]);

            $pesan = match ($statusName) {
                'DIAJUKAN' => 'Permohonan #' . $id . ' dikembalikan ke status Diajukan.',
                'DIPROSES' => $isBackwardOrReopen
                    ? 'Permohonan #' . $id . ' dikembalikan untuk diproses ulang oleh admin.'
                    : 'Permohonan #' . $id . ' sedang diproses oleh admin.',
                'DITOLAK'  => 'Permohonan #' . $id . ' ditolak. Alasan: ' . $keteranganPenolakan,
                'SELESAI'  => 'Permohonan #' . $id . ' telah selesai dan siap diambil.',
                default    => 'Status permohonan #' . $id . ' telah diperbarui.',
            };

            if ($catatanStatus !== '' && $statusName !== 'DITOLAK') {
                $pesan .= ' Catatan: ' . $catatanStatus;
            }

            $notification->create(
                (int) $permohonan['id_user'],
                'Status Permohonan Diperbarui',
                $pesan,
                'mahasiswa/permohonan/' . $id
            );

            $emailService->notifyStudent(
                (string) ($permohonan['student_email'] ?? ''),
                (string) ($permohonan['nama_lengkap'] ?? 'Mahasiswa'),
                $id,
                'Status Permohonan Diperbarui (' . ucfirst(strtolower($statusName)) . ')',
                $pesan
            );
        }

        return redirect()
            ->back()
            ->with(
                'success',
                'Status permohonan berhasil diperbarui.'
            );
    }

    /**
     * =====================================================
     * UPDATE KLASIFIKASI PERMOHONAN
     * =====================================================
     */
    public function updateKlasifikasiPermohonan(int $id)
    {
        if ($this->isReadOnlyViewer()) {
            return redirect()
                ->back()
                ->with('error', 'Akun pimpinan hanya memiliki akses melihat dan berkomentar.');
        }

        $permohonanModel = new PermohonanModel();
        $permohonan = $permohonanModel
            ->select('permohonan.*, klasifikasi.nama_klasifikasi')
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi', 'left')
            ->find($id);

        if (! $permohonan) {
            return redirect()
                ->back()
                ->with('error', 'Permohonan tidak ditemukan.');
        }

        $postedClassification = $this->request->getPost('id_klasifikasi');
        $classificationId = null;

        if ($postedClassification !== null && trim((string) $postedClassification) !== '') {
            if (! ctype_digit(trim((string) $postedClassification))) {
                return redirect()
                    ->back()
                    ->with('error', 'Klasifikasi tidak valid.');
            }

            $classificationId = (int) trim((string) $postedClassification);
            $classification = (new KlasifikasiModel())->find($classificationId);

            if (! $classification) {
                return redirect()
                    ->back()
                    ->with('error', 'Klasifikasi tidak ditemukan.');
            }

            if (isset($classification['is_active']) && (int) $classification['is_active'] !== 1) {
                return redirect()
                    ->back()
                    ->with('error', 'Klasifikasi yang dipilih tidak aktif.');
            }
        }

        $oldClassificationId = isset($permohonan['id_klasifikasi']) && $permohonan['id_klasifikasi'] !== null
            ? (int) $permohonan['id_klasifikasi']
            : null;

        if ($oldClassificationId === $classificationId) {
            return redirect()
                ->back()
                ->with('success', 'Klasifikasi permohonan tidak berubah.');
        }

        if (! $permohonanModel->update($id, ['id_klasifikasi' => $classificationId])) {
            return redirect()
                ->back()
                ->with('error', 'Gagal memperbarui klasifikasi permohonan.');
        }

        $oldName = trim((string) ($permohonan['nama_klasifikasi'] ?? '')) ?: 'Belum diklasifikasi';
        $newName = 'Belum diklasifikasi';

        if ($classificationId !== null) {
            $newClassification = (new KlasifikasiModel())->find($classificationId);
            $newName = trim((string) ($newClassification['nama_klasifikasi'] ?? '')) ?: 'Belum diklasifikasi';
        }

        (new TransaksiService())->record([
            'id_permohonan' => $id,
            'id_user' => (int) session('id_user'),
            'peran_aktor' => (string) session('role'),
            'nama_aktor' => (string) (session('nama_lengkap') ?? 'Admin'),
            'loop_ke' => max(1, (int) ($permohonan['loop_ke'] ?? 1)),
            'tahap' => 'Klasifikasi Permohonan',
            'aksi' => 'UPDATE_KLASIFIKASI',
            'catatan' => 'Perubahan klasifikasi: ' . $oldName . ' -> ' . $newName,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Klasifikasi permohonan berhasil diperbarui.');
    }

    /**
     * =====================================================
     * VERIFIKASI BUKTI PENGAMBILAN
     * =====================================================
     */
    public function verifikasiPengambilan(int $id)
    {
        if ($this->isReadOnlyViewer()) {
            return redirect()
                ->back()
                ->with('error', 'Akun pimpinan hanya memiliki akses melihat dan berkomentar.');
        }

        $decision = strtoupper(
            trim(
                (string) $this->request->getPost('keputusan')
            )
        );

        $catatan = trim(
            (string) $this->request->getPost('catatan_verifikasi')
        );

        if (! in_array($decision, ['DITERIMA', 'DITOLAK'], true)) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Keputusan verifikasi tidak valid.'
                );
        }

        $db = db_connect();

        $permohonanModel = new PermohonanModel();

        $permohonan = $permohonanModel
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.email AS student_email,
                 status.nama_status'
            )
            ->join(
                'users',
                'users.id_user = permohonan.id_user'
            )
            ->join(
                'status',
                'status.id_status = permohonan.id_status'
            )
            ->find($id);

        if (! $permohonan) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Permohonan tidak ditemukan.'
                );
        }

        /*
         * =====================================================
         * CEK STATUS MENUNGGU VERIFIKASI PENGAMBILAN
         * =====================================================
         */
        $pendingStatus = $db
            ->table('status')
            ->where(
                'nama_status',
                'MENUNGGU VERIFIKASI PENGAMBILAN'
            )
            ->get()
            ->getRowArray();

        if (
            ! $pendingStatus
            || (int) $permohonan['id_status']
                !== (int) $pendingStatus['id_status']
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Permohonan tidak sedang menunggu verifikasi pengambilan.'
                );
        }

        /*
         * =====================================================
         * AMBIL SEMUA BUKTI YANG MASIH MENUNGGU
         * =====================================================
         */
        $buktiModel = new BuktiPengambilanPermohonanModel();

        $buktiMenunggu = $buktiModel
            ->where(
                'id_permohonan',
                $id
            )
            ->where(
                'status_verifikasi',
                'menunggu'
            )
            ->orderBy(
                'id_bukti_pengambilan',
                'DESC'
            )
            ->findAll();

        if (empty($buktiMenunggu)) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Bukti pengambilan yang menunggu verifikasi belum tersedia.'
                );
        }

        $currentLoop = max(1, (int) ($permohonan['loop_ke'] ?? 1));
        $statusLama = (int) $permohonan['id_status'];

        /*
         * =====================================================
         * SIAPKAN HASIL VERIFIKASI
         * =====================================================
         */
        if ($decision === 'DITERIMA') {
            $statusBukti = 'diterima';
            $keterangan = $catatan !== ''
                ? $catatan
                : null;

            $statusPermohonan = 5;
            $newLoop = $currentLoop;
            $tanggalSelesai = $permohonan['tanggal_selesai'] ?? date('Y-m-d H:i:s');
            $tanggalDiambil = date('Y-m-d H:i:s');
            $keteranganPenolakan = null;
            $tahap = 'Tahap 4 - Verifikasi Pengambilan';
            $aksi = 'VERIFIKASI_PENGAMBILAN_DITERIMA';
            $statusSesudahNama = 'DIAMBIL';

            $title = 'Pengambilan Diverifikasi';

            $message =
                'Bukti pengambilan permohonan #'
                . $id
                . ' telah diverifikasi. Status menjadi Diambil.';

            $successMessage =
                'Semua foto bukti pengambilan berhasil diverifikasi.';
        } else {
            $statusBukti = 'ditolak';

            $keterangan = $catatan !== ''
                ? $catatan
                : 'Bukti pengambilan di tahap 4 ditolak dan permohonan dikembalikan ke Admin (Diproses).';

            /*
             * Revisi 4: Jika di tahap 4 ditolak, permohonan kembali ke Admin (2 = Diproses)
             * dan loop transaksi bertambah.
             */
            $statusPermohonan = 2;
            $newLoop = $currentLoop + 1;
            $tanggalSelesai = null;
            $tanggalDiambil = null;
            $keteranganPenolakan = $keterangan;
            $tahap = 'Tahap 4 - Ditolak (Kembali ke Admin)';
            $aksi = 'TOLAK_TAHAP_4_KEMBALI_ADMIN';
            $statusSesudahNama = 'DIPROSES';

            $title = 'Tahap 4 Ditolak - Kembali ke Admin';

            $message =
                'Bukti pengambilan tahap 4 pada permohonan #'
                . $id
                . ' ditolak dan dikembalikan ke proses Admin. Catatan: '
                . $keterangan;

            $successMessage =
                'Bukti pengambilan tahap 4 ditolak. Permohonan dikembalikan ke Admin (status Diproses, Loop #' . $newLoop . ').';
        }

        /*
         * =====================================================
         * TRANSACTION
         * =====================================================
         */
        $db->transBegin();

        try {
            foreach ($buktiMenunggu as $bukti) {
                $updated = $buktiModel->update(
                    (int) $bukti['id_bukti_pengambilan'],
                    [
                        'status_verifikasi' => $statusBukti,
                        'keterangan'        => $keterangan,
                    ]
                );

                if (! $updated) {
                    throw new \RuntimeException(
                        'Gagal memperbarui bukti pengambilan.'
                    );
                }
            }

            $updatedPermohonan = $permohonanModel->update(
                $id,
                [
                    'id_status'            => $statusPermohonan,
                    'loop_ke'              => $newLoop,
                    'tanggal_selesai'      => $tanggalSelesai,
                    'tanggal_diambil'      => $tanggalDiambil,
                    'keterangan_penolakan' => $keteranganPenolakan,
                ]
            );

            if (! $updatedPermohonan) {
                throw new \RuntimeException(
                    'Gagal memperbarui status permohonan.'
                );
            }

            if (! $db->transStatus()) {
                throw new \RuntimeException(
                    'Transaction database gagal.'
                );
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'Verifikasi pengambilan gagal untuk permohonan #{id}: {message}',
                [
                    'id'      => $id,
                    'message' => $e->getMessage(),
                ]
            );

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Verifikasi gagal. Tidak ada perubahan data yang disimpan.'
                );
        }

        (new TransaksiService())->record([
            'id_permohonan'          => $id,
            'id_user'                => (int) session('id_user'),
            'peran_aktor'            => (string) session('role'),
            'nama_aktor'             => (string) (session('nama_lengkap') ?? 'Admin'),
            'loop_ke'                => $newLoop,
            'id_status_sebelumnya'   => $statusLama,
            'id_status_sesudahnya'   => $statusPermohonan,
            'nama_status_sebelumnya' => (string) ($permohonan['nama_status'] ?? 'MENUNGGU VERIFIKASI PENGAMBILAN'),
            'nama_status_sesudahnya' => $statusSesudahNama,
            'tahap'                  => $tahap,
            'aksi'                   => $aksi,
            'catatan'                => $keterangan,
        ]);

        /*
         * =====================================================
         * KIRIM NOTIFIKASI & EMAIL KE MAHASISWA
         * =====================================================
         */
        (new NotificationService())->create(
            (int) $permohonan['id_user'],
            $title,
            $message,
            'mahasiswa/permohonan/' . $id
        );

        (new EmailNotificationService())->notifyStudent(
            (string) ($permohonan['student_email'] ?? ''),
            (string) ($permohonan['nama_lengkap'] ?? 'Mahasiswa'),
            $id,
            $title,
            $message
        );

        return redirect()
            ->back()
            ->with(
                'success',
                $successMessage
            );
    }

    /**
     * =====================================================
     * CATATAN INTERNAL PIMPINAN (KAJUR, SEKJUR, KPS SIB, KPS TI -> ADMIN)
     * =====================================================
     */
    public function postKomentar(int $id)
    {
        $senderId = (int) session('id_user');
        $senderRole = (string) (session('role') ?? 'admin');
        $senderName = (string) (session('nama_lengkap') ?? strtoupper($senderRole));
        $isLeadership = in_array($senderRole, ['kajur', 'sekjur', 'kps_sib', 'kps_ti'], true);
        $isAdmin = in_array($senderRole, ['admin', 'super_admin'], true);

        if (! $isLeadership && ! $isAdmin) {
            return redirect()
                ->back()
                ->with('error', 'Anda tidak memiliki izin untuk mengirim komentar.');
        }

        $komentarText = trim((string) $this->request->getPost('komentar'));

        if ($komentarText === '') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Komentar tidak boleh kosong.');
        }

        $permohonan = (new PermohonanModel())
            ->select('permohonan.*, users.nama_lengkap, users.email AS student_email, status.nama_status')
            ->join('users', 'users.id_user = permohonan.id_user')
            ->join('status', 'status.id_status = permohonan.id_status')
            ->find($id);

        if (! $permohonan) {
            return redirect()
                ->back()
                ->with('error', 'Permohonan tidak ditemukan.');
        }

        $db = db_connect();
        $db->transBegin();

        $saved = (new KomentarPermohonanModel())->insert([
            'id_permohonan'  => $id,
            'id_user'        => $senderId,
            'peran_pengirim' => $senderRole,
            'komentar'       => $komentarText,
        ]);

        if ($saved === false) {
            $db->transRollback();

            return redirect()
                ->back()
                ->with('error', 'Gagal menyimpan komentar.');
        }

        $roleLabel = match ($senderRole) {
            'kajur'   => 'Kajur',
            'sekjur'  => 'Sekjur',
            'kps_sib' => 'KPS SIB',
            'kps_ti'  => 'KPS TI',
            'admin' => 'Admin',
            'super_admin' => 'Super Admin',
            default    => ucfirst($senderRole),
        };

        $recorded = (new TransaksiService())->record([
            'id_permohonan'          => $id,
            'id_user'                => $senderId,
            'peran_aktor'            => $senderRole,
            'nama_aktor'             => $senderName,
            'loop_ke'                => max(1, (int) ($permohonan['loop_ke'] ?? 1)),
            'id_status_sebelumnya'   => (int) $permohonan['id_status'],
            'id_status_sesudahnya'   => (int) $permohonan['id_status'],
            'nama_status_sebelumnya' => (string) ($permohonan['nama_status'] ?? ''),
            'nama_status_sesudahnya' => (string) ($permohonan['nama_status'] ?? ''),
            'tahap'                  => $isLeadership
                ? 'Catatan Internal Pimpinan (' . $roleLabel . ')'
                : 'Komentar (Admin)',
            'aksi'                   => $isLeadership
                ? 'KOMENTAR_' . strtoupper($senderRole)
                : 'KOMENTAR_ADMIN',
            'catatan'                => $komentarText,
        ]);

        if (! $recorded) {
            $db->transRollback();

            return redirect()
                ->back()
                ->with('error', 'Gagal mencatat riwayat komentar.');
        }

        if (! $db->transCommit() || ! $db->transStatus()) {
            return redirect()
                ->back()
                ->with('error', 'Gagal menyimpan komentar.');
        }

        $notification = new NotificationService();
        $emailService = new EmailNotificationService();

        if ($isLeadership) {
            $notifTitle = 'Catatan Internal dari ' . $roleLabel;
            $notifMessage = $senderName . ' (' . $roleLabel . ') mengomentari permohonan #' . $id . ': "' . $komentarText . '"';

            $admins = $db
                ->table('users')
                ->select('id_user')
                ->where('role', 'admin')
                ->where('id_status_akun', 1)
                ->get()
                ->getResultArray();

            foreach ($admins as $adm) {
                $notification->create(
                    (int) $adm['id_user'],
                    $notifTitle,
                    $notifMessage,
                    'admin/permohonan/' . $id
                );
            }

            $emailService->notifyAdminsActivity(
                $id,
                (string) ($permohonan['nama_lengkap'] ?? 'Mahasiswa'),
                $notifTitle,
                $notifMessage
            );
        } else {
            $notifTitle = 'Balasan dari Admin';
            $notifMessage = $senderName . ' membalas pesan pada permohonan #' . $id . ': "' . $komentarText . '"';

            if (! $notification->create(
                (int) $permohonan['id_user'],
                $notifTitle,
                $notifMessage,
                'mahasiswa/permohonan/' . $id
            )) {
                log_message('error', 'Gagal membuat notifikasi balasan admin untuk permohonan #{id}.', ['id' => $id]);
            }

            if (! $emailService->notifyStudent(
                (string) ($permohonan['student_email'] ?? ''),
                (string) ($permohonan['nama_lengkap'] ?? 'Mahasiswa'),
                $id,
                $notifTitle,
                $notifMessage
            )) {
                log_message('error', 'Gagal mengirim email balasan admin untuk permohonan #{id}.', ['id' => $id]);
            }
        }

        return redirect()
            ->back()
            ->with(
                'success',
                $isLeadership
                    ? 'Catatan internal berhasil dikirim.'
                    : 'Balasan berhasil dikirim kepada mahasiswa.'
            );
    }

    /**
     * =====================================================
     * MASTER KLASIFIKASI
     * =====================================================
     */
    public function klasifikasi()
    {
        $klasifikasiModel = new KlasifikasiModel();
        $rows = $klasifikasiModel
            ->orderBy('id_klasifikasi', 'ASC')
            ->findAll();

        $usageRows = db_connect()
            ->table('permohonan')
            ->select('id_klasifikasi, COUNT(id_permohonan) AS total_penggunaan')
            ->where('id_klasifikasi IS NOT NULL', null, false)
            ->groupBy('id_klasifikasi')
            ->get()
            ->getResultArray();

        $usageMap = [];
        foreach ($usageRows as $u) {
            $usageMap[(int) $u['id_klasifikasi']] = (int) $u['total_penggunaan'];
        }

        foreach ($rows as &$row) {
            $row['total_penggunaan'] = $usageMap[(int) $row['id_klasifikasi']] ?? 0;
        }
        unset($row);

        return view('admin/klasifikasi', [
            'klasifikasiList' => $rows,
        ]);
    }

    public function storeKlasifikasi()
    {
        $kode = strtoupper(trim((string) $this->request->getPost('kode_klasifikasi')));
        $nama = trim((string) $this->request->getPost('nama_klasifikasi'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        if ($nama === '' || mb_strlen($nama) < 3) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama klasifikasi minimal 3 karakter.');
        }

        $klasifikasiModel = new KlasifikasiModel();
        $exists = $klasifikasiModel
            ->where('nama_klasifikasi', $nama)
            ->first();

        if ($exists) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama klasifikasi tersebut sudah terdaftar.');
        }

        $klasifikasiModel->insert([
            'kode_klasifikasi' => $kode !== '' ? $kode : null,
            'nama_klasifikasi' => $nama,
            'keterangan'       => $keterangan !== '' ? $keterangan : null,
            'is_active'        => 1,
        ]);

        return redirect()
            ->to(site_url('admin/klasifikasi'))
            ->with('success', 'Master klasifikasi berhasil ditambahkan.');
    }

    public function updateKlasifikasi(int $id)
    {
        $klasifikasiModel = new KlasifikasiModel();
        $row = $klasifikasiModel->find($id);

        if (! $row) {
            return redirect()
                ->to(site_url('admin/klasifikasi'))
                ->with('error', 'Data klasifikasi tidak ditemukan.');
        }

        $kode = strtoupper(trim((string) $this->request->getPost('kode_klasifikasi')));
        $nama = trim((string) $this->request->getPost('nama_klasifikasi'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        if ($nama === '' || mb_strlen($nama) < 3) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama klasifikasi minimal 3 karakter.');
        }

        $duplicate = $klasifikasiModel
            ->where('nama_klasifikasi', $nama)
            ->where('id_klasifikasi !=', $id)
            ->first();

        if ($duplicate) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama klasifikasi tersebut sudah digunakan.');
        }

        $klasifikasiModel->update($id, [
            'kode_klasifikasi' => $kode !== '' ? $kode : null,
            'nama_klasifikasi' => $nama,
            'keterangan'       => $keterangan !== '' ? $keterangan : null,
        ]);

        return redirect()
            ->to(site_url('admin/klasifikasi'))
            ->with('success', 'Master klasifikasi berhasil diperbarui.');
    }

    public function toggleKlasifikasi(int $id)
    {
        $klasifikasiModel = new KlasifikasiModel();
        $row = $klasifikasiModel->find($id);

        if (! $row) {
            return redirect()
                ->to(site_url('admin/klasifikasi'))
                ->with('error', 'Data klasifikasi tidak ditemukan.');
        }

        $nextStatus = ((int) ($row['is_active'] ?? 1)) === 1 ? 0 : 1;
        $klasifikasiModel->update($id, [
            'is_active' => $nextStatus,
        ]);

        return redirect()
            ->to(site_url('admin/klasifikasi'))
            ->with(
                'success',
                $nextStatus === 1
                    ? 'Klasifikasi diaktifkan kembali.'
                    : 'Klasifikasi dinonaktifkan.'
            );
    }

    /**
     * =====================================================
     * MANAGE USER
     * =====================================================
     */
    public function users()
    {
        $userModel = new UserModel();

        $currentUserId = (int) session('id_user');

        /*
         * =====================================================
         * AMBIL USER AKTIF UNTUK STATISTIK
         * =====================================================
         *
         * 1 = Aktif
         * 2 = Tidak Aktif
         */
        $allUsers = $userModel
            ->select(
                'id_user,
                 nama_lengkap,
                 nim,
                 email,
                 no_hp,
                 role,
                 id_status_akun,
                 created_at'
            )
            ->where(
                'id_status_akun',
                1
            )
            ->orderBy(
                'id_user',
                'DESC'
            )
            ->findAll();

        /*
         * =====================================================
         * HITUNG STATISTIK USER AKTIF
         * =====================================================
         */
        $totalUsers = count($allUsers);

        $totalMahasiswa = 0;
        $totalAdmin = 0;
        $totalSuperAdmin = 0;
        $totalPimpinan = 0;

        foreach ($allUsers as $user) {
            switch ($user['role'] ?? '') {
                case 'mahasiswa':
                    $totalMahasiswa++;
                    break;

                case 'admin':
                    $totalAdmin++;
                    break;

                case 'super_admin':
                    $totalSuperAdmin++;
                    break;

                case 'kajur':
                case 'sekjur':
                case 'kps_sib':
                case 'kps_ti':
                    $totalPimpinan++;
                    break;
            }
        }

        /*
         * =====================================================
         * DATA UNTUK TABEL
         * =====================================================
         *
         * Akun yang sedang login tidak ditampilkan.
         */
        $users = array_values(
            array_filter(
                $allUsers,
                static function ($user) use ($currentUserId) {
                    return (int) $user['id_user'] !== $currentUserId;
                }
            )
        );

        /*
         * =====================================================
         * KIRIM DATA KE VIEW
         * =====================================================
         */
        return view(
            'admin/users',
            [
                'users'           => $users,
                'totalUsers'      => $totalUsers,
                'totalMahasiswa'  => $totalMahasiswa,
                'totalAdmin'      => $totalAdmin,
                'totalSuperAdmin' => $totalSuperAdmin,
                'totalPimpinan'   => $totalPimpinan,
            ]
        );
    }

    /**
     * =====================================================
     * TAMBAH USER BARU (KHUSUS SUPER ADMIN)
     * =====================================================
     */
    public function storeUser()
    {
        $namaLengkap = trim((string) $this->request->getPost('nama_lengkap'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $noHp = trim((string) $this->request->getPost('no_hp'));
        $nim = trim((string) $this->request->getPost('nim'));
        $role = trim((string) $this->request->getPost('role'));
        $password = (string) $this->request->getPost('password');

        $rules = [
            'nama_lengkap' => 'required|min_length[3]|max_length[100]',
            'email'        => 'required|valid_email|max_length[100]',
            'no_hp'        => 'permit_empty|max_length[15]',
            'nim'          => 'permit_empty|max_length[20]',
            'role'         => 'required|in_list[mahasiswa,admin,super_admin,sekjur,kajur,kps_sib,kps_ti]',
            'password'     => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Data user baru belum valid. Pastikan email valid dan password minimal 6 karakter.');
        }

        $userModel = new UserModel();
        if ($userModel->where('email', $email)->first()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Email tersebut sudah terdaftar.');
        }

        if ($role === 'mahasiswa' && $nim !== '' && $userModel->where('nim', $nim)->first()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'NIM tersebut sudah terdaftar.');
        }

        $userModel->insert([
            'nama_lengkap'   => $namaLengkap,
            'email'          => $email,
            'no_hp'          => $noHp !== '' ? $noHp : '-',
            'password'       => password_hash($password, PASSWORD_DEFAULT),
            'role'           => $role,
            'id_status_akun' => 1,
            'nim'            => $role === 'mahasiswa' && $nim !== '' ? $nim : null,
            'foto_profil'    => null,
            'google_id'      => null,
        ]);

        return redirect()
            ->to(site_url('admin/users'))
            ->with('success', 'User baru berhasil ditambahkan.');
    }

    /**
     * =====================================================
     * DETAIL USER
     * =====================================================
     */
    public function userDetail(int $id)
    {
        $userModel = new UserModel();

        $currentUserId = (int) session('id_user');

        if ($id === $currentUserId) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Anda tidak dapat membuka detail akun sendiri melalui Manage User.'
                );
        }

        $user = $userModel
            ->select(
                'id_user,
                 nama_lengkap,
                 nim,
                 email,
                 no_hp,
                 role,
                 created_at,
                 updated_at'
            )
            ->find($id);

        if (! $user) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Data user tidak ditemukan.'
                );
        }

        return view(
            'admin/user_detail',
            [
                'user' => $user,
            ]
        );
    }

    /**
     * =====================================================
     * EDIT USER
     * =====================================================
     */
    public function editUser(int $id)
    {
        $userModel = new UserModel();

        $currentUserId = (int) session('id_user');

        if ($id === $currentUserId) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Akun yang sedang digunakan tidak dapat diedit melalui Manage User.'
                );
        }

        $user = $userModel->find($id);

        if (! $user) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Data user tidak ditemukan.'
                );
        }

        return view(
            'admin/user_edit',
            [
                'user' => $user,
            ]
        );
    }

    /**
     * =====================================================
     * NONAKTIFKAN USER
     * =====================================================
     */
    public function deleteUser(int $id)
    {
        $userModel = new UserModel();

        $currentUserId = (int) session('id_user');

        /*
         * Tidak boleh menonaktifkan akun sendiri
         */
        if ($id === $currentUserId) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Akun yang sedang digunakan tidak dapat dinonaktifkan.'
                );
        }

        /*
         * Cek user
         */
        $user = $userModel->find($id);

        if (! $user) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Data user tidak ditemukan.'
                );
        }

        /*
         * Nonaktifkan akun
         * 1 = Aktif
         * 2 = Tidak Aktif
         */
        if (! $userModel->update(
            $id,
            [
                'id_status_akun' => 2,
            ]
        )) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Gagal menonaktifkan akun.'
                );
        }

        return redirect()
            ->to(site_url('admin/users'))
            ->with(
                'success',
                'Akun berhasil dinonaktifkan.'
            );
    }

    /**
     * =====================================================
     * UPDATE USER
     * =====================================================
     */
    public function updateUser(int $id)
    {
        $userModel = new UserModel();

        $currentUserId = (int) session('id_user');

        // Tidak boleh mengubah akun sendiri
        if ($id === $currentUserId) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Akun yang sedang digunakan tidak dapat diubah melalui Manage User.'
                );
        }

        // Cek user
        $user = $userModel->find($id);

        if (! $user) {
            return redirect()
                ->to(site_url('admin/users'))
                ->with(
                    'error',
                    'Data user tidak ditemukan.'
                );
        }

        // Ambil input form
        $namaLengkap = trim(
            (string) $this->request->getPost('nama_lengkap')
        );

        $email = trim(
            (string) $this->request->getPost('email')
        );

        $noHp = trim(
            (string) $this->request->getPost('no_hp')
        );

        $nim = trim(
            (string) $this->request->getPost('nim')
        );

        $role = trim(
            (string) $this->request->getPost('role')
        );

        // Validasi
        $rules = [
            'nama_lengkap' => 'required|min_length[3]|max_length[100]',
            'email'        => 'required|valid_email|max_length[100]',
            'no_hp'        => 'permit_empty|max_length[15]',
            'nim'          => 'permit_empty|max_length[20]',
            'role'         => 'required|in_list[mahasiswa,admin,super_admin,sekjur,kajur,kps_sib,kps_ti]',
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Data yang dimasukkan belum valid.'
                );
        }

        // Cek email tidak boleh dipakai user lain
        $emailExists = $userModel
            ->where('email', $email)
            ->where('id_user !=', $id)
            ->first();

        if ($emailExists) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Email tersebut sudah digunakan oleh user lain.'
                );
        }

        // NIM hanya untuk mahasiswa
        if ($role !== 'mahasiswa') {
            $nim = null;
        }

        // Update database
        $updated = $userModel->update(
            $id,
            [
                'nama_lengkap' => $namaLengkap,
                'email'        => $email,
                'no_hp'        => $noHp !== '' ? $noHp : null,
                'nim'          => $nim !== '' ? $nim : null,
                'role'         => $role,
            ]
        );

        if (! $updated) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Gagal memperbarui data user.'
                );
        }

        return redirect()
            ->to(site_url('admin/users/' . $id))
            ->with(
                'success',
                'Data user berhasil diperbarui.'
            );
    }

    /**
     * =====================================================
     * LAPORAN & STATISTIK
     * =====================================================
     */
    public function laporan()
    {
        $inputTanggalMulai = trim(
            (string) $this->request->getGet('mulai')
        );

        $inputTanggalAkhir = trim(
            (string) $this->request->getGet('akhir')
        );

        $inputKlasifikasi = trim(
            (string) $this->request->getGet('klasifikasi')
        );

        $tanggalMulai = $inputTanggalMulai !== ''
            ? $inputTanggalMulai
            : date('Y-m-01');

        $tanggalAkhir = $inputTanggalAkhir !== ''
            ? $inputTanggalAkhir
            : date('Y-m-t');

        $isValidDate = static function (string $date): bool {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return false;
            }
            $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
            $errors = \DateTime::getLastErrors();
            if ($parsed === false) {
                return false;
            }
            if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
                return false;
            }
            return $parsed->format('Y-m-d') === $date;
        };

        if (! $isValidDate($tanggalMulai)) {
            return redirect()
                ->to(site_url('admin/laporan'))
                ->with('error', 'Tanggal mulai tidak valid. Gunakan format YYYY-MM-DD.');
        }

        if (! $isValidDate($tanggalAkhir)) {
            return redirect()
                ->to(site_url('admin/laporan'))
                ->with('error', 'Tanggal akhir tidak valid. Gunakan format YYYY-MM-DD.');
        }

        if ($tanggalMulai > $tanggalAkhir) {
            return redirect()
                ->to(site_url('admin/laporan'))
                ->with('error', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
        }

        $idKlasifikasi = ($inputKlasifikasi !== '' && ctype_digit($inputKlasifikasi))
            ? (int) $inputKlasifikasi
            : null;

        $data = $this->buildLaporanDataset($tanggalMulai, $tanggalAkhir, $idKlasifikasi);
        $data['klasifikasiList'] = (new KlasifikasiModel())
            ->orderBy('nama_klasifikasi', 'ASC')
            ->findAll();
        $data['riwayatLaporan'] = (new RiwayatLaporanModel())
            ->select('riwayat_laporan.*, users.nama_lengkap AS pembuat_laporan, klasifikasi.nama_klasifikasi')
            ->join('users', 'users.id_user = riwayat_laporan.id_user', 'left')
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = riwayat_laporan.id_klasifikasi', 'left')
            ->orderBy('riwayat_laporan.id_riwayat_laporan', 'DESC')
            ->findAll(30);
        $data['canSaveLaporan'] = ! $this->isReadOnlyViewer();

        return view('admin/laporan', $data);
    }

    public function simpanLaporan()
    {
        if ($this->isReadOnlyViewer()) {
            return redirect()
                ->back()
                ->with('error', 'Akun pimpinan tidak dapat mencatat riwayat laporan.');
        }

        $tanggalMulai = trim((string) $this->request->getPost('mulai'));
        $tanggalAkhir = trim((string) $this->request->getPost('akhir'));
        $inputKlasifikasi = trim((string) $this->request->getPost('klasifikasi'));
        $judulLaporan = trim((string) $this->request->getPost('judul_laporan'));

        if ($tanggalMulai === '' || $tanggalAkhir === '' || $tanggalMulai > $tanggalAkhir) {
            return redirect()
                ->back()
                ->with('error', 'Periode tanggal laporan tidak valid.');
        }

        $idKlasifikasi = ($inputKlasifikasi !== '' && ctype_digit($inputKlasifikasi))
            ? (int) $inputKlasifikasi
            : null;

        $dataset = $this->buildLaporanDataset($tanggalMulai, $tanggalAkhir, $idKlasifikasi);

        if ($judulLaporan === '') {
            $judulLaporan = 'Laporan Permohonan ' . date('d M Y', strtotime($tanggalMulai)) . ' - ' . date('d M Y', strtotime($tanggalAkhir));
        }

        $snapshot = [
            'status'          => $dataset['status'],
            'tujuan'          => $dataset['tujuan'],
            'klasifikasi'     => $dataset['klasifikasiStats'],
            'bulanan'         => $dataset['bulanan'],
            'totalLoopRevisi' => $dataset['totalLoopRevisi'],
        ];

        (new RiwayatLaporanModel())->insert([
            'id_user'          => (int) session('id_user'),
            'judul_laporan'    => $judulLaporan,
            'tanggal_mulai'    => $tanggalMulai,
            'tanggal_akhir'    => $tanggalAkhir,
            'id_klasifikasi'   => $idKlasifikasi,
            'total_permohonan' => (int) $dataset['total'],
            'total_transaksi'  => (int) $dataset['totalTransaksi'],
            'ringkasan_json'   => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return redirect()
            ->to(site_url('admin/laporan?mulai=' . urlencode($tanggalMulai) . '&akhir=' . urlencode($tanggalAkhir) . ($idKlasifikasi ? '&klasifikasi=' . $idKlasifikasi : '')))
            ->with('success', 'Laporan berhasil dicatat ke dalam riwayat laporan.');
    }

    public function laporanDetail(int $id)
    {
        $riwayat = (new RiwayatLaporanModel())
            ->select('riwayat_laporan.*, users.nama_lengkap AS pembuat_laporan, klasifikasi.nama_klasifikasi')
            ->join('users', 'users.id_user = riwayat_laporan.id_user', 'left')
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = riwayat_laporan.id_klasifikasi', 'left')
            ->find($id);

        if (! $riwayat) {
            return redirect()
                ->to(site_url('admin/laporan'))
                ->with('error', 'Riwayat laporan tidak ditemukan.');
        }

        $snapshot = json_decode((string) ($riwayat['ringkasan_json'] ?? '{}'), true);
        if (! is_array($snapshot)) {
            $snapshot = [];
        }

        return view('admin/laporan_detail', [
            'riwayat'  => $riwayat,
            'snapshot' => $snapshot,
        ]);
    }

    private function buildLaporanDataset(string $tanggalMulai, string $tanggalAkhir, ?int $idKlasifikasi): array
    {
        $startDt = $tanggalMulai . ' 00:00:00';
        $endDt = $tanggalAkhir . ' 23:59:59';

        $baseQuery = static function (?int $klasId) use ($startDt, $endDt): PermohonanModel {
            $m = new PermohonanModel();
            $m->where('tanggal_pengajuan >=', $startDt)
              ->where('tanggal_pengajuan <=', $endDt);
            if ($klasId !== null && $klasId > 0) {
                $m->where('id_klasifikasi', $klasId);
            }
            return $m;
        };

        $total = $baseQuery($idKlasifikasi)->countAllResults();

        $pendingPickupStatus = db_connect()
            ->table('status')
            ->where('nama_status', 'MENUNGGU VERIFIKASI PENGAMBILAN')
            ->get()
            ->getRowArray();

        $pendingPickupStatusId = $pendingPickupStatus
            ? (int) $pendingPickupStatus['id_status']
            : 0;

        $status = [
            'diajukan' => $baseQuery($idKlasifikasi)->where('id_status', 1)->countAllResults(),
            'diproses' => $baseQuery($idKlasifikasi)->where('id_status', 2)->countAllResults(),
            'ditolak'  => $baseQuery($idKlasifikasi)->where('id_status', 3)->countAllResults(),
            'selesai'  => $baseQuery($idKlasifikasi)->where('id_status', 4)->countAllResults(),
            'diambil'  => $baseQuery($idKlasifikasi)->where('id_status', 5)->countAllResults(),
            'menunggu_pengambilan' => $pendingPickupStatusId > 0
                ? $baseQuery($idKlasifikasi)->where('id_status', $pendingPickupStatusId)->countAllResults()
                : 0,
        ];

        $tujuanBuilder = (new PermohonanModel())
            ->select('tujuan.nama_tujuan, COUNT(permohonan.id_permohonan) AS total')
            ->join('tujuan', 'tujuan.id_tujuan = permohonan.id_tujuan')
            ->where('permohonan.tanggal_pengajuan >=', $startDt)
            ->where('permohonan.tanggal_pengajuan <=', $endDt);

        if ($idKlasifikasi !== null && $idKlasifikasi > 0) {
            $tujuanBuilder->where('permohonan.id_klasifikasi', $idKlasifikasi);
        }

        $tujuan = $tujuanBuilder
            ->groupBy('permohonan.id_tujuan, tujuan.nama_tujuan')
            ->orderBy('total', 'DESC')
            ->findAll();

        $klasifikasiBuilder = (new PermohonanModel())
            ->select("COALESCE(klasifikasi.nama_klasifikasi, 'Belum Diklasifikasikan') AS nama_klasifikasi, COUNT(permohonan.id_permohonan) AS total", false)
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi', 'left')
            ->where('permohonan.tanggal_pengajuan >=', $startDt)
            ->where('permohonan.tanggal_pengajuan <=', $endDt);

        if ($idKlasifikasi !== null && $idKlasifikasi > 0) {
            $klasifikasiBuilder->where('permohonan.id_klasifikasi', $idKlasifikasi);
        }

        $klasifikasiStats = $klasifikasiBuilder
            ->groupBy('permohonan.id_klasifikasi, klasifikasi.nama_klasifikasi')
            ->orderBy('total', 'DESC')
            ->findAll();

        $tren = [];
        $mulai = new \DateTime($tanggalMulai);
        $akhir = new \DateTime($tanggalAkhir);
        $mulai->setTime(0, 0, 0);
        $akhir->setTime(0, 0, 0);
        $mingguKe = 1;
        $cursor = clone $mulai;

        while ($cursor <= $akhir) {
            $weekStart = clone $cursor;
            $weekEnd = clone $cursor;
            $weekEnd->modify('+6 days');
            if ($weekEnd > $akhir) {
                $weekEnd = clone $akhir;
            }

            $weekModel = new PermohonanModel();
            $weekModel->where('tanggal_pengajuan >=', $weekStart->format('Y-m-d') . ' 00:00:00')
                      ->where('tanggal_pengajuan <=', $weekEnd->format('Y-m-d') . ' 23:59:59');
            if ($idKlasifikasi !== null && $idKlasifikasi > 0) {
                $weekModel->where('id_klasifikasi', $idKlasifikasi);
            }

            $tren[] = [
                'label' => 'W' . $mingguKe,
                'total' => $weekModel->countAllResults(),
            ];

            $mingguKe++;
            $cursor = clone $weekEnd;
            $cursor->modify('+1 day');
        }

        $bulananBuilder = (new PermohonanModel())
            ->select(
                "
                DATE_FORMAT(tanggal_pengajuan, '%Y-%m') AS periode,
                DATE_FORMAT(tanggal_pengajuan, '%M %Y') AS bulan,
                COUNT(id_permohonan) AS total,
                SUM(CASE WHEN id_status = 1 THEN 1 ELSE 0 END) AS diajukan,
                SUM(CASE WHEN id_status = 2 THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN id_status = 3 THEN 1 ELSE 0 END) AS ditolak,
                SUM(CASE WHEN id_status = 4 THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN id_status = 5 THEN 1 ELSE 0 END) AS diambil,
                SUM(CASE WHEN id_status = {$pendingPickupStatusId} THEN 1 ELSE 0 END) AS menunggu_pengambilan
                ",
                false
            )
            ->where('tanggal_pengajuan >=', $startDt)
            ->where('tanggal_pengajuan <=', $endDt);

        if ($idKlasifikasi !== null && $idKlasifikasi > 0) {
            $bulananBuilder->where('id_klasifikasi', $idKlasifikasi);
        }

        $bulanan = $bulananBuilder
            ->groupBy('periode, bulan')
            ->orderBy('periode', 'DESC')
            ->findAll();

        $transaksiBuilder = (new TransaksiPermohonanModel())
            ->select('transaksi_permohonan.*, permohonan.keperluan, klasifikasi.nama_klasifikasi, users.nama_lengkap AS nama_mahasiswa')
            ->join('permohonan', 'permohonan.id_permohonan = transaksi_permohonan.id_permohonan')
            ->join('users', 'users.id_user = permohonan.id_user', 'left')
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi', 'left')
            ->where('transaksi_permohonan.created_at >=', $startDt)
            ->where('transaksi_permohonan.created_at <=', $endDt);

        if ($idKlasifikasi !== null && $idKlasifikasi > 0) {
            $transaksiBuilder->where('permohonan.id_klasifikasi', $idKlasifikasi);
        }

        $transaksiHistory = $transaksiBuilder
            ->orderBy('transaksi_permohonan.id_transaksi', 'DESC')
            ->findAll(100);

        $totalTransaksi = count($transaksiHistory);
        $totalLoopRevisi = $baseQuery($idKlasifikasi)->where('loop_ke >', 1)->countAllResults();

        return [
            'total'            => $total,
            'status'           => $status,
            'tujuan'           => $tujuan,
            'klasifikasiStats' => $klasifikasiStats,
            'tren'             => $tren,
            'bulanan'          => $bulanan,
            'transaksiHistory' => $transaksiHistory,
            'totalTransaksi'   => $totalTransaksi,
            'totalLoopRevisi'  => $totalLoopRevisi,
            'tanggalMulai'     => $tanggalMulai,
            'tanggalAkhir'     => $tanggalAkhir,
            'idKlasifikasi'    => $idKlasifikasi,
        ];
    }
}