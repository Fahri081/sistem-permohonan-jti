<?php
$transaksiLoops = is_array($transaksiLoops ?? null) ? $transaksiLoops : [];
$transaksiHistory = is_array($transaksiHistory ?? null) ? $transaksiHistory : [];
$komentarList = is_array($komentarList ?? null) ? $komentarList : [];
$komentarActionUrl = (string) ($komentarActionUrl ?? '');
$canComment = (bool) ($canComment ?? true);
$viewContext = (string) ($viewContext ?? 'admin');
$currentRole = (string) (session('role') ?? '');
$isLeadershipUser = in_array($currentRole, ['sekjur', 'kajur', 'kps'], true);

$komentarPimpinan = array_values(array_filter($komentarList, static function (array $item): bool {
    $role = (string) ($item['peran_pengirim'] ?? $item['role'] ?? '');
    return in_array($role, ['sekjur', 'kajur', 'kps'], true);
}));

$komentarMahasiswaAdmin = array_values(array_filter($komentarList, static function (array $item): bool {
    $role = (string) ($item['peran_pengirim'] ?? $item['role'] ?? '');
    return in_array($role, ['mahasiswa', 'admin', 'super_admin'], true);
}));

$statusIconMeta = static function (?string $statusName): array {
    $st = strtoupper(trim((string) $statusName));
    return match ($st) {
        'DIAJUKAN' => ['icon' => 'fa-regular fa-paper-plane', 'color' => '#1D4ED8', 'bg' => '#EEF4FF', 'label' => 'Diajukan'],
        'DIPROSES' => ['icon' => 'fa-solid fa-spinner', 'color' => '#B45309', 'bg' => '#FFF7E8', 'label' => 'Diproses'],
        'DITOLAK' => ['icon' => 'fa-solid fa-circle-xmark', 'color' => '#B91C1C', 'bg' => '#FEF2F2', 'label' => 'Ditolak'],
        'SELESAI' => ['icon' => 'fa-regular fa-circle-check', 'color' => '#047857', 'bg' => '#ECFDF5', 'label' => 'Selesai'],
        'DIAMBIL' => ['icon' => 'fa-solid fa-box-open', 'color' => '#4338CA', 'bg' => '#EEF2FF', 'label' => 'Diambil'],
        'MENUNGGU VERIFIKASI PENGAMBILAN' => ['icon' => 'fa-solid fa-clock', 'color' => '#475569', 'bg' => '#F1F5F9', 'label' => 'Menunggu Verifikasi'],
        default => ['icon' => 'fa-solid fa-circle-dot', 'color' => '#475569', 'bg' => '#F8FAFC', 'label' => $st !== '' ? $st : '-'],
    };
};

$roleBadgeLabel = static function (string $role): string {
    return match ($role) {
        'super_admin' => 'Super Admin',
        'admin' => 'Admin (Mbak Yuyun)',
        'sekjur' => 'Sekjur',
        'kajur' => 'Kajur',
        'kps' => 'KPS',
        'mahasiswa' => 'Mahasiswa',
        default => strtoupper($role),
    };
};
?>

