<?php
$transaksiLoops = is_array($transaksiLoops ?? null) ? $transaksiLoops : [];
$transaksiHistory = is_array($transaksiHistory ?? null) ? $transaksiHistory : [];
$komentarList = is_array($komentarList ?? null) ? $komentarList : [];
$komentarActionUrl = (string) ($komentarActionUrl ?? '');
$canComment = (bool) ($canComment ?? true);
$viewContext = (string) ($viewContext ?? 'admin');
$currentRole = (string) (session('role') ?? '');
$isLeadershipUser = in_array($currentRole, ['kajur', 'sekjur', 'kps_sib', 'kps_ti'], true);

$komentarPimpinan = array_values(array_filter($komentarList, static function (array $item): bool {
    $role = (string) ($item['peran_pengirim'] ?? $item['role'] ?? '');
    return in_array($role, ['kajur', 'sekjur', 'kps_sib', 'kps_ti'], true);
}));

$komunikasiList = array_values(array_filter($komentarList, static function (array $item): bool {
    $role = (string) ($item['peran_pengirim'] ?? $item['role'] ?? '');
    return in_array($role, ['mahasiswa', 'admin', 'super_admin'], true);
}));

$statusIconMeta = static function (?string $statusName): array {
    $st = strtoupper(trim((string) $statusName));
    return match ($st) {
        'DIAJUKAN' => ['icon' => 'fa-regular fa-paper-plane', 'color' => '#60a5fa', 'bg' => 'rgba(59, 130, 246, 0.16)', 'label' => 'Diajukan'],
        'DIPROSES' => ['icon' => 'fa-solid fa-spinner', 'color' => '#fbbf24', 'bg' => 'rgba(245, 158, 11, 0.16)', 'label' => 'Diproses'],
        'DITOLAK' => ['icon' => 'fa-solid fa-circle-xmark', 'color' => '#f87171', 'bg' => 'rgba(239, 68, 68, 0.16)', 'label' => 'Ditolak'],
        'SELESAI' => ['icon' => 'fa-regular fa-circle-check', 'color' => '#34d399', 'bg' => 'rgba(16, 185, 129, 0.16)', 'label' => 'Selesai'],
        'DIAMBIL' => ['icon' => 'fa-solid fa-box-open', 'color' => '#818cf8', 'bg' => 'rgba(99, 102, 241, 0.16)', 'label' => 'Diambil'],
        'MENUNGGU VERIFIKASI PENGAMBILAN' => ['icon' => 'fa-solid fa-clock', 'color' => '#cbd5e1', 'bg' => 'rgba(148, 163, 184, 0.16)', 'label' => 'Menunggu Verifikasi'],
        default => ['icon' => 'fa-solid fa-circle-dot', 'color' => '#cbd5e1', 'bg' => 'rgba(148, 163, 184, 0.16)', 'label' => $st !== '' ? $st : '-'],
    };
};

$roleBadgeLabel = static function (string $role): string {
    return match ($role) {
        'super_admin' => 'Super Admin',
        'admin' => 'Admin (Mbak Yuyun)',
        'kajur' => 'Kajur',
        'sekjur' => 'Sekjur',
        'kps_sib' => 'KPS SIB',
        'kps_ti' => 'KPS TI',
        'mahasiswa' => 'Mahasiswa',
        default => strtoupper($role),
    };
};
?>

