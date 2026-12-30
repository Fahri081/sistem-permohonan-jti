<?= $this->extend('pimpinan/layout') ?>

<?= $this->section('title') ?>
Detail Permohonan - Panel Pimpinan
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$id = (int) ($permohonan['id_permohonan'] ?? 0);
$buktiFisik = is_array($buktiFisik ?? null) ? $buktiFisik : [];
$buktiPengambilan = is_array($buktiPengambilan ?? null) ? $buktiPengambilan : [];
$formatDate = static function ($value): string {
    if (! $value) {
        return '-';
    }

    $timestamp = strtotime((string) $value);

    return $timestamp ? date('d M Y, H:i', $timestamp) . ' WIB' : '-';
};
$evidenceUrl = static function (string $type, string $filename) use ($id): string {
    return site_url('pimpinan/permohonan/' . $id . '/' . $type . '/' . rawurlencode($filename));
};
?>
<style>
    .leader-detail { max-width: 1180px; margin: 0 auto; color: var(--text); }
    .leader-detail-back { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 15px; color: var(--muted); font-size: 11px; font-weight: 700; text-decoration: none; }
    .leader-detail-hero { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 18px; padding: 22px 24px; border-radius: 16px; background: linear-gradient(125deg,#142e52,#2456a2); color: #fff; }
    .leader-detail-hero small { color: #c9d9f3; font-size: 10px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
    .leader-detail-hero h1 { margin: 6px 0 0; font-size: 22px; }
    .leader-detail-status { padding: 7px 10px; border-radius: 99px; background: rgba(255,255,255,.17); color: #fff; font-size: 10px; font-weight: 800; white-space: nowrap; }
    .leader-detail-grid { display: grid; grid-template-columns: minmax(0,1.4fr) minmax(260px,.8fr); gap: 15px; }
    .leader-detail-card { margin-bottom: 15px; padding: 18px; border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 14px; background: var(--surface); }
    .leader-detail-card h2 { margin: 0 0 14px; color: var(--text); font-size: 13px; }
    .leader-info-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 14px; }
    .leader-info span, .leader-info strong { display: block; }
    .leader-info span { margin-bottom: 4px; color: var(--muted); font-size: 9px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .leader-info strong { color: var(--text); font-size: 11px; line-height: 1.55; overflow-wrap: anywhere; }
    .leader-description { margin: 0; color: var(--muted); font-size: 11px; line-height: 1.7; white-space: pre-line; }
    .leader-rejection { padding: 11px 12px; border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 9px; background: rgba(239, 68, 68, 0.16); color: #f87171; font-size: 11px; line-height: 1.6; }
    .leader-gallery { display: grid; grid-template-columns: repeat(auto-fill,minmax(120px,1fr)); gap: 10px; }
    .leader-gallery a { overflow: hidden; border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 9px; background: var(--surface-soft); text-decoration: none; }
    .leader-gallery img { display: block; width: 100%; height: 105px; object-fit: cover; }
    .leader-gallery span { display: block; padding: 7px; color: var(--muted); font-size: 9px; overflow-wrap: anywhere; }
    .leader-no-files { color: var(--muted); font-size: 10px; }
    @media (max-width: 760px) {
        .leader-detail-grid { grid-template-columns: 1fr; }
        .leader-detail-hero { flex-direction: column; }
    }
    @media (max-width: 450px) { .leader-info-grid { grid-template-columns: 1fr; } }
</style>

<div class="leader-detail">
    <a class="leader-detail-back" href="<?= site_url('pimpinan') ?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Dokumen Masuk</a>
    <header class="leader-detail-hero">
        <div>
            <small>Detail Dokumen · #<?= $id ?></small>
            <h1><?= esc($permohonan['keperluan'] ?? 'Permohonan') ?></h1>
        </div>
        <span class="leader-detail-status"><?= esc(ucfirst(strtolower((string) ($permohonan['nama_status'] ?? '-')))) ?></span>
    </header>

    <div class="leader-detail-grid">
        <div>
            <section class="leader-detail-card">
                <h2>Informasi Permohonan</h2>
                <div class="leader-info-grid">
                    <div class="leader-info"><span>Nama Mahasiswa</span><strong><?= esc($permohonan['nama_lengkap'] ?? '-') ?></strong></div>
                    <div class="leader-info"><span>NIM</span><strong><?= esc($permohonan['nim'] ?? '-') ?></strong></div>
                    <div class="leader-info"><span>Email</span><strong><?= esc($permohonan['email'] ?? '-') ?></strong></div>
                    <div class="leader-info"><span>No. HP</span><strong><?= esc($permohonan['no_hp'] ?? '-') ?></strong></div>
                    <div class="leader-info"><span>Klasifikasi</span><strong><?= esc($permohonan['nama_klasifikasi'] ?? '-') ?></strong></div>
                    <div class="leader-info"><span>Tujuan Tanda Tangan</span><strong><?= esc($permohonan['nama_tujuan'] ?? '-') ?></strong></div>
                    <div class="leader-info"><span>Tanggal Pengajuan</span><strong><?= esc($formatDate($permohonan['tanggal_pengajuan'] ?? null)) ?></strong></div>
                    <div class="leader-info"><span>Tanggal Selesai</span><strong><?= esc($formatDate($permohonan['tanggal_selesai'] ?? null)) ?></strong></div>
                </div>
                <?php if (! empty($permohonan['deskripsi'])): ?>
                    <div style="margin-top:16px">
                        <div class="leader-info"><span>Deskripsi / Catatan</span></div>
                        <p class="leader-description"><?= esc($permohonan['deskripsi']) ?></p>
                    </div>
                <?php endif; ?>
                <?php if (! empty($permohonan['keterangan_penolakan'])): ?>
                    <div style="margin-top:16px">
                        <div class="leader-info" style="margin-bottom:6px"><span>Riwayat Penolakan</span></div>
                        <div class="leader-rejection"><?= nl2br(esc($permohonan['keterangan_penolakan'])) ?></div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="leader-detail-card">
                <h2>Bukti Fisik</h2>
                <?php if (empty($buktiFisik)): ?>
                    <span class="leader-no-files">Tidak ada bukti fisik.</span>
                <?php else: ?>
                    <div class="leader-gallery">
                        <?php foreach ($buktiFisik as $file): ?>
                            <?php $filename = (string) ($file['nama_file'] ?? ''); ?>
                            <?php if ($filename !== ''): ?>
                                <a href="<?= esc($evidenceUrl('bukti-fisik', $filename)) ?>" target="_blank" rel="noopener">
                                    <img src="<?= esc($evidenceUrl('bukti-fisik', $filename)) ?>" alt="Bukti fisik">
                                    <span><?= esc($filename) ?></span>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="leader-detail-card">
                <h2>Bukti Pengambilan</h2>
                <?php if (empty($buktiPengambilan)): ?>
                    <span class="leader-no-files">Belum ada bukti pengambilan.</span>
                <?php else: ?>
                    <div class="leader-gallery">
                        <?php foreach ($buktiPengambilan as $file): ?>
                            <?php $filename = (string) ($file['nama_file'] ?? ''); ?>
                            <?php if ($filename !== ''): ?>
                                <a href="<?= esc($evidenceUrl('bukti-pengambilan', $filename)) ?>" target="_blank" rel="noopener">
                                    <img src="<?= esc($evidenceUrl('bukti-pengambilan', $filename)) ?>" alt="Bukti pengambilan">
                                    <span><?= esc($filename) ?></span>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside>
            <section class="leader-detail-card">
                <h2>Dokumen Pendukung</h2>
                <?php if (empty($berkas)): ?>
                    <span class="leader-no-files">Tidak ada dokumen pendukung.</span>
                <?php else: ?>
                    <div style="display:grid;gap:9px">
                        <?php foreach ($berkas as $file): ?>
                            <div class="leader-info">
                                <span><?= esc($file['nama_berkas'] ?? 'Berkas') ?></span>
                                <strong><?= esc($file['bukti_foto'] ?? '-') ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </aside>
    </div>

    <?= $this->include('partials/permohonan_history_comments', [
        'viewContext' => 'pimpinan',
        'canComment' => true,
        'komentarActionUrl' => $komentarActionUrl,
    ]) ?>
</div>
<?= $this->endSection() ?>