<style>
    .jti-extra-stack {
        display: grid;
        gap: 18px;
        margin-top: 18px;
    }

    .jti-extra-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .03);
    }

    .jti-extra-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }

    .jti-extra-head h2 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 800;
        color: #0f172a;
    }

    .jti-extra-head p {
        margin: 3px 0 0;
        font-size: 11.5px;
        color: #64748b;
    }

    .jti-pill-count {
        padding: 4px 10px;
        border-radius: 999px;
        background: #eaf1ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 800;
    }

    .jti-table-scroll {
        width: 100%;
        overflow-x: auto;
    }

    .jti-hist-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 640px;
    }

    .jti-hist-table th {
        padding: 10px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .06em;
        text-align: left;
    }

    .jti-hist-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #eef2f7;
        font-size: 12px;
        color: #334155;
        vertical-align: top;
    }

    .jti-hist-table tr:last-child td {
        border-bottom: 0;
    }

    .jti-loop-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border-radius: 999px;
        background: #eef2ff;
        color: #4338ca;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
    }

    .jti-st-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        font-size: 13px;
    }

    .jti-loop-steps {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 6px;
    }

    .jti-loop-step-pill {
        padding: 3px 7px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 10px;
        color: #475569;
    }

    .jti-comments-list {
        display: grid;
        gap: 11px;
        margin-bottom: 16px;
    }

    .jti-comment-item {
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }

    .jti-comment-item.from-admin {
        background: #f6f9ff;
        border-color: #dbe7ff;
    }

    .jti-comment-item.from-leader {
        background: #fefce8;
        border-color: #fde68a;
    }

    .jti-comment-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 6px;
        flex-wrap: wrap;
    }

    .jti-comment-author {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        font-weight: 800;
        color: #142e52;
    }

    .jti-comment-role {
        padding: 2px 8px;
        border-radius: 999px;
        background: #eaf1ff;
        color: #1d4ed8;
        font-size: 10px;
        font-weight: 800;
    }

    .jti-comment-time {
        font-size: 10.5px;
        color: #94a3b8;
    }

    .jti-comment-body {
        font-size: 12.5px;
        color: #334155;
        line-height: 1.55;
    }

    .jti-comment-form {
        display: grid;
        gap: 10px;
    }

    .jti-comment-form textarea {
        width: 100%;
        min-height: 82px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 12.5px;
        resize: vertical;
        box-sizing: border-box;
    }

    .jti-comment-submit {
        justify-self: end;
        border: 0;
        border-radius: 9px;
        padding: 9px 16px;
        background: #2563eb;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .jti-comment-submit:hover {
        background: #1d4ed8;
    }
</style>