<style>
    .jti-extra-stack {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 18px;
        margin-top: 18px;
        min-width: 0;
    }

    .jti-extra-card {
        min-width: 0;
        overflow: hidden;
        background: #0f172a;
        border: 1px solid rgba(148, 163, 184, 0.14);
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
        color: #f1f5f9;
    }

    .jti-extra-head p {
        margin: 3px 0 0;
        font-size: 11.5px;
        color: #94a3b8;
    }

    .jti-pill-count {
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(59, 130, 246, 0.16);
        color: #60a5fa;
        font-size: 11px;
        font-weight: 800;
    }

    .jti-table-scroll {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }

    .jti-hist-table {
        width: 100%;
        border-collapse: collapse;
    }

    .jti-hist-table th {
        padding: 10px 12px;
        background: #16223b;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        color: #94a3b8;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .06em;
        text-align: left;
    }

    .jti-hist-table td {
        padding: 11px 12px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        font-size: 12px;
        color: #cbd5e1;
        vertical-align: top;
        overflow-wrap: anywhere;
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
        background: rgba(99, 102, 241, 0.16);
        color: #818cf8;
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
        background: #16223b;
        border: 1px solid rgba(148, 163, 184, 0.14);
        font-size: 10px;
        color: #cbd5e1;
    }

    .jti-comments-list {
        display: grid;
        gap: 11px;
        margin-bottom: 16px;
    }

    .jti-comment-item {
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.14);
        background: #16223b;
    }

    .jti-comment-item.from-admin {
        background: #16223b;
        border-color: rgba(148, 163, 184, 0.14);
    }

    .jti-comment-item.from-student {
        background: #16223b;
        border-color: rgba(148, 163, 184, 0.14);
    }

    .jti-comment-item.from-leader {
        background: rgba(245, 158, 11, 0.16);
        border-color: rgba(148, 163, 184, 0.14);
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
        color: #f1f5f9;
    }

    .jti-comment-role {
        padding: 2px 8px;
        border-radius: 999px;
        background: rgba(59, 130, 246, 0.16);
        color: #60a5fa;
        font-size: 10px;
        font-weight: 800;
    }

    .jti-comment-time {
        font-size: 10.5px;
        color: #94a3b8;
    }

    .jti-comment-body {
        font-size: 12.5px;
        color: #cbd5e1;
        line-height: 1.55;
    }

    .jti-comment-form {
        display: grid;
        gap: 10px;
    }

    .jti-comment-form textarea {
        width: 100%;
        min-height: 82px;
        border: 1px solid rgba(148, 163, 184, 0.14);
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
                                        <div style="margin-top:4px;font-size:10.5px;font-weight:700;color:#cbd5e1;">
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
                                        <div style="font-weight:700;color:#f1f5f9;"><?= esc($loop['tahap_terakhir'] ?? '-') ?></div>
                                        <?php if (!empty($loop['catatan_terakhir'])): ?>
                                            <div style="margin-top:3px;font-size:11px;color:#94a3b8;">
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
                                        <div style="font-weight:700;color:#f1f5f9;"><?= esc($trx['tahap'] ?? '-') ?></div>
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
                                        <div style="font-size:10px;color:#94a3b8;">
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

        <!-- 3A. CATATAN INTERNAL PIMPINAN (KAJUR, SEKJUR, KPS SIB, KPS TI -> ADMIN) -->
        <section class="jti-extra-card" id="komentarPimpinanSection">
            <div class="jti-extra-head">
                <div>
                    <h2>Catatan Internal Pimpinan (Kajur, Sekjur, KPS SIB, KPS TI)</h2>
                    <p>Hanya pimpinan dan admin yang dapat melihat.</p>
                </div>
                <span class="jti-pill-count"><?= count($komentarPimpinan) ?> catatan</span>
            </div>

            <div class="jti-comments-list">
                <?php if (empty($komentarPimpinan)): ?>
                    <div
                        style="padding:16px;border-radius:10px;background:rgba(245, 158, 11, 0.16);border:1px dashed rgba(148, 163, 184, 0.14);text-align:center;color:#fbbf24;font-size:12px;">
                        Belum ada catatan internal dari Kajur, Sekjur, KPS SIB, atau KPS TI.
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

    <?php if (in_array($viewContext, ['mahasiswa', 'admin'], true)): ?>
        <section class="jti-extra-card" id="komunikasiPermohonan">
            <div class="jti-extra-head">
                <div>
                    <h2>Komunikasi Admin &amp; Mahasiswa</h2>
                    <p>Hanya mahasiswa pemohon dan admin yang dapat melihat.</p>
                </div>
                <span class="jti-pill-count"><?= count($komunikasiList) ?> pesan</span>
            </div>

            <div class="jti-comments-list">
                <?php if (empty($komunikasiList)): ?>
                    <div style="padding:16px;border-radius:10px;background:#16223b;border:1px dashed rgba(148, 163, 184, 0.14);text-align:center;color:#94a3b8;font-size:12px;">
                        Belum ada pesan pada permohonan ini.
                    </div>
                <?php else: ?>
                    <?php foreach ($komunikasiList as $kom): ?>
                        <?php
                            $senderRole = (string) ($kom['peran_pengirim'] ?? $kom['role'] ?? 'mahasiswa');
                            $isAdminSender = in_array($senderRole, ['admin', 'super_admin'], true);
                        ?>
                        <div class="jti-comment-item <?= $isAdminSender ? 'from-admin' : 'from-student' ?>">
                            <div class="jti-comment-meta">
                                <div class="jti-comment-author">
                                    <span><?= esc($kom['nama_lengkap'] ?? ($isAdminSender ? 'Admin' : 'Mahasiswa')) ?></span>
                                    <span class="jti-comment-role"><?= esc($roleBadgeLabel($senderRole)) ?></span>
                                </div>
                                <span class="jti-comment-time">
                                    <?= esc(! empty($kom['created_at']) ? date('d M Y, H:i', strtotime($kom['created_at'])) . ' WIB' : '-') ?>
                                </span>
                            </div>
                            <div class="jti-comment-body"><?= nl2br(esc($kom['komentar'] ?? '')) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($canComment && $komentarActionUrl !== ''): ?>
                <form method="post" action="<?= esc($komentarActionUrl) ?>" class="jti-comment-form">
                    <?= csrf_field() ?>
                    <textarea name="komentar"
                        placeholder="<?= $viewContext === 'mahasiswa' ? 'Tulis pesan kepada Admin...' : 'Tulis balasan kepada mahasiswa...' ?>"
                        required></textarea>
                    <button type="submit" class="jti-comment-submit">
                        <i class="fa-regular fa-paper-plane"></i>
                        <?= $viewContext === 'mahasiswa' ? 'Kirim Pesan ke Admin' : 'Kirim Balasan ke Mahasiswa' ?>
                    </button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>


</div>