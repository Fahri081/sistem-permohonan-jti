<?= $this->extend('admin/layout') ?>

<?= $this->section('title') ?>
Detail Riwayat Laporan - JTI Signature
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$riwayat = is_array($riwayat ?? null) ? $riwayat : [];
$snapshot = is_array($snapshot ?? null) ? $snapshot : [];
$status = is_array($snapshot['status'] ?? null) ? $snapshot['status'] : [];
$tujuan = is_array($snapshot['tujuan'] ?? null) ? $snapshot['tujuan'] : [];
$klasifikasi = is_array($snapshot['klasifikasi'] ?? null) ? $snapshot['klasifikasi'] : [];
?>

<style>
    .hist-detail { max-width: 1120px; margin: 0 auto; display: grid; gap: 18px; }
    .hist-card { background: var(--surface); border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(15,23,42,.04); }
    .hist-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .hist-box { padding: 14px; border-radius: 12px; background: var(--surface-soft); border: 1px solid rgba(148, 163, 184, 0.14); }
    .hist-box span { display: block; font-size: 11px; color: var(--muted); font-weight: 700; }
    .hist-box strong { display: block; margin-top: 6px; font-size: 22px; color: var(--text); font-weight: 800; }
    .hist-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .hist-table th, .hist-table td { padding: 11px 14px; border-bottom: 1px solid rgba(148, 163, 184, 0.14); text-align: left; font-size: 13px; }
    .hist-table th { font-size: 11px; text-transform: uppercase; color: var(--muted); background: var(--surface-soft); }
    @media (max-width: 760px) { .hist-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<div class="hist-detail">
    <div>
        <a href="<?= site_url('admin/laporan') ?>" style="display:inline-flex;align-items:center;gap:7px;color:#2563EB;text-decoration:none;font-size:13px;font-weight:700;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Laporan & Statistik
        </a>
    </div>

    <section class="hist-card">
        <div style="font-size:11px;font-weight:800;text-transform:uppercase;color:#2563EB;letter-spacing:.08em;">Arsip History Laporan</div>
        <h1 style="margin:6px 0 8px;font-size:24px;color:var(--text);"><?= esc($riwayat['judul_laporan'] ?? 'Laporan') ?></h1>
        <p style="margin:0;color:var(--muted);font-size:13px;">
            Periode: <strong><?= esc(date('d M Y', strtotime((string) $riwayat['tanggal_mulai']))) ?></strong>
            — <strong><?= esc(date('d M Y', strtotime((string) $riwayat['tanggal_akhir']))) ?></strong>
            • Klasifikasi: <strong><?= esc($riwayat['nama_klasifikasi'] ?? 'Semua Klasifikasi') ?></strong>
            • Dicatat oleh: <strong><?= esc($riwayat['pembuat_laporan'] ?? 'Admin') ?></strong>
            pada <?= esc(! empty($riwayat['created_at']) ? date('d M Y, H:i', strtotime((string) $riwayat['created_at'])) : '-') ?>
        </p>

        <div class="hist-grid" style="margin-top:18px;">
            <div class="hist-box"><span>Total Permohonan</span><strong><?= (int) ($riwayat['total_permohonan'] ?? 0) ?></strong></div>
            <div class="hist-box"><span>Total Transaksi</span><strong><?= (int) ($riwayat['total_transaksi'] ?? 0) ?></strong></div>
            <div class="hist-box"><span>Permohonan Revisi (Loop &gt; 1)</span><strong><?= (int) ($snapshot['totalLoopRevisi'] ?? 0) ?></strong></div>
            <div class="hist-box"><span>Selesai + Diambil</span><strong><?= (int) (($status['selesai'] ?? 0) + ($status['diambil'] ?? 0)) ?></strong></div>
        </div>
    </section>

    <section class="hist-card">
        <h2 style="margin:0 0 12px;font-size:16px;color:var(--text);">Rekap per Klasifikasi</h2>
        <table class="hist-table">
            <thead>
                <tr><th>Klasifikasi</th><th>Jumlah Permohonan</th></tr>
            </thead>
            <tbody>
                <?php if (empty($klasifikasi)): ?>
                    <tr><td colspan="2" style="color:var(--muted);">Tidak ada data klasifikasi pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($klasifikasi as $row): ?>
                        <tr>
                            <td><?= esc($row['nama_klasifikasi'] ?? '-') ?></td>
                            <td><strong><?= (int) ($row['total'] ?? 0) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="hist-card">
        <h2 style="margin:0 0 12px;font-size:16px;color:var(--text);">Rekap per Tujuan</h2>
        <table class="hist-table">
            <thead>
                <tr><th>Tujuan</th><th>Jumlah Permohonan</th></tr>
            </thead>
            <tbody>
                <?php if (empty($tujuan)): ?>
                    <tr><td colspan="2" style="color:var(--muted);">Tidak ada data tujuan pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($tujuan as $row): ?>
                        <tr>
                            <td><?= esc($row['nama_tujuan'] ?? '-') ?></td>
                            <td><strong><?= (int) ($row['total'] ?? 0) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>
<?= $this->endSection() ?>