<div class="jti-extra-stack">

    <?php if ($viewContext !== 'mahasiswa'): ?>
        <!-- 1. TABEL LOOP SETIAP TRANSAKSI -->
        <section class="jti-extra-card">
            <div class="jti-extra-head">
                <div>
                    <h2>Tabel Loop Setiap Transaksi</h2>
                    <p>Rekap setiap putaran (loop) transaksi permohonan apabila terjadi penolakan atau pengembalian status.
                    </p>
                </div>
                <span class="jti-pill-count"><?= count($transaksiLoops) ?> putaran</span>
            </div>

            <?php if (empty($transaksiLoops)): ?>
                <div style="padding:18px;text-align:center;color:#94a3b8;font-size:12px;">Belum ada data putaran transaksi.
                </div>
            <?php else: ?>
                <div class="jti-table-scroll">
                    <table class="jti-hist-table">
                        <thead>
                            <tr>
                                <th>Status Akhir</th>
                                <th>Putaran</th>
                                <th>Mulai</th>
                                <th>Update Terakhir</th>
                                <th>Jumlah Transaksi</th>
                                <th>Rangkaian Proses</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksiLoops as $loop): ?>
                                <?php $meta = $statusIconMeta($loop['status_akhir'] ?? ''); ?>
                                <tr>
                                    <td>
                                        <span class="jti-st-icon" title="<?= esc($meta['label']) ?>"
                                            style="background:<?= esc($meta['bg']) ?>;color:<?= esc($meta['color']) ?>;">
                                            <i class="<?= esc($meta['icon']) ?>"></i>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="jti-loop-chip">Loop #<?= (int) ($loop['loop_ke'] ?? 1) ?></span>
                                        <div style="margin-top:4px;font-size:10.5px;font-weight:700;color:#475569;">
                                            <?= esc($meta['label']) ?>
                                        </div>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <?= esc(!empty($loop['mulai']) ? date('d M Y, H:i', strtotime($loop['mulai'])) : '-') ?>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <?= esc(!empty($loop['selesai']) ? date('d M Y, H:i', strtotime($loop['selesai'])) : '-') ?>
                                    </td>
                                    <td>
                                        <strong><?= (int) ($loop['jumlah_transaksi'] ?? 0) ?></strong> transaksi
                                    </td>
                                    <td>
                                        <div style="font-weight:700;color:#142e52;"><?= esc($loop['tahap_terakhir'] ?? '-') ?></div>
                                        <?php if (!empty($loop['catatan_terakhir'])): ?>
                                            <div style="margin-top:3px;font-size:11px;color:#64748b;">
                                                <?= esc($loop['catatan_terakhir']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($loop['items'])): ?>
                                            <div class="jti-loop-steps">
                                                <?php foreach ($loop['items'] as $stepItem): ?>
                                                    <span class="jti-loop-step-pill">
                                                        <?= esc($stepItem['tahap'] ?? $stepItem['aksi'] ?? '-') ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- 2. TABEL TRANSAKSI / HISTORY -->
        <section class="jti-extra-card">
            <div class="jti-extra-head">
                <div>
                    <h2>Riwayat Transaksi (History)</h2>
                    <p>Log kronologis seluruh perubahan status, verifikasi, dan aktivitas pada permohonan ini.</p>
                </div>
                <span class="jti-pill-count"><?= count($transaksiHistory) ?> transaksi</span>
            </div>

            <?php if (empty($transaksiHistory)): ?>
                <div style="padding:18px;text-align:center;color:#94a3b8;font-size:12px;">Belum ada riwayat transaksi.</div>
            <?php else: ?>
                <div class="jti-table-scroll">
                    <table class="jti-hist-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Loop</th>
                                <th>Tahap &amp; Aksi</th>
                                <th>Perubahan</th>
                                <th>Aktor</th>
                                <th>Waktu</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksiHistory as $trx): ?>
                                <?php $meta = $statusIconMeta($trx['nama_status_sesudahnya'] ?? ''); ?>
                                <tr>
                                    <td>
                                        <span class="jti-st-icon" title="<?= esc($meta['label']) ?>"
                                            style="background:<?= esc($meta['bg']) ?>;color:<?= esc($meta['color']) ?>;">
                                            <i class="<?= esc($meta['icon']) ?>"></i>
                                        </span>
                                    </td>
                                    <td><span class="jti-loop-chip">Loop #<?= (int) ($trx['loop_ke'] ?? 1) ?></span></td>
                                    <td>
                                        <div style="font-weight:700;color:#172033;"><?= esc($trx['tahap'] ?? '-') ?></div>
                                        <div style="font-size:10px;color:#94a3b8;margin-top:2px;"><?= esc($trx['aksi'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td style="font-size:11px;">
                                        <?= esc($trx['nama_status_sebelumnya'] ?: 'Awal') ?>
                                        &rarr;
                                        <strong><?= esc($trx['nama_status_sesudahnya'] ?: '-') ?></strong>
                                    </td>
                                    <td>
                                        <div style="font-weight:700;"><?= esc($trx['nama_aktor'] ?: 'Sistem') ?></div>
                                        <div style="font-size:10px;color:#64748b;">
                                            <?= esc($roleBadgeLabel((string) ($trx['peran_aktor'] ?? 'sistem'))) ?></div>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <?= esc(!empty($trx['created_at']) ? date('d M Y, H:i', strtotime($trx['created_at'])) : '-') ?>
                                    </td>
                                    <td style="max-width:240px;white-space:normal;">
                                        <?= !empty($trx['catatan']) ? nl2br(esc($trx['catatan'])) : '<span style="color:#94a3b8;">-</span>' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- 3A. CATATAN INTERNAL PIMPINAN (SEKJUR, KAJUR, KPS -> ADMIN) -->
        <section class="jti-extra-card" id="komentarPimpinanSection">
            <div class="jti-extra-head">
                <div>
                    <h2>Catatan Internal Pimpinan (Sekjur, Kajur, KPS)</h2>
                    <p>Area komentar internal pimpinan untuk Admin (Mbak Yuyun). Bagian ini tidak ditampilkan ke Mahasiswa.
                    </p>
                </div>
                <span class="jti-pill-count"><?= count($komentarPimpinan) ?> catatan</span>
            </div>

            <div class="jti-comments-list">
                <?php if (empty($komentarPimpinan)): ?>
                    <div
                        style="padding:16px;border-radius:10px;background:#fefce8;border:1px dashed #fde68a;text-align:center;color:#92400e;font-size:12px;">
                        Belum ada catatan internal dari Sekjur, Kajur, atau KPS.
                    </div>
                <?php else: ?>
                    <?php foreach ($komentarPimpinan as $kom): ?>
                        <?php $senderRole = (string) ($kom['peran_pengirim'] ?? $kom['role'] ?? 'sekjur'); ?>
                        <div class="jti-comment-item from-leader">
                            <div class="jti-comment-meta">
                                <div class="jti-comment-author">
                                    <span><?= esc($kom['nama_lengkap'] ?? 'Pimpinan') ?></span>
                                    <span class="jti-comment-role"><?= esc($roleBadgeLabel($senderRole)) ?></span>
                                </div>
                                <span class="jti-comment-time">
                                    <?= esc(!empty($kom['created_at']) ? date('d M Y, H:i', strtotime($kom['created_at'])) . ' WIB' : '-') ?>
                                </span>
                            </div>
                            <div class="jti-comment-body">
                                <?= nl2br(esc($kom['komentar'] ?? '')) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($canComment && $komentarActionUrl !== '' && $isLeadershipUser): ?>
                <form method="post" action="<?= esc($komentarActionUrl) ?>" class="jti-comment-form">
                    <?= csrf_field() ?>
                    <textarea name="komentar"
                        placeholder="Tulis catatan atau arahan internal untuk Admin (tidak terlihat oleh mahasiswa)..."
                        required></textarea>
                    <button type="submit" class="jti-comment-submit">
                        <i class="fa-regular fa-paper-plane"></i>
                        Kirim Catatan Pimpinan
                    </button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- 3B. KOMUNIKASI MAHASISWA <-> ADMIN (MBAK YUYUN) -->
    <section class="jti-extra-card" id="komentarSection">
        <div class="jti-extra-head">
            <div>
                <h2>Komunikasi Mahasiswa &amp; Admin (Mbak Yuyun)</h2>
                <p>Pesan langsung antara Mahasiswa dan Admin. Setiap pesan memicu push notifikasi dan email.</p>
            </div>
            <span class="jti-pill-count"><?= count($komentarMahasiswaAdmin) ?> pesan</span>
        </div>

        <div class="jti-comments-list">
            <?php if (empty($komentarMahasiswaAdmin)): ?>
                <div
                    style="padding:16px;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;text-align:center;color:#64748b;font-size:12px;">
                    Belum ada komunikasi antara Mahasiswa dan Admin pada permohonan ini.
                </div>
            <?php else: ?>
                <?php foreach ($komentarMahasiswaAdmin as $kom): ?>
                    <?php
                    $senderRole = (string) ($kom['peran_pengirim'] ?? $kom['role'] ?? 'mahasiswa');
                    $itemClass = in_array($senderRole, ['admin', 'super_admin'], true) ? 'from-admin' : '';
                    ?>
                    <div class="jti-comment-item <?= esc($itemClass) ?>">
                        <div class="jti-comment-meta">
                            <div class="jti-comment-author">
                                <span><?= esc($kom['nama_lengkap'] ?? 'Pengguna') ?></span>
                                <span class="jti-comment-role"><?= esc($roleBadgeLabel($senderRole)) ?></span>
                            </div>
                            <span class="jti-comment-time">
                                <?= esc(!empty($kom['created_at']) ? date('d M Y, H:i', strtotime($kom['created_at'])) . ' WIB' : '-') ?>
                            </span>
                        </div>
                        <div class="jti-comment-body">
                            <?= nl2br(esc($kom['komentar'] ?? '')) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($canComment && $komentarActionUrl !== '' && ($viewContext === 'mahasiswa' || !$isLeadershipUser)): ?>
            <form method="post" action="<?= esc($komentarActionUrl) ?>" class="jti-comment-form">
                <?= csrf_field() ?>
                <textarea name="komentar"
                    placeholder="<?= $viewContext === 'mahasiswa' ? 'Tulis pesan untuk Admin (Mbak Yuyun)...' : 'Tulis pesan tindak lanjut untuk Mahasiswa...' ?>"
                    required></textarea>
                <button type="submit" class="jti-comment-submit">
                    <i class="fa-regular fa-paper-plane"></i>
                    Kirim Pesan
                </button>
            </form>
        <?php endif; ?>
    </section>

</div>