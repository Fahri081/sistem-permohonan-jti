<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
$rows = is_array($permohonan ?? null) ? $permohonan : [];
$keywordValue = esc($keyword ?? ($_GET['keyword'] ?? ''));
$statusValue = (string) (
    $statusFilter ??
    ($_GET['status'] ?? '')
);
$klasifikasiValue = (string) (
    $klasifikasiFilter ??
    ($_GET['klasifikasi'] ?? '')
);
$klasifikasiList = is_array($klasifikasiList ?? null) ? $klasifikasiList : [];
$isReadOnly = (bool) ($isReadOnly ?? false);

$statusMap = [
    1 => [
        'label' => 'Diajukan',
        'class' => 'submitted',
        'desc'  => 'Menunggu pemeriksaan',
        'icon'  => 'fa-regular fa-paper-plane',
    ],

    2 => [
        'label' => 'Diproses',
        'class' => 'processing',
        'desc'  => 'Sedang diproses',
        'icon'  => 'fa-solid fa-spinner',
    ],

    3 => [
        'label' => 'Ditolak',
        'class' => 'rejected',
        'desc'  => 'Perlu perbaikan',
        'icon'  => 'fa-solid fa-circle-xmark',
    ],

    4 => [
        'label' => 'Selesai',
        'class' => 'done',
        'desc'  => 'Dokumen selesai',
        'icon'  => 'fa-regular fa-circle-check',
    ],

    5 => [
        'label' => 'Diambil',
        'class' => 'picked',
        'desc'  => 'Sudah diambil',
        'icon'  => 'fa-solid fa-box-open',
    ],
];

$pendingPickupStatusId = (int) (
    $pendingPickupStatusId ?? 0
);

if ($pendingPickupStatusId > 0) {
    $statusMap[$pendingPickupStatusId] = [
        'label' => 'Menunggu Verifikasi',
        'class' => 'pending',
        'desc'  => 'Menunggu verifikasi pengambilan',
        'icon'  => 'fa-solid fa-clock',
    ];
}

$getStatusId = static function (array $item): int {
    if (isset($item['id_status'])) return (int) $item['id_status'];
    if (isset($item['status_id'])) return (int) $item['status_id'];
    if (isset($item['status_permohonan'])) return (int) $item['status_permohonan'];
    return 0;
};

$getStatusName = static function (array $item) use ($statusMap, $getStatusId): string {
    $id = $getStatusId($item);
    if (isset($statusMap[$id])) return $statusMap[$id]['label'];
    return (string) ($item['nama_status'] ?? $item['status'] ?? 'Tidak diketahui');
};

$statistik = is_array($statistik ?? null)
    ? $statistik
    : [];

$total = (int) ($statistik['total'] ?? 0);
$diajukan = (int) ($statistik['diajukan'] ?? 0);
$diproses = (int) ($statistik['diproses'] ?? 0);
$ditolak = (int) ($statistik['ditolak'] ?? 0);
$selesai = (int) ($statistik['selesai'] ?? 0);
$diambil = (int) ($statistik['diambil'] ?? 0);
$menungguPengambilan = (int) (  
    $statistik['menunggu_pengambilan'] ?? 0
);
$jumlahHasil = count($rows);

$formatDate = static function ($value): string {
    if (!$value) return '-';
    $timestamp = strtotime((string) $value);
    return $timestamp ? date('d M Y', $timestamp) : (string) $value;
};

$initials = static function ($name): string {
    $name = trim((string) $name);
    if ($name === '') return 'M';
    $parts = preg_split('/\s+/', $name);
    $result = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $result .= strtoupper(substr($parts[count($parts) - 1], 0, 1));
    return substr($result, 0, 2);
};
?>

