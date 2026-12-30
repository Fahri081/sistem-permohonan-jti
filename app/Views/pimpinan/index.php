<?= $this->extend('pimpinan/layout') ?>

<?= $this->section('title') ?>
Dokumen Masuk - Panel Pimpinan
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$rows = is_array($permohonan ?? null) ? $permohonan : [];
$stats = is_array($statistik ?? null) ? $statistik : [];
$statusList = is_array($statusList ?? null) ? $statusList : [];
$roleLabel = match ($role ?? '') {
    'kajur'   => 'Kajur',
    'sekjur'  => 'Sekjur',
    'kps_sib' => 'KPS SIB',
    'kps_ti'  => 'KPS TI',
    default   => (string) ($targetName ?? 'Pimpinan'),
};
$formatDate = static function ($value): string {
    if (! $value) {
        return '-';
    }

    $timestamp = strtotime((string) $value);

    return $timestamp ? date('d M Y, H:i', $timestamp) : '-';
};
$statusIconMeta = static function ($statusName): array {
    $status = strtoupper(trim((string) $statusName));

    return match ($status) {
        'DIAJUKAN' => ['icon' => 'fa-regular fa-paper-plane', 'label' => 'Diajukan', 'color' => '#60a5fa', 'background' => 'rgba(59, 130, 246, 0.16)'],
        'DIPROSES' => ['icon' => 'fa-solid fa-spinner', 'label' => 'Diproses', 'color' => '#fbbf24', 'background' => 'rgba(245, 158, 11, 0.16)'],
        'DITOLAK' => ['icon' => 'fa-solid fa-circle-xmark', 'label' => 'Ditolak', 'color' => '#f87171', 'background' => 'rgba(239, 68, 68, 0.16)'],
        'SELESAI' => ['icon' => 'fa-regular fa-circle-check', 'label' => 'Selesai', 'color' => '#34d399', 'background' => 'rgba(16, 185, 129, 0.16)'],
        'DIAMBIL' => ['icon' => 'fa-solid fa-box-open', 'label' => 'Diambil', 'color' => '#818cf8', 'background' => 'rgba(99, 102, 241, 0.16)'],
        'MENUNGGU VERIFIKASI PENGAMBILAN' => ['icon' => 'fa-solid fa-clock', 'label' => 'Menunggu Verifikasi Pengambilan', 'color' => 'var(--muted)', 'background' => 'rgba(148, 163, 184, 0.16)'],
        default => ['icon' => 'fa-solid fa-circle-question', 'label' => trim((string) $statusName) ?: 'Status tidak diketahui', 'color' => 'var(--muted)', 'background' => 'rgba(148, 163, 184, 0.16)'],
    };
};
?>
<style>
    .leader-page { color: var(--text); }
    .leader-hero {
        margin-bottom: 20px;
        padding: 25px 28px;
        border-radius: 18px;
        background: linear-gradient(125deg,#142e52,#2456a2 68%,#4f46e5);
        color: #fff;
        box-shadow: 0 14px 32px rgba(20,46,82,.14);
    }
    .leader-hero small { color: #c9d9f3; font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .leader-hero h1 { margin: 7px 0 5px; font-size: 25px; letter-spacing: -.03em; }
    .leader-hero p { margin: 0; color: #dce8f8; font-size: 12px; }
    .leader-stat-grid { display: grid; grid-template-columns: repeat(5,minmax(0,1fr)); gap: 12px; margin-bottom: 18px; }
    .leader-stat-card { padding: 16px; border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 13px; background: var(--surface); }
    .leader-stat-card span { display: block; color: var(--muted); font-size: 10px; font-weight: 700; }
    .leader-stat-card strong { display: block; margin-top: 6px; color: var(--text); font-size: 23px; }
    .leader-card { border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 15px; background: var(--surface); box-shadow: 0 3px 12px rgba(20,46,82,.03); }
    .leader-filter { display: flex; align-items: end; gap: 10px; padding: 16px; border-bottom: 1px solid rgba(148, 163, 184, 0.14); }
    .leader-filter label { display: grid; flex: 1; gap: 6px; color: var(--muted); font-size: 10px; font-weight: 800; }
    .leader-filter input, .leader-filter select { height: 39px; padding: 0 11px; border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 8px; background: var(--surface); color: var(--text); font-size: 11px; }
    .leader-filter button { height: 39px; padding: 0 15px; border: 0; border-radius: 8px; background: #2563eb; color: #fff; font-size: 11px; font-weight: 800; cursor: pointer; }
    .leader-table-wrap { overflow-x: auto; }
    .leader-table { width: 100%; min-width: 820px; border-collapse: collapse; }
    .leader-table th { padding: 12px 14px; background: var(--surface-soft); color: var(--muted); font-size: 9px; letter-spacing: .06em; text-align: left; text-transform: uppercase; }
    .leader-table td { padding: 13px 14px; border-top: 1px solid rgba(148, 163, 184, 0.14); color: var(--muted); font-size: 11px; vertical-align: middle; }
    .leader-student strong, .leader-student span { display: block; }
    .leader-student strong { color: var(--text); font-size: 11px; }
    .leader-student span { margin-top: 3px; color: var(--muted); font-size: 10px; }
    .leader-status { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 9px; font-size: 13px; }
    .leader-open { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; background: rgba(59, 130, 246, 0.16); color: #60a5fa; font-size: 14px; text-decoration: none; }
    .leader-empty { padding: 32px 16px; color: var(--muted); font-size: 12px; text-align: center; }
    @media (max-width: 900px) { .leader-stat-grid { grid-template-columns: repeat(3,minmax(0,1fr)); } }
    @media (max-width: 600px) {
        .leader-hero { padding: 20px; }
        .leader-hero h1 { font-size: 21px; }
        .leader-stat-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .leader-filter { align-items: stretch; flex-direction: column; }
        .leader-filter label { flex: auto; }
    }
</style>

<div class="leader-page">
    <section class="leader-hero">
        <h1>Dokumen Masuk - <?= esc($roleLabel) ?></h1>
    </section>

    <section class="leader-stat-grid" aria-label="Ringkasan dokumen">
        <div class="leader-stat-card"><span>Total Masuk</span><strong><?= (int) ($stats['total'] ?? 0) ?></strong></div>
        <div class="leader-stat-card"><span>Diajukan</span><strong><?= (int) ($stats['diajukan'] ?? 0) ?></strong></div>
        <div class="leader-stat-card"><span>Diproses</span><strong><?= (int) ($stats['diproses'] ?? 0) ?></strong></div>
        <div class="leader-stat-card"><span>Selesai</span><strong><?= (int) ($stats['selesai'] ?? 0) ?></strong></div>
        <div class="leader-stat-card"><span>Diambil</span><strong><?= (int) ($stats['diambil'] ?? 0) ?></strong></div>
    </section>

    <section class="leader-card">
        <form class="leader-filter" method="get" action="<?= site_url('pimpinan') ?>">
            <label>
                Cari dokumen
                <input type="search" name="keyword" value="<?= esc($keyword ?? '') ?>" placeholder="Nama, NIM, klasifikasi, atau keperluan">
            </label>
            <label>
                Status
                <select name="status">
                    <option value="">Semua status</option>
                    <?php foreach ($statusList as $status): ?>
                        <option value="<?= (int) $status['id_status'] ?>" <?= (string) ($statusFilter ?? '') === (string) $status['id_status'] ? 'selected' : '' ?>>
                            <?= esc(ucfirst(strtolower((string) $status['nama_status']))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Terapkan</button>
        </form>
        <div class="leader-table-wrap">
            <table class="leader-table">
                <thead>
                    <tr>
                        <th>Aksi</th>
                        <th>Status</th>
                        <th>No</th>
                        <th>Mahasiswa &amp; NIM</th>
                        <th>Klasifikasi</th>
                        <th>Keperluan</th>
                        <th>Tanggal Pengajuan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td class="leader-empty" colspan="7">Belum ada dokumen yang ditujukan kepada <?= esc($targetName) ?>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <?php $statusMeta = $statusIconMeta($row['nama_status'] ?? null); ?>
                            <tr>
                                <td>
                                    <a class="leader-open"
                                        href="<?= site_url('pimpinan/permohonan/' . (int) $row['id_permohonan']) ?>"
                                        title="Lihat detail dan beri catatan"
                                        aria-label="Lihat detail dan beri catatan">
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                    </a>
                                </td>
                                <td>
                                    <span class="leader-status"
                                        title="<?= esc($statusMeta['label']) ?>"
                                        aria-label="<?= esc($statusMeta['label']) ?>"
                                        style="color:<?= esc($statusMeta['color']) ?>;background:<?= esc($statusMeta['background']) ?>;">
                                        <i class="<?= esc($statusMeta['icon']) ?>" aria-hidden="true"></i>
                                    </span>
                                </td>
                                <td><?= $index + 1 ?></td>
                                <td class="leader-student">
                                    <strong><?= esc($row['nama_lengkap'] ?? '-') ?></strong>
                                    <span><?= esc($row['nim'] ?? '-') ?></span>
                                </td>
                                <td><?= esc($row['nama_klasifikasi'] ?? '-') ?></td>
                                <td><?= esc($row['keperluan'] ?? '-') ?></td>
                                <td><?= esc($formatDate($row['tanggal_pengajuan'] ?? null)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
