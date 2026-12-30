<?= $this->extend('mahasiswa/layout') ?>

<?= $this->section('content') ?>

<?php
    $fullName = trim(
        (string) (session('nama_lengkap') ?? 'Mahasiswa')
    );

    $fullName = $fullName !== ''
        ? $fullName
        : 'Mahasiswa';

    $rows = is_array($permohonan ?? null)
        ? $permohonan
        : [];

    $total = count($rows);

    $countDiajukan = 0;
    $countDiproses = 0;
    $countDitolak = 0;
    $countSelesai = 0;
    $countDiambil = 0;

    foreach ($rows as $row) {
        $status = strtoupper(
            trim((string) ($row['nama_status'] ?? ''))
        );

        switch ($status) {
            case 'DIAJUKAN':
                $countDiajukan++;
                break;

            case 'DIPROSES':
                $countDiproses++;
                break;

            case 'DITOLAK':
                $countDitolak++;
                break;

            case 'SELESAI':
                $countSelesai++;
                break;

            case 'DIAMBIL':
                $countDiambil++;
                break;
        }
    }
?>

<style>
    /* =========================================================
       PAGE — PERMOHONAN SAYA
    ========================================================== */

    .requests-page {
        width: 100%;
    }

    /* =========================================================
       HERO
    ========================================================== */

    .requests-hero {
        position: relative;
        overflow: hidden;

        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 24px;

        margin-bottom: 18px;
        padding: 24px 26px;

        border: 1px solid #dce7f7;
        border-radius: 18px;

        background:
            radial-gradient(
                circle at 92% 20%,
                rgba(255,255,255,.18),
                transparent 25%
            ),
            linear-gradient(
                135deg,
                #142E52 0%,
                #2563EB 56%,
                #4f46e5 100%
            );

        color: #fff;

        box-shadow:
            0 14px 32px rgba(23,63,112,.15);
    }

    .requests-hero::after {
        content: "";

        position: absolute;
        width: 210px;
        height: 210px;

        right: -75px;
        bottom: -120px;

        border: 1px solid rgba(255,255,255,.12);
        border-radius: 50%;

        box-shadow:
            0 0 0 28px rgba(255,255,255,.035),
            0 0 0 56px rgba(255,255,255,.02);
    }

    .requests-hero-copy {
        position: relative;
        z-index: 2;

        max-width: 730px;
    }

    .requests-kicker {
        display: inline-flex;
        align-items: center;
        gap: 7px;

        margin-bottom: 8px;
        padding: 5px 9px;

        border: 1px solid rgba(255,255,255,.15);
        border-radius: 999px;

        background: rgba(255,255,255,.08);

        color: #dbe9fb;

        font-size: 9px;
        font-weight: 800;
        letter-spacing: .1em;
        text-transform: uppercase;
    }

    .requests-kicker-dot {
        width: 6px;
        height: 6px;

        border-radius: 50%;
        background: #93C5FD;
        box-shadow: 0 0 0 4px rgba(139,186,255,.11);
    }

    .requests-hero h1 {
        color: #ffffff;

        font-size: clamp(24px, 3.2vw, 31px);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -.7px;
    }

    .requests-hero p {
        margin-top: 8px;

        color: #d8e5f5;

        font-size: 11.5px;
        line-height: 1.65;
    }

    .requests-hero-action {
        position: relative;
        z-index: 2;
        flex: 0 0 auto;

        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;

        min-height: 40px;
        padding: 0 14px;

        border-radius: 10px;

        background: #ffffff;
        color: #1d4ed8;
        opacity: 1;
        border: 0;

        font-size: 10.5px;
        font-weight: 800;

        text-decoration: none;

        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.16);

        transition:
            transform .18s ease,
            box-shadow .18s ease,
            background .18s ease;
    }

    .requests-hero-action:hover {
        background: #eff6ff;
        color: #142e52;
        transform: translateY(-1px);
    }

    /* =========================================================
       MINI STATS
    ========================================================== */

    .request-summary {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 11px;

        margin-bottom: 18px;
    }

    .summary-card {
        position: relative;
        overflow: hidden;
        min-height: auto;
        padding: 16px 18px;
        border-radius: 14px;
        backdrop-filter: none;
    }

    .summary-card-label {
        margin-bottom: 6px;
        padding: 0;
        border: 0;
        background: transparent;
        box-shadow: none;
        backdrop-filter: none;
        color: var(--muted);
        font-size: 11px;
        font-weight: 600;
        line-height: 1.4;
    }

    .summary-card-value {
        margin: 0;
        padding: 0;
        border: 0;
        background: transparent;
        box-shadow: none;
        backdrop-filter: none;
        color: var(--text);
        font-size: 26px;
        font-weight: 800;
        line-height: 1.1;
        text-align: left;
    }

    .summary-card-bar {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 3px;
        border: 0;
        border-radius: 0;
        background: #3b82f6;
        box-shadow: none;
        backdrop-filter: none;
    }

    .summary-card.diproses .summary-card-bar {
        background: #d97706;
    }

    .summary-card.ditolak .summary-card-bar {
        background: #dc2626;
    }

    .summary-card.selesai .summary-card-bar {
        background: #059669;
    }

    .summary-card.diambil .summary-card-bar {
        background: #059669;
    }

    /* =========================================================
       TOOLBAR
    ========================================================== */

    .requests-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;

        margin-bottom: 12px;
    }

    .requests-heading h2 {
        color: var(--text, #f1f5f9);
        font-size: 15px;
        font-weight: 800;
    }

    .requests-heading p {
        margin-top: 3px;
        color: #94a3b8;
        font-size: 9.5px;
        line-height: 1.5;
    }

    .requests-count {
        display: inline-flex;
        align-items: center;
        gap: 6px;

        padding: 6px 9px;

        border: 1px solid #dce5f2;
        border-radius: 999px;

        background: rgba(59, 130, 246, 0.16);

        color: #93c5fd;

        font-size: 9.5px;
        font-weight: 700;
    }

    .requests-count strong {
        color: #2563eb;
        font-weight: 800;
    }

    /* =========================================================
       TABLE CARD
    ========================================================== */

    .requests-card {
        overflow: hidden;

        border:
            1px solid rgba(148, 163, 184, 0.14);

        border-radius: 16px;

        background: #0f172a;

        box-shadow:
            0 4px 15px rgba(20,46,82,.045);
    }

    .requests-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .requests-table {
        width: 100%;
        min-width: 860px;

        border-collapse: collapse;
        border-spacing: 0;
    }

    .requests-table th {
        padding: 11px 17px;

        background:
            linear-gradient(
                180deg,
                #f8faff 0%,
                #f6f8fc 100%
            );

        border-bottom: 1px solid #e6ebf2;

        color: #94a3b8;

        font-size: 9px;
        font-weight: 800;
        letter-spacing: .05em;

        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .requests-table td {
        padding: 14px 17px;

        border-bottom: 1px solid rgba(148, 163, 184, 0.14);

        color: #cbd5e1;

        font-size: 10.5px;
        vertical-align: middle;
    }

    .requests-table tbody tr {
        transition: background .15s ease;
    }

    .requests-table tbody tr:hover {
        background: #16223b;
    }

    .requests-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* =========================================================
       DATA CELLS
    ========================================================== */

    .request-code {
        color: var(--text, #f1f5f9);
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
    }

    .request-date-cell {
        color: #94a3b8;
        white-space: nowrap;
    }

    .request-destination {
        max-width: 190px;

        color: var(--text, #f1f5f9);
        font-weight: 700;
        line-height: 1.45;
    }

    .request-purpose {
        max-width: 300px;

        color: #94a3b8;
        line-height: 1.5;
    }

    /* =========================================================
       STATUS
    ========================================================== */

    .status-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;

        padding: 6px 9px;

        border-radius: 999px;

        font-size: 9px;
        font-weight: 800;

        white-space: nowrap;
    }

    .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-diajukan {
        color: #2563eb;
        background: rgba(59, 130, 246, 0.16);
    }

    .status-diproses {
        color: #818cf8;
        background: rgba(99, 102, 241, 0.16);
    }

    .status-ditolak {
        color: #f87171;
        background: rgba(239, 68, 68, 0.16);
    }

    .status-selesai {
        color: #34d399;
        background: rgba(16, 185, 129, 0.16);
    }

    .status-diambil {
        color: #6d28d9;
        background: rgba(99, 102, 241, 0.16);
    }

    /* =========================================================
       ACTION
    ========================================================== */

    .detail-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;

        min-height: 30px;
        padding: 0 9px;

        border: 1px solid #dce5f2;
        border-radius: 8px;

        background: #16223b;
        color: #60a5fa;

        font-size: 9.5px;
        font-weight: 800;

        text-decoration: none;

        transition:
            border-color .15s ease,
            color .15s ease,
            background .15s ease;
    }

    .detail-btn:hover {
        color: #60a5fa;
        border-color: rgba(148, 163, 184, 0.14);
        background: #16223b;
    }

    /* =========================================================
       EMPTY
    ========================================================== */

    .requests-empty {
        padding: 52px 20px;
        text-align: center;
    }

    .requests-empty-icon {
        width: 58px;
        height: 58px;

        display: flex;
        align-items: center;
        justify-content: center;

        margin: 0 auto 13px;

        border-radius: 16px;

        background:
            linear-gradient(
                135deg,
                #eef4ff,
                #f1efff
            );

        color: #94a3b8;
    }

    .requests-empty h3 {
        color: #cbd5e1;
        font-size: 13px;
        font-weight: 800;
    }

    .requests-empty p {
        max-width: 420px;

        margin: 6px auto 0;

        color: #94a3b8;

        font-size: 10px;
        line-height: 1.65;
    }

    .requests-empty-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;

        margin-top: 14px;
        min-height: 34px;
        padding: 0 12px;

        border-radius: 9px;

        color: #fff;

        background:
            linear-gradient(
                135deg,
                #2563eb,
                #4f46e5
            );

        font-size: 9.5px;
        font-weight: 800;

        text-decoration: none;

        box-shadow:
            0 7px 16px rgba(37,99,235,.14);
    }

    /* =========================================================
       RESPONSIVE
    ========================================================== */

    @media (max-width: 1100px) {
        .request-summary {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 760px) {
        .requests-hero {
            align-items: flex-start;
            flex-direction: column;
        }

        .requests-hero-action {
            width: 100%;
        }

        .request-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .requests-toolbar {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    html[data-theme="light"] .summary-card {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04) !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }

    html[data-theme="light"] .summary-card-label {
        color: #64748b;
    }

    html[data-theme="light"] .summary-card-value,
    html[data-theme="light"] .requests-heading h2,
    html[data-theme="light"] .request-code,
    html[data-theme="light"] .request-destination {
        color: #172033;
    }

    html[data-theme="light"] .requests-count {
        background: #eaf1ff;
        color: #1d4ed8;
        border: 1px solid #dbeafe;
    }

    html[data-theme="light"] .requests-count strong {
        color: #1d4ed8;
    }

    html[data-theme="light"] .requests-card,
    html[data-theme="light"] .requests-table-wrap {
        background: #ffffff;
        border-color: #e2e8f0;
    }

    html[data-theme="light"] .requests-table th {
        background: #f8fafc;
        color: #667085;
        border-color: #e2e8f0;
    }

    html[data-theme="light"] .requests-table td {
        color: #334155;
        border-color: #e2e8f0;
    }

    html[data-theme="light"] .requests-table tbody tr:hover {
        background: #f8fafc;
    }

    html[data-theme="light"] .detail-btn {
        background: #eaf1ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
    }

    html[data-theme="light"] .detail-btn:hover {
        background: #dbeafe;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    html[data-theme="dark"] .summary-card {
        background: #0f172a !important;
        border: 1px solid rgba(148, 163, 184, 0.14) !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.28) !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }

    html[data-theme="dark"] .summary-card-value,
    html[data-theme="dark"] .requests-heading h2,
    html[data-theme="dark"] .request-code,
    html[data-theme="dark"] .request-destination {
        color: #f1f5f9;
    }

    html[data-theme="dark"] .requests-count {
        background: rgba(59, 130, 246, 0.16);
        color: #93c5fd;
        border: 1px solid rgba(59, 130, 246, 0.20);
    }

    html[data-theme="dark"] .detail-btn {
        background: #16223b;
        color: #60a5fa;
        border: 1px solid rgba(148, 163, 184, 0.14);
    }

    @media (max-width: 480px) {
        .request-summary {
            grid-template-columns: 1fr 1fr;
            gap: 9px;
        }

        .summary-card {
            min-height: 82px;
            padding: 12px;
        }

        .summary-card-value {
            font-size: 20px;
        }

        .requests-hero {
            padding: 20px;
            border-radius: 16px;
        }

        .requests-hero h1 {
            font-size: 23px;
        }
    }
</style>

<div class="requests-page">

    <!-- =====================================================
         HERO
    ====================================================== -->
    <section class="requests-hero">

        <div class="requests-hero-copy">

            <h1>
                Permohonan Saya
            </h1>

            <p>
                Kelola dan pantau seluruh permohonan tanda tangan
                yang pernah kamu ajukan melalui JTI Signature.
            </p>

        </div>

        <a
            href="<?= site_url('mahasiswa/permohonan/create') ?>"
            class="requests-hero-action"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>

            Ajukan Baru
        </a>

    </section>

    <!-- =====================================================
         SUMMARY
    ====================================================== -->
    <section class="request-summary">

        <div class="summary-card">
            <div class="summary-card-label">Total</div>
            <div class="summary-card-value"><?= esc($total) ?></div>
            <div class="summary-card-bar"></div>
        </div>

        <div class="summary-card">
            <div class="summary-card-label">Diajukan</div>
            <div class="summary-card-value"><?= esc($countDiajukan) ?></div>
            <div class="summary-card-bar"></div>
        </div>

        <div class="summary-card diproses">
            <div class="summary-card-label">Diproses</div>
            <div class="summary-card-value"><?= esc($countDiproses) ?></div>
            <div class="summary-card-bar"></div>
        </div>

        <div class="summary-card ditolak">
            <div class="summary-card-label">Ditolak</div>
            <div class="summary-card-value"><?= esc($countDitolak) ?></div>
            <div class="summary-card-bar"></div>
        </div>

        <div class="summary-card selesai">
            <div class="summary-card-label">Selesai / Diambil</div>
            <div class="summary-card-value">
                <?= esc($countSelesai + $countDiambil) ?>
            </div>
            <div class="summary-card-bar"></div>
        </div>

    </section>

    <!-- =====================================================
         TOOLBAR
    ====================================================== -->
    <div class="requests-toolbar">

        <div class="requests-heading">

            <h2>
                Semua Pengajuan
            </h2>

            <p>
                Daftar permohonan kamu, dari yang terbaru hingga terlama.
            </p>

        </div>

        <div class="requests-count">
            Menampilkan
            <strong><?= esc($total) ?></strong>
            permohonan
        </div>

    </div>

    <!-- =====================================================
         TABLE
    ====================================================== -->
    <section class="requests-card">

        <?php if (empty($rows)): ?>

            <div class="requests-empty">

                <div class="requests-empty-icon">

                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="8" y1="13" x2="16" y2="13"></line>
                        <line x1="8" y1="17" x2="13" y2="17"></line>
                    </svg>

                </div>

                <h3>
                    Belum ada permohonan
                </h3>

                <p>
                    Saat ini kamu belum memiliki pengajuan.
                    Buat permohonan baru untuk memulai proses layanan akademik.
                </p>

                <a
                    href="<?= site_url('mahasiswa/permohonan/create') ?>"
                    class="requests-empty-btn"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>

                    Ajukan Permohonan
                </a>

            </div>

        <?php else: ?>

            <div class="requests-table-wrap">

                <table class="requests-table">

                    <thead>
                        <tr>
                            <th>Aksi</th>
                            <th>Status</th>
                            <th>ID Permohonan</th>
                            <th>Tanggal</th>
                            <th>Klasifikasi &amp; Tujuan</th>
                            <th>Keperluan</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($rows as $row): ?>

                        <?php
                            $idPermohonan = (int) (
                                $row['id_permohonan'] ?? 0
                            );

                            $statusRaw = strtoupper(
                                trim(
                                    (string) (
                                        $row['nama_status']
                                        ?? ''
                                    )
                                )
                            );

                            $statusClass = 'status-diajukan';
                            $statusLabel = 'Diajukan';
                            $statusIcon = 'fa-regular fa-paper-plane';

                            if ($statusRaw === 'DIPROSES') {
                                $statusClass = 'status-diproses';
                                $statusLabel = 'Diproses';
                                $statusIcon = 'fa-solid fa-spinner';
                            } elseif ($statusRaw === 'DITOLAK') {
                                $statusClass = 'status-ditolak';
                                $statusLabel = 'Ditolak';
                                $statusIcon = 'fa-solid fa-circle-xmark';
                            } elseif ($statusRaw === 'SELESAI') {
                                $statusClass = 'status-selesai';
                                $statusLabel = 'Selesai';
                                $statusIcon = 'fa-regular fa-circle-check';
                            } elseif ($statusRaw === 'DIAMBIL') {
                                $statusClass = 'status-diambil';
                                $statusLabel = 'Diambil';
                                $statusIcon = 'fa-solid fa-box-open';
                            } elseif ($statusRaw === 'MENUNGGU VERIFIKASI PENGAMBILAN') {
                                $statusClass = 'status-diproses';
                                $statusLabel = 'Menunggu Verifikasi Pengambilan';
                                $statusIcon = 'fa-solid fa-clock';
                            }

                            $requestCode =
                                '#REQ-' .
                                str_pad(
                                    (string) $idPermohonan,
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                );

                            $dateDisplay =
                                ! empty(
                                    $row['tanggal_pengajuan']
                                )
                                ? date(
                                    'd M Y',
                                    strtotime(
                                        $row['tanggal_pengajuan']
                                    )
                                )
                                : '-';
                            $loopKe = max(1, (int) ($row['loop_ke'] ?? 1));
                        ?>

                        <tr>

                            <td>

                                <?php if ($idPermohonan > 0): ?>

                                    <a
                                        href="<?= site_url(
                                            'mahasiswa/permohonan/' .
                                            $idPermohonan
                                        ) ?>"
                                        class="detail-btn"
                                        title="Lihat Detail"
                                        aria-label="Lihat Detail"
                                        style="width:34px;min-height:34px;padding:0;justify-content:center;"
                                    >
                                        <i class="fa-regular fa-eye"></i>
                                    </a>

                                <?php else: ?>

                                    <span style="color:#94a3b8;">-</span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <span
                                    class="status-chip <?= esc($statusClass) ?>"
                                    title="<?= esc($statusLabel) ?>"
                                    aria-label="<?= esc($statusLabel) ?>"
                                    style="width:32px;height:32px;padding:0;justify-content:center;"
                                >
                                    <i class="<?= esc($statusIcon) ?>"></i>
                                </span>
                            </td>

                            <td>
                                <span class="request-code">
                                    <?= esc($requestCode) ?>
                                </span>
                                <?php if ($loopKe > 1): ?>
                                    <div style="font-size:9px;font-weight:800;color:#818cf8;margin-top:2px;">Loop #<?= $loopKe ?></div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="request-date-cell">
                                    <?= esc($dateDisplay) ?>
                                </span>
                            </td>

                            <td>
                                <?php if (! empty($row['nama_klasifikasi'])): ?>
                                    <div style="font-size:9.5px;font-weight:800;color:#2563eb;margin-bottom:2px;"><?= esc($row['nama_klasifikasi']) ?></div>
                                <?php endif; ?>
                                <div class="request-destination">
                                    <?= esc(
                                        $row['nama_tujuan']
                                        ?? '-'
                                    ) ?>
                                </div>
                            </td>

                            <td>
                                <div class="request-purpose">
                                    <?= esc(
                                        $row['keperluan']
                                        ?? '-'
                                    ) ?>
                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</div>

<?= $this->endSection() ?>