<style>
    .admin-requests-page { --navy:#142E52; --blue:#2563EB; --soft:#EAF1FF; --indigo:#4F46E5; --success:#059669; --warning:#D97706; --danger:#DC2626; color:var(--text); }
    .admin-requests-page * { box-sizing:border-box; }
    .admin-requests-hero { background:linear-gradient(135deg,#142E52 0%,#1f4380 55%,#4F46E5 100%); color:#fff; border-radius:22px; padding:30px; position:relative; overflow:hidden; box-shadow:0 16px 36px rgba(20,46,82,.16); }
    .admin-requests-hero::after { content:""; position:absolute; width:260px; height:260px; border-radius:50%; right:-80px; top:-110px; background:rgba(255,255,255,.10); }
    .hero-eyebrow { font-size:12px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; opacity:.75; margin-bottom:10px; }
    .hero-title { margin:0; font-size:30px; line-height:1.2; font-weight:800; letter-spacing:-.03em; position:relative; z-index:1; }
    .hero-copy { margin:9px 0 0; max-width:720px; color:rgba(255,255,255,.85); font-size:14px; line-height:1.7; position:relative; z-index:1; }

    .request-stats {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 12px;
    margin: 18px 0;
}

.request-stat {
    min-width: 0;
    padding: 16px;
}

.request-stat-label {
    color: var(--muted);
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.request-stat-value {
    font-size: 24px;
    font-weight: 800;
    margin-top: 7px;
}
    .request-stat { background:var(--surface, #0f172a); border:1px solid var(--border); border-radius:16px; padding:18px; box-shadow:none; }
    .request-stat-top { display:flex; justify-content:space-between; gap:10px; align-items:center; }
    .request-stat-label { color:var(--muted); font-size:12px; font-weight:700; }
    .request-stat-value { color:var(--text); font-size:25px; font-weight:800; margin-top:7px; }
    .request-dot { width:9px; height:9px; border-radius:50%; background:#94A3B8; flex:0 0 auto; }
    .request-stat.submitted .request-dot {
    background: #2563EB;
}

.request-stat.processing .request-dot {
    background: #D97706;
}

.request-stat.rejected .request-dot {
    background: #DC2626;
}

.request-stat.done .request-dot {
    background: #059669;
}

.request-stat.picked .request-dot {
    background: #4F46E5;
}

.request-stat.pending .request-dot {
    background: #64748B;
}

    .request-panel { background:var(--surface); border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow:0 10px 28px rgba(15,23,42,.05); }
    .request-panel-head { padding:20px 20px 16px; border-bottom:1px solid var(--border); }
    .request-panel-title-row { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; margin-bottom:16px; }
    .request-panel-title { margin:0; font-size:19px; font-weight:800; }
    .request-panel-subtitle { margin:5px 0 0; color:var(--muted); font-size:13px; }
    .request-count { font-size:12px; font-weight:800; color:var(--navy); background:var(--soft); padding:8px 11px; border-radius:999px; white-space:nowrap; }
    .request-filters { display:grid; grid-template-columns:minmax(0,1fr) 180px 190px auto; gap:10px; }
    .request-input, .request-select { width:100%; border:1px solid var(--border); background:var(--surface); border-radius:11px; padding:11px 13px; font:inherit; font-size:13px; color:var(--text); outline:none; transition:.18s ease; }
    .request-input:focus, .request-select:focus { border-color:#93C5FD; box-shadow:0 0 0 4px rgba(37,99,235,.10); }
    .request-search-wrap { position:relative; }
    .request-search-wrap svg { position:absolute; width:16px; height:16px; left:13px; top:50%; transform:translateY(-50%); color:var(--muted); pointer-events:none; }
    .request-search-wrap .request-input { padding-left:39px; }
    .btn-filter { border:0; border-radius:11px; padding:11px 16px; font-weight:800; font-size:13px; cursor:pointer; background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; box-shadow:0 8px 16px rgba(37,99,235,.18); }
    .btn-reset { display:inline-flex; align-items:center; justify-content:center; padding:11px 14px; border:1px solid var(--border); border-radius:11px; background:var(--surface); color:var(--muted); text-decoration:none; font-size:13px; font-weight:700; }
    .filter-actions { display:flex; gap:8px; }

    .table-wrap { width:100%; overflow:auto; }
    .request-table { width:100%; border-collapse:collapse; min-width:900px; }
    .request-table th { padding:13px 18px; background:var(--surface-soft); border-bottom:1px solid var(--border); color:var(--muted); font-size:10px; text-transform:uppercase; letter-spacing:.08em; font-weight:800; text-align:left; }
    .request-table td { padding:16px 18px; border-bottom:1px solid rgba(148, 163, 184, 0.14); vertical-align:middle; font-size:13px; }
    .request-table tbody tr:hover { background:var(--surface-soft); }
    .request-table tbody tr:last-child td { border-bottom:0; }
    .req-id { font-weight:800; color:var(--text); white-space:nowrap; }
    .student-cell { display:flex; align-items:center; gap:11px; min-width:190px; }
    .student-avatar { width:36px; height:36px; border-radius:12px; background:var(--soft); color:var(--blue); display:grid; place-items:center; font-weight:800; font-size:12px; flex:0 0 auto; }
    .student-name { font-weight:800; color:var(--text); }
    .student-nim { margin-top:3px; color:var(--muted); font-size:11px; }
    .purpose-cell { max-width:270px; }
    .purpose-title { font-weight:700; line-height:1.45; }
    .date-cell { white-space:nowrap; color:var(--muted); }
    .status-badge { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:10px; font-size:14px; }
    .status-badge::before { display:none; }
    .status-badge.submitted {
    color: #60a5fa;
    background: rgba(59, 130, 246, 0.16);
}

.status-badge.processing {
    color: #fbbf24;
    background: rgba(245, 158, 11, 0.16);
}

.status-badge.rejected {
    color: #f87171;
    background: rgba(239, 68, 68, 0.16);
}

.status-badge.done {
    color: #34d399;
    background: rgba(16, 185, 129, 0.16);
}

.status-badge.picked {
    color: #818cf8;
    background: rgba(99, 102, 241, 0.16);
}

.status-badge.pending {
    color: var(--muted);
    background: var(--surface-soft);
}

.status-badge.unknown {
    color: var(--muted);
    background: var(--surface-soft);
}
    .action-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    width: 36px;
    height: 36px;

    padding: 0;

    border: 1px solid rgba(148, 163, 184, 0.14);
    border-radius: 10px;

    color: var(--blue);
    background: var(--surface-soft);

    font-size: 14px;
    font-weight: 800;

    text-decoration: none;

    flex-shrink: 0;

    box-sizing: border-box;
}

.action-link:hover {
    background: #DBEAFE;
}

    .action-group { display:flex; align-items:center; gap:7px; }
    .classification-modal { width:min(460px, calc(100vw - 32px)); border:1px solid var(--border); border-radius:16px; padding:0; background:var(--surface); color:var(--text); box-shadow:0 24px 64px rgba(15,23,42,.30); }
    .classification-modal::backdrop { background:rgba(2,6,23,.72); backdrop-filter:blur(4px); }
    .classification-modal-header { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px 20px; border-bottom:1px solid var(--border); }
    .classification-modal-header h3 { margin:0; font-size:17px; }
    .classification-modal-close { width:34px; height:34px; border:0; border-radius:9px; background:transparent; color:var(--muted); cursor:pointer; }
    .classification-modal-body { padding:20px; }
    .classification-modal-body label { display:block; margin-bottom:8px; color:var(--text); font-size:12px; font-weight:800; }
    .classification-modal-select { width:100%; height:42px; border:1px solid var(--border); border-radius:10px; background:var(--surface-soft); color:var(--text); padding:0 12px; }
    .classification-modal-select option { background:var(--surface); color:var(--text); }
    .classification-modal-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:18px; }
    .classification-modal-cancel, .classification-modal-save { height:40px; border-radius:10px; padding:0 14px; font-weight:800; cursor:pointer; }
    .classification-modal-cancel { border:1px solid var(--border); background:transparent; color:var(--text); }
    .classification-modal-save { border:0; background:var(--blue); color:#fff; }
    [data-theme="light"] .admin-requests-page { --text:#172033; --muted:#667085; --border:#e2e8f0; --bg:#f4f7fc; }
    [data-theme="light"] .request-stat, [data-theme="light"] .request-panel, [data-theme="light"] .request-table th, [data-theme="light"] .request-table tbody tr:hover, [data-theme="light"] .btn-reset, [data-theme="light"] .action-link, [data-theme="light"] .empty-icon, [data-theme="light"] .pagination-btn { background:#ffffff; }
    [data-theme="light"] .request-table th { color:#667085; }
    [data-theme="light"] .date-cell { color:#475467; }
    [data-theme="light"] .pagination-btn { color:#475467; }
    [data-theme="light"] .pagination-btn:hover, [data-theme="light"] .pagination-btn.disabled { background:#f1f5f9; color:#475467; }

    .empty-state { padding:52px 24px; text-align:center; }
    .empty-icon { width:56px; height:56px; margin:0 auto 14px; border-radius:18px; background:var(--surface-soft); color:var(--muted); display:grid; place-items:center; }
    .empty-title { font-size:17px; font-weight:800; margin-bottom:6px; }
    .empty-copy { max-width:440px; margin:0 auto; color:var(--muted); font-size:13px; line-height:1.7; }
    .pagination-wrap { padding:15px 18px; border-top:1px solid var(--border); display:flex; justify-content:space-between; gap:16px; align-items:center; color:var(--muted); font-size:12px; flex-wrap:wrap; }
    .pagination-info { line-height:1.5; }
    .pagination-info strong { color:var(--text); font-weight:800; }
    .pagination-controls { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
    .pagination-btn { min-width:34px; height:34px; padding:0 10px; border:1px solid var(--border); border-radius:10px; display:inline-flex; align-items:center; justify-content:center; color:var(--muted); background:var(--surface); text-decoration:none; font-size:12px; font-weight:800; transition:.15s ease; }
    .pagination-btn:hover { background:var(--surface-soft); border-color:rgba(148, 163, 184, 0.14); color:var(--text); }
    .pagination-btn.active { background:var(--blue); border-color:var(--blue); color:#fff; }
    .pagination-btn.disabled { color:var(--muted); background:var(--surface-soft); pointer-events:none; }
    .pagination-ellipsis { padding:0 3px; color:var(--muted); font-weight:800; }


   @media (max-width: 700px) {
        .pagination-wrap { align-items:flex-start; }
        .pagination-controls { width:100%; }
    }

   @media (max-width: 1000px) {
    .request-stats {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .admin-requests-hero {
        padding: 24px;
        border-radius: 18px;
    }

    .hero-title {
        font-size: 24px;
    }

    .request-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .request-panel-head {
        padding: 16px;
    }

    .request-panel-title-row {
        display: block;
    }

    .request-count {
        display: inline-block;
        margin-top: 9px;
    }

    .request-filters {
        grid-template-columns: 1fr;
    }

    .filter-actions {
        width: 100%;
    }

    .filter-actions > * {
        flex: 1;
    }
}

@media (max-width: 480px) {
    .request-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .request-stat {
        padding: 14px;
    }

    .request-stat-value {
        font-size: 21px;
    }
}
</style>

<div class="admin-requests-page">
    <section class="admin-requests-hero">
        <h1 class="hero-title">Semua Permohonan</h1>
    </section>

    <section class="request-stats" aria-label="Ringkasan permohonan">

    <!-- TOTAL -->
    <div class="request-stat">
        <div class="request-stat-top">
            <span class="request-stat-label">Total</span>
            <span class="request-dot"></span>
        </div>

        <div class="request-stat-value">
            <?= $total ?>
        </div>
    </div>


    <!-- DIAJUKAN -->
    <div class="request-stat submitted">
        <div class="request-stat-top">
            <span class="request-stat-label">Diajukan</span>
            <span class="request-dot"></span>
        </div>

        <div class="request-stat-value">
            <?= $diajukan ?>
        </div>
    </div>


    <!-- DIPROSES -->
    <div class="request-stat processing">
        <div class="request-stat-top">
            <span class="request-stat-label">Diproses</span>
            <span class="request-dot"></span>
        </div>

        <div class="request-stat-value">
            <?= $diproses ?>
        </div>
    </div>


    <!-- DITOLAK -->
    <div class="request-stat rejected">
        <div class="request-stat-top">
            <span class="request-stat-label">Ditolak</span>
            <span class="request-dot"></span>
        </div>

        <div class="request-stat-value">
            <?= $ditolak ?>
        </div>
    </div>


    <!-- SELESAI -->
    <div class="request-stat done">
        <div class="request-stat-top">
            <span class="request-stat-label">Selesai</span>
            <span class="request-dot"></span>
        </div>

        <div class="request-stat-value">
            <?= $selesai ?>
        </div>
    </div>


   <!-- DIAMBIL -->
<div class="request-stat picked">
    <div class="request-stat-top">
        <span class="request-stat-label">Diambil</span>
        <span class="request-dot"></span>
    </div>

    <div class="request-stat-value">
        <?= $diambil ?>
    </div>
</div>


<!-- MENUNGGU VERIFIKASI -->
<div class="request-stat pending">
    <div class="request-stat-top">
        <span class="request-stat-label">
            Menunggu Verifikasi
        </span>

        <span class="request-dot"></span>
    </div>

    <div class="request-stat-value">
        <?= $menungguPengambilan ?>
    </div>
</div>
</section>
    <section class="request-panel">
        <div class="request-panel-head">
            <div class="request-panel-title-row">
                <div>
                    <h2 class="request-panel-title">Daftar Permohonan</h2>
                </div>
                <div class="request-count"><?= $jumlahHasil ?> permohonan</div>
            </div>

            <form method="get" action="<?= site_url('admin/permohonan') ?>" class="request-filters">
                <div class="request-search-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                    <input class="request-input" type="search" name="keyword" value="<?= $keywordValue ?>" placeholder="Cari nama, NIM, ID, tujuan, klasifikasi, atau status...">
                </div>
                <select class="request-select" name="klasifikasi" aria-label="Filter klasifikasi">
                    <option value="">Semua klasifikasi</option>
                    <?php foreach ($klasifikasiList as $kl): ?>
                        <option value="<?= (int) $kl['id_klasifikasi'] ?>" <?= $klasifikasiValue === (string) $kl['id_klasifikasi'] ? 'selected' : '' ?>>
                            <?= esc($kl['nama_klasifikasi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select class="request-select" name="status" aria-label="Filter status">
                    <option value="">Semua status</option>
                    <?php foreach ($statusMap as $id => $meta): ?>
                        <option value="<?= $id ?>" <?= $statusValue === (string) $id ? 'selected' : '' ?>><?= esc($meta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Terapkan</button>
                    <a class="btn-reset" href="<?= site_url('admin/permohonan') ?>">Reset</a>
                </div>
            </form>
        </div>

        <?php if ($rows): ?>
            <div class="table-wrap">
                <table class="request-table">
                    <thead>
                        <tr>
                            <th>Aksi</th>
                            <th>Status</th>
                            <th>ID Permohonan</th>
                            <th>Mahasiswa</th>
                            <th>Klasifikasi &amp; Tujuan</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $item): ?>
                        <?php
                        $statusId = $getStatusId($item);
                        $statusName = $getStatusName($item);
                        $statusMeta = $statusMap[$statusId] ?? ['class' => 'unknown', 'icon' => 'fa-solid fa-circle-question'];
                        $statusIcon = $statusMeta['icon'] ?? 'fa-solid fa-circle-dot';
                        $studentName = $item['nama_lengkap'] ?? $item['nama_mahasiswa'] ?? $item['nama_user'] ?? $item['nama'] ?? 'Mahasiswa';
                        $nim = $item['nim'] ?? '-';
                        $klasifikasiNama = trim((string) ($item['nama_klasifikasi'] ?? '')) ?: 'Belum diklasifikasi';
                        $target = $item['nama_tujuan'] ?? $item['tujuan'] ?? 'Tidak diketahui';
                        $purpose = $item['keperluan'] ?? $item['deskripsi'] ?? '-';
                        $id = $item['id_permohonan'] ?? $item['id'] ?? '-';
                        $loopKe = max(1, (int) ($item['loop_ke'] ?? 1));
                        $date = $item['tanggal_pengajuan'] ?? $item['created_at'] ?? $item['tanggal'] ?? null;
                        ?>
                        <tr>
                            <td>
                                <div class="action-group">
                                    <a class="action-link" href="<?= site_url('admin/permohonan/' . $id) ?>" title="Lihat Detail &amp; Komentar" aria-label="Detail Permohonan">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                    <?php if (! $isReadOnly): ?>
                                        <button
                                            type="button"
                                            class="action-link classification-edit-button"
                                            data-modal="classification-modal-<?= (int) $id ?>"
                                            data-current-classification="<?= esc((string) ($item['id_klasifikasi'] ?? '')) ?>"
                                            title="Edit Klasifikasi"
                                            aria-label="Edit Klasifikasi Permohonan <?= esc((string) $id) ?>"
                                        >
                                            <i class="fa-solid fa-tag"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge <?= esc($statusMeta['class']) ?>" title="<?= esc($statusName) ?>" aria-label="<?= esc($statusName) ?>">
                                    <i class="<?= esc($statusIcon) ?>"></i>
                                </span>
                            </td>
                            <td>
                                <div class="req-id">#REQ-<?= str_pad((string) $id, 4, '0', STR_PAD_LEFT) ?></div>
                                <?php if ($loopKe > 1): ?>
                                    <div style="margin-top:4px;font-size:10px;font-weight:800;color:#818cf8;">Loop #<?= $loopKe ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="student-cell">
                                    <div class="student-avatar"><?= esc($initials($studentName)) ?></div>
                                    <div>
                                        <div class="student-name"><?= esc($studentName) ?></div>
                                        <div class="student-nim">NIM <?= esc($nim) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="purpose-cell">
                                <div style="display:inline-block;margin-bottom:4px;padding:2px 7px;border-radius:6px;background:rgba(59, 130, 246, 0.16);color:#60a5fa;font-size:10px;font-weight:800;"><?= esc($klasifikasiNama) ?></div>
                                <div class="purpose-title"><?= esc($target) ?></div>
                                <div class="student-nim"><?= esc(mb_strimwidth((string) $purpose, 0, 60, '…', 'UTF-8')) ?></div>
                            </td>
                            <td class="date-cell"><?= esc($formatDate($date)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h8l4 4v14H7z"></path><path d="M15 3v5h5"></path><path d="M10 13h6M10 17h4"></path></svg>
                </div>
                <div class="empty-title">Belum ada permohonan</div>
                <p class="empty-copy">Tidak ada data yang cocok dengan pencarian atau filter yang digunakan.</p>
            </div>
        <?php endif; ?>

<?php
        $totalFiltered = (int) ($totalFiltered ?? $jumlahHasil);
        $currentPage = max(1, (int) ($currentPage ?? 1));
        $totalPages = max(1, (int) ($totalPages ?? 1));
        $perPage = max(1, (int) ($perPage ?? 10));

        $firstItem = $totalFiltered > 0
            ? (($currentPage - 1) * $perPage) + 1
            : 0;
        $lastItem = $totalFiltered > 0
            ? min($currentPage * $perPage, $totalFiltered)
            : 0;

        $buildPageUrl = static function (int $page) use ($keywordValue, $statusValue, $klasifikasiValue): string {
            $params = ['page' => $page];

            if ($keywordValue !== '') {
                $params['keyword'] = html_entity_decode($keywordValue, ENT_QUOTES, 'UTF-8');
            }

            if ($statusValue !== '') {
                $params['status'] = $statusValue;
            }

            if ($klasifikasiValue !== '') {
                $params['klasifikasi'] = $klasifikasiValue;
            }

            return site_url('admin/permohonan') . '?' . http_build_query($params);
        };

        $visiblePages = [];
        if ($totalPages <= 7) {
            $visiblePages = range(1, $totalPages);
        } else {
            $visiblePages[] = 1;

            $startPage = max(2, $currentPage - 1);
            $endPage = min($totalPages - 1, $currentPage + 1);

            if ($startPage > 2) {
                $visiblePages[] = '...';
            }

            for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++) {
                $visiblePages[] = $pageNumber;
            }

            if ($endPage < $totalPages - 1) {
                $visiblePages[] = '...';
            }

            $visiblePages[] = $totalPages;
        }
        ?>

        <div class="pagination-wrap">
            <div class="pagination-info">
                <?php if ($totalFiltered > 0): ?>
                    Menampilkan <strong><?= $firstItem ?>–<?= $lastItem ?></strong> dari <strong><?= $totalFiltered ?></strong> permohonan
                <?php else: ?>
                    Tidak ada permohonan yang cocok
                <?php endif; ?>
            </div>

            <?php if ($totalFiltered > 0 && $totalPages > 1): ?>
                <div class="pagination-controls" aria-label="Navigasi halaman">
                    <?php if ($currentPage > 1): ?>
                        <a class="pagination-btn" href="<?= esc($buildPageUrl($currentPage - 1)) ?>" aria-label="Halaman sebelumnya">‹</a>
                    <?php else: ?>
                        <span class="pagination-btn disabled" aria-hidden="true">‹</span>
                    <?php endif; ?>

                    <?php foreach ($visiblePages as $pageNumber): ?>
                        <?php if ($pageNumber === '...'): ?>
                            <span class="pagination-ellipsis">…</span>
                        <?php else: ?>
                            <a
                                class="pagination-btn <?= $currentPage === (int) $pageNumber ? 'active' : '' ?>"
                                href="<?= esc($buildPageUrl((int) $pageNumber)) ?>"
                                <?= $currentPage === (int) $pageNumber ? 'aria-current="page"' : '' ?>
                            >
                                <?= $pageNumber ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="pagination-btn" href="<?= esc($buildPageUrl($currentPage + 1)) ?>" aria-label="Halaman berikutnya">›</a>
                    <?php else: ?>
                        <span class="pagination-btn disabled" aria-hidden="true">›</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php foreach ($rows as $item): ?>
    <?php $id = $item['id_permohonan'] ?? $item['id'] ?? null; ?>
    <?php if (! $isReadOnly && $id !== null): ?>
        <dialog class="classification-modal" id="classification-modal-<?= (int) $id ?>">
            <form method="post" action="<?= site_url('admin/permohonan/' . (int) $id . '/klasifikasi') ?>">
                <?= csrf_field() ?>
                <div class="classification-modal-header">
                    <h3>Edit Klasifikasi</h3>
                    <button type="button" class="classification-modal-close" aria-label="Tutup modal" data-close-modal><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="classification-modal-body">
                    <label for="classification-select-<?= (int) $id ?>">Klasifikasi Permohonan</label>
                    <select class="classification-modal-select" id="classification-select-<?= (int) $id ?>" name="id_klasifikasi">
                        <option value="" <?= ($item['id_klasifikasi'] ?? null) === null ? 'selected' : '' ?>>-- Belum diklasifikasi --</option>
                        <?php foreach ($klasifikasiList as $kl): ?>
                            <?php if (! isset($kl['is_active']) || (int) $kl['is_active'] === 1): ?>
                                <option value="<?= (int) $kl['id_klasifikasi'] ?>" <?= (int) ($item['id_klasifikasi'] ?? 0) === (int) $kl['id_klasifikasi'] ? 'selected' : '' ?>><?= esc($kl['nama_klasifikasi']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <div class="classification-modal-actions">
                        <button type="button" class="classification-modal-cancel" data-close-modal>Batal</button>
                        <button type="submit" class="classification-modal-save">Simpan</button>
                    </div>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
<?php endforeach; ?>

<script>
(function () {
    document.querySelectorAll('.classification-edit-button').forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = document.getElementById(button.dataset.modal);
            if (modal) modal.showModal();
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = button.closest('dialog');
            if (modal) modal.close();
        });
    });
    document.querySelectorAll('.classification-modal').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) modal.close();
        });
    });
})();
</script>

<?= $this->endSection() ?>
