<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>

<?php
    $tanggalMulai = $tanggalMulai ?? date('Y-m-01');
    $tanggalAkhir = $tanggalAkhir ?? date('Y-m-t');

$statusData = $status ?? [
    'diajukan' => 0,
    'diproses' => 0,
    'ditolak'  => 0,
    'selesai'  => 0,
    'diambil'  => 0,
    'menunggu_pengambilan' => 0,
];
    $tujuanData = is_array($tujuan ?? null) ? $tujuan : [];
    $klasifikasiStats = is_array($klasifikasiStats ?? null) ? $klasifikasiStats : [];
    $klasifikasiList = is_array($klasifikasiList ?? null) ? $klasifikasiList : [];
    $idKlasifikasi = $idKlasifikasi ?? null;
    $trenData = is_array($tren ?? null) ? $tren : [];
    $bulananData = is_array($bulanan ?? null) ? $bulanan : [];
    $transaksiHistory = is_array($transaksiHistory ?? null) ? $transaksiHistory : [];
    $riwayatLaporan = is_array($riwayatLaporan ?? null) ? $riwayatLaporan : [];
    $totalTransaksi = (int) ($totalTransaksi ?? count($transaksiHistory));
    $totalLoopRevisi = (int) ($totalLoopRevisi ?? 0);
    $canSaveLaporan = (bool) ($canSaveLaporan ?? true);

    $selesaiDanDiambil = (int) ($statusData['selesai'] ?? 0) + (int) ($statusData['diambil'] ?? 0);
    $persentaseSelesai = $total > 0
        ? round(($selesaiDanDiambil / $total) * 100)
        : 0;

$labelsStatus = [
    'Diajukan',
    'Diproses',
    'Ditolak',
    'Selesai',
    'Diambil',
    'Menunggu Verifikasi Pengambilan'
];

$valuesStatus = [
    (int) ($statusData['diajukan'] ?? 0),
    (int) ($statusData['diproses'] ?? 0),
    (int) ($statusData['ditolak'] ?? 0),
    (int) ($statusData['selesai'] ?? 0),
    (int) ($statusData['diambil'] ?? 0),
    (int) ($statusData['menunggu_pengambilan'] ?? 0),
];

    $tujuanLabels = [];
    $tujuanValues = [];
    foreach ($tujuanData as $row) {
        $tujuanLabels[] = (string) ($row['nama_tujuan'] ?? 'Tanpa Tujuan');
        $tujuanValues[] = (int) ($row['total'] ?? 0);
    }

    $trenLabels = [];
    $trenValues = [];
    foreach ($trenData as $row) {
        $trenLabels[] = (string) ($row['label'] ?? '-');
        $trenValues[] = (int) ($row['total'] ?? 0);
    }
?>

<style>
    .report-page {
        display: grid;
        gap: 22px;
    }

    .report-hero {
        position: relative;
        overflow: hidden;
        border-radius: 22px;
        padding: 28px 30px;
        background: linear-gradient(135deg, #142E52 0%, #2563EB 62%, #4F46E5 100%);
        color: #fff;
        box-shadow: 0 18px 40px rgba(20, 46, 82, .16);
    }

    .report-hero::after {
        content: "";
        position: absolute;
        width: 260px;
        height: 260px;
        border-radius: 50%;
        right: -75px;
        top: -115px;
        background: rgba(255, 255, 255, .10);
    }

    .report-hero::before {
        content: "";
        position: absolute;
        width: 170px;
        height: 170px;
        border-radius: 50%;
        right: 110px;
        bottom: -105px;
        background: rgba(255, 255, 255, .07);
    }

    .report-hero-inner {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
    }

    .report-kicker {
        margin: 0 0 7px;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, .85);
    }

    .report-hero h1 {
        margin: 0;
        font-size: clamp(24px, 3vw, 32px);
        line-height: 1.15;
        letter-spacing: -.02em;
    }

    .report-hero p {
        margin: 9px 0 0;
        color: rgba(255, 255, 255, .85);
        font-size: 14px;
        max-width: 620px;
    }

    .report-calendar-icon {
        width: 62px;
        height: 62px;
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        border-radius: 18px;
        background: rgba(255,255,255,.14);
        border: 1px solid rgba(255,255,255,.14);
        font-size: 26px;
    }

    .filter-card,
    .stat-card,
    .chart-card,
    .table-card {
        background: var(--surface);
        border: 1px solid rgba(148, 163, 184, 0.14);
        border-radius: 18px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, .05);
    }

    .filter-card {
        padding: 18px;
    }

    .filter-form {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr auto;
        gap: 14px;
        align-items: end;
    }

    .filter-group select {
        width: 100%;
        box-sizing: border-box;
        height: 44px;
        border: 1px solid rgba(148, 163, 184, 0.14);
        border-radius: 12px;
        padding: 0 13px;
        color: var(--text);
        background: var(--surface-soft);
        outline: none;
        font: inherit;
    }

    .filter-group label {
        display: block;
        margin: 0 0 7px;
        color: var(--muted);
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .filter-group input {
        width: 100%;
        box-sizing: border-box;
        height: 44px;
        border: 1px solid rgba(148, 163, 184, 0.14);
        border-radius: 12px;
        padding: 0 13px;
        color: var(--text);
        background: var(--surface-soft);
        outline: none;
        font: inherit;
    }

    .filter-group input:focus {
        border-color: #2563EB;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, .08);
        background: var(--surface);
    }

    .filter-actions {
        display: flex;
        gap: 9px;
    }

    .btn-primary-report,
    .btn-reset-report {
        height: 44px;
        border-radius: 12px;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-weight: 800;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
    }

    .btn-primary-report {
        border: 0;
        color: #fff;
        background: linear-gradient(135deg, #2563EB, #4F46E5);
    }

    .btn-reset-report {
        border: 1px solid rgba(148, 163, 184, 0.14);
        color: var(--muted);
        background: var(--surface);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .stat-card {
        padding: 20px;
        min-width: 0;
    }

    .stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .stat-icon {
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        border-radius: 13px;
        background: rgba(59, 130, 246, 0.16);
        color: #2563EB;
    }

    .stat-card h3 {
        margin: 18px 0 5px;
        font-size: 30px;
        letter-spacing: -.03em;
        color: var(--text);
    }

    .stat-card p {
        margin: 0;
        color: var(--muted);
        font-size: 13px;
        font-weight: 700;
    }

    .stat-progress {
        margin-top: 14px;
        height: 7px;
        background: var(--surface-soft);
        border-radius: 999px;
        overflow: hidden;
    }

    .stat-progress > span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #2563EB, #4F46E5);
    }

    .main-charts {
        display: grid;
        grid-template-columns: 1.15fr .85fr;
        gap: 18px;
    }

    .chart-card {
        padding: 20px;
        min-width: 0;
    }

    .card-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 14px;
    }

    .card-heading h2 {
        margin: 0;
        color: var(--text);
        font-size: 16px;
    }

    .card-heading p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: 12px;
    }

    .chart-wrap {
        height: 300px;
        position: relative;
    }

    .chart-wrap.small {
        height: 300px;
    }

    .secondary-grid {
        display: grid;
        grid-template-columns: .95fr 1.05fr;
        gap: 18px;
    }

    .table-card {
        overflow: hidden;
        align-self: start;
    }

    .table-card-header {
        padding: 20px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
    }

    .table-scroll {
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
    }

    .report-table {
        width: 100%;
        min-width: 850px;
        border-collapse: collapse;
    }

    .report-table th,
    .report-table td {
        padding: 13px 18px;
        text-align: left;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        white-space: nowrap;
    }

    .report-table th:first-child,
    .report-table td:first-child {
        min-width: 125px;
    }

    .report-table th {
        color: var(--muted);
        font-size: 11px;
        letter-spacing: .07em;
        text-transform: uppercase;
        background: var(--surface-soft);
    }

    .report-table td {
        color: var(--muted);
        font-size: 13px;
    }

    .report-table tr:last-child td {
        border-bottom: 0;
    }

    .empty-report {
        padding: 30px 20px;
        text-align: center;
        color: var(--muted);
    }

    .empty-report i {
        font-size: 25px;
        margin-bottom: 9px;
        color: var(--muted);
    }

    .report-note {
        padding: 14px 16px;
        border-radius: 14px;
        border: 1px dashed rgba(148, 163, 184, 0.14);
        background: var(--surface-soft);
        color: var(--muted);
        font-size: 12px;
        line-height: 1.6;
    }

    @media (max-width: 1100px) {
        .stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .main-charts,
        .secondary-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 720px) {
        .report-hero {
            padding: 23px 20px;
        }

        .report-hero-inner {
            align-items: flex-start;
        }

        .report-calendar-icon {
            display: none;
        }

        .filter-form,
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .filter-actions {
            width: 100%;
        }

        .filter-actions > * {
            flex: 1;
        }

        .chart-wrap,
        .chart-wrap.small {
            height: 250px;
        }

    }
</style>

<div class="report-page">

    <section class="report-hero">
        <div class="report-hero-inner">
            <div>
                <h1>Laporan & Statistik</h1>
            </div>
            <div class="report-calendar-icon">
                <i class="fa-solid fa-chart-line"></i>
            </div>
        </div>
    </section>

    <section class="filter-card">
        <?php if (session()->getFlashdata('success')): ?>
            <div style="margin-bottom:12px;padding:11px 14px;border-radius:10px;background:rgba(16, 185, 129, 0.16);color:#34d399;border:1px solid #A7F3D0;font-size:13px;font-weight:700;">
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div style="margin-bottom:12px;padding:11px 14px;border-radius:10px;background:rgba(239, 68, 68, 0.16);color:#f87171;border:1px solid rgba(148, 163, 184, 0.14);font-size:13px;font-weight:700;">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <form class="filter-form" method="get" action="<?= site_url('admin/laporan') ?>">
            <div class="filter-group">
                <label for="mulai">Tanggal Mulai</label>
                <input type="date" id="mulai" name="mulai" value="<?= esc($tanggalMulai) ?>" required>
            </div>

            <div class="filter-group">
                <label for="akhir">Tanggal Akhir</label>
                <input type="date" id="akhir" name="akhir" value="<?= esc($tanggalAkhir) ?>" required>
            </div>

            <div class="filter-group">
                <label for="klasifikasi">Klasifikasi</label>
                <select id="klasifikasi" name="klasifikasi">
                    <option value="">Semua Klasifikasi</option>
                    <?php foreach ($klasifikasiList as $kl): ?>
                        <option value="<?= (int) $kl['id_klasifikasi'] ?>" <?= (string) $idKlasifikasi === (string) $kl['id_klasifikasi'] ? 'selected' : '' ?>>
                            <?= esc(($kl['kode_klasifikasi'] ? $kl['kode_klasifikasi'] . ' - ' : '') . $kl['nama_klasifikasi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-actions">
                <button class="btn-primary-report" type="submit">
                    <i class="fa-solid fa-filter"></i>
                    Terapkan
                </button>

                <a class="btn-reset-report" href="<?= site_url('admin/laporan') ?>">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset
                </a>
            </div>
        </form>

        <?php if ($canSaveLaporan): ?>
            <form method="post" action="<?= site_url('admin/laporan/simpan') ?>" style="margin-top:14px;padding-top:14px;border-top:1px solid rgba(148, 163, 184, 0.14);display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="mulai" value="<?= esc($tanggalMulai) ?>">
                <input type="hidden" name="akhir" value="<?= esc($tanggalAkhir) ?>">
                <input type="hidden" name="klasifikasi" value="<?= esc((string) ($idKlasifikasi ?? '')) ?>">
                <input type="text" name="judul_laporan" placeholder="Judul pencatatan laporan (opsional)..." style="flex:1;min-width:220px;height:40px;border:1px solid rgba(148, 163, 184, 0.14);border-radius:10px;padding:0 12px;font-size:13px;">
                <button type="submit" class="btn-primary-report" style="height:40px;background:linear-gradient(135deg,#059669,#047857);">
                    <i class="fa-solid fa-bookmark"></i>
                    Catat Laporan ke History
                </button>
            </form>
        <?php endif; ?>
    </section>

    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-top">
                <p>Total Permohonan</p>
                <div class="stat-icon"><i class="fa-solid fa-layer-group"></i></div>
            </div>
            <h3><?= number_format($total) ?></h3>
        </article>

        <article class="stat-card">
            <div class="stat-top">
                <p>Masuk / Diajukan</p>
                <div class="stat-icon"><i class="fa-regular fa-paper-plane"></i></div>
            </div>
            <h3><?= number_format((int) ($statusData['diajukan'] ?? 0)) ?></h3>
            <div class="stat-progress">
                <span style="width: <?= $total > 0 ? round(($statusData['diajukan'] / $total) * 100) : 0 ?>%"></span>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-top">
                <p>Sedang Diproses</p>
                <div class="stat-icon"><i class="fa-solid fa-spinner"></i></div>
            </div>
            <h3><?= number_format((int) ($statusData['diproses'] ?? 0)) ?></h3>
            <div class="stat-progress">
                <span style="width: <?= $total > 0 ? round(($statusData['diproses'] / $total) * 100) : 0 ?>%"></span>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-top">
                <p>Selesai / Diambil</p>
                <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
            </div>
            <h3><?= $persentaseSelesai ?>%</h3>
            <p><?= number_format($selesaiDanDiambil) ?> permohonan selesai</p>
            <div class="stat-progress">
                <span style="width: <?= $persentaseSelesai ?>%"></span>
            </div>
        </article>
    </section>

    <section class="main-charts">
        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h2>Distribusi Status</h2>
                </div>
            </div>
            <div class="chart-wrap small">
                <canvas id="statusChart"></canvas>
            </div>
        </article>

        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h2>Volume per Tujuan</h2>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="tujuanChart"></canvas>
            </div>
        </article>
    </section>

    <section class="secondary-grid">
        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h2>Tren Permohonan</h2>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="trendChart"></canvas>
            </div>
        </article>

        <article class="table-card">
            <div class="table-card-header">
                <div class="card-heading" style="margin-bottom:0;">
                    <div>
                        <h2>Ringkasan Bulanan</h2>
                    </div>
                </div>
            </div>

            <div class="table-scroll">
               <?php if (! empty($bulananData)): ?>

    <table class="report-table">

        <thead>
            <tr>
                <th>Periode</th>
                <th>Total</th>
                <th>Diajukan</th>
                <th>Diproses</th>
                <th>Ditolak</th>
                <th>Selesai</th>
                <th>Diambil</th>
                <th>Menunggu Verifikasi</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($bulananData as $row): ?>

                <tr>

                    <td>
                        <?= esc(
                            $row['bulan']
                            ?? $row['periode']
                            ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <strong>
                            <?= number_format(
                                (int) ($row['total'] ?? 0)
                            ) ?>
                        </strong>
                    </td>

                    <td>
                        <?= number_format(
                            (int) ($row['diajukan'] ?? 0)
                        ) ?>
                    </td>

                    <td>
                        <?= number_format(
                            (int) ($row['diproses'] ?? 0)
                        ) ?>
                    </td>

                    <td>
                        <?= number_format(
                            (int) ($row['ditolak'] ?? 0)
                        ) ?>
                    </td>

                    <td>
                        <?= number_format(
                            (int) ($row['selesai'] ?? 0)
                        ) ?>
                    </td>

                    <td>
                        <?= number_format(
                            (int) ($row['diambil'] ?? 0)
                        ) ?>
                    </td>

                    <td>
                        <?= number_format(
                            (int) ($row['menunggu_pengambilan'] ?? 0)
                        ) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

<?php else: ?>
    <div class="empty-report">
        <i class="fa-regular fa-calendar-xmark"></i>
        <div>Belum ada data bulanan untuk periode ini.</div>
    </div>
<?php endif; ?>
            </div>
        </article>
    </section>

    <div class="report-note">
        <strong>Periode aktif:</strong>
        <?= esc(date('d M Y', strtotime($tanggalMulai))) ?>
        — 
        <?= esc(date('d M Y', strtotime($tanggalAkhir))) ?>.
        Data laporan mengikuti tanggal pengajuan permohonan. Total transaksi tercatat pada periode ini: <strong><?= $totalTransaksi ?></strong> • Permohonan mengalami putaran/revisi (Loop &gt; 1): <strong><?= $totalLoopRevisi ?></strong>.
    </div>

    <section class="secondary-grid">
        <article class="table-card">
            <div class="table-card-header">
                <div class="card-heading" style="margin-bottom:0;">
                    <div>
                        <h2>Rekap per Klasifikasi</h2>
                    </div>
                </div>
            </div>
            <div class="table-scroll">
                <?php if (! empty($klasifikasiStats)): ?>
                    <table class="report-table" style="min-width:420px;">
                        <thead>
                            <tr><th>Klasifikasi</th><th>Jumlah Permohonan</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($klasifikasiStats as $row): ?>
                                <tr>
                                    <td><?= esc($row['nama_klasifikasi'] ?? '-') ?></td>
                                    <td><strong><?= number_format((int) ($row['total'] ?? 0)) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-report">Belum ada data klasifikasi pada periode ini.</div>
                <?php endif; ?>
            </div>
        </article>

        <article class="table-card">
            <div class="table-card-header">
                <div class="card-heading" style="margin-bottom:0;">
                    <div>
                        <h2>History Pencatatan Laporan</h2>
                    </div>
                </div>
            </div>
            <div class="table-scroll">
                <?php if (! empty($riwayatLaporan)): ?>
                    <table class="report-table" style="min-width:560px;">
                        <thead>
                            <tr>
                                <th>Aksi</th>
                                <th>Judul Laporan</th>
                                <th>Periode</th>
                                <th>Klasifikasi</th>
                                <th>Total</th>
                                <th>Dicatat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatLaporan as $rl): ?>
                                <tr>
                                    <td>
                                        <a href="<?= site_url('admin/laporan/riwayat/' . (int) $rl['id_riwayat_laporan']) ?>" title="Buka History Laporan" style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:var(--surface-soft);color:#2563EB;border:1px solid rgba(148, 163, 184, 0.14);">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                    </td>
                                    <td><strong><?= esc($rl['judul_laporan']) ?></strong></td>
                                    <td><?= esc(date('d M Y', strtotime($rl['tanggal_mulai']))) ?> – <?= esc(date('d M Y', strtotime($rl['tanggal_akhir']))) ?></td>
                                    <td><?= esc($rl['nama_klasifikasi'] ?? 'Semua') ?></td>
                                    <td><?= (int) ($rl['total_permohonan'] ?? 0) ?> req / <?= (int) ($rl['total_transaksi'] ?? 0) ?> trx</td>
                                    <td><?= esc(! empty($rl['created_at']) ? date('d M Y H:i', strtotime($rl['created_at'])) : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-report">Belum ada history laporan yang dicatat. Klik "Catat Laporan ke History" untuk menyimpan snapshot laporan.</div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <article class="table-card">
        <div class="table-card-header">
            <div class="card-heading" style="margin-bottom:0;">
                <div>
                    <h2>History Transaksi Permohonan</h2>
                </div>
            </div>
        </div>
        <div class="table-scroll">
            <?php if (! empty($transaksiHistory)): ?>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Aksi</th>
                            <th>Status</th>
                            <th>Loop</th>
                            <th>ID Req</th>
                            <th>Mahasiswa</th>
                            <th>Klasifikasi</th>
                            <th>Tahap</th>
                            <th>Aktor</th>
                            <th>Waktu</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksiHistory as $trx): ?>
                            <?php
                            $st = strtoupper((string) ($trx['nama_status_sesudahnya'] ?? ''));
                            $stIcon = match ($st) {
                                'DIAJUKAN'  => 'fa-regular fa-paper-plane',
                                'DIPROSES'  => 'fa-solid fa-spinner',
                                'DITOLAK'   => 'fa-solid fa-circle-xmark',
                                'SELESAI'   => 'fa-regular fa-circle-check',
                                'DIAMBIL'   => 'fa-solid fa-box-open',
                                default     => 'fa-solid fa-clock',
                            };
                            $stColor = match ($st) {
                                'DIAJUKAN'  => '#1D4ED8',
                                'DIPROSES'  => '#B45309',
                                'DITOLAK'   => '#B91C1C',
                                'SELESAI'   => '#047857',
                                'DIAMBIL'   => '#4338CA',
                                default     => '#475569',
                            };
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('admin/permohonan/' . (int) $trx['id_permohonan']) ?>" title="Lihat Detail Permohonan" style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:var(--surface-soft);color:#2563EB;border:1px solid rgba(148, 163, 184, 0.14);">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                </td>
                                <td>
                                    <span title="<?= esc($st ?: '-') ?>" style="display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:999px;background:var(--surface-soft);color:<?= $stColor ?>;border:1px solid rgba(148, 163, 184, 0.14);">
                                        <i class="<?= esc($stIcon) ?>"></i>
                                    </span>
                                </td>
                                <td><span style="padding:3px 8px;border-radius:999px;background:rgba(99, 102, 241, 0.16);color:#818cf8;font-size:11px;font-weight:800;">Loop #<?= (int) ($trx['loop_ke'] ?? 1) ?></span></td>
                                <td><strong>#REQ-<?= str_pad((string) $trx['id_permohonan'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                                <td><?= esc($trx['nama_mahasiswa'] ?? '-') ?></td>
                                <td><?= esc($trx['nama_klasifikasi'] ?? '-') ?></td>
                                <td><?= esc($trx['tahap'] ?? '-') ?></td>
                                <td><?= esc(($trx['nama_aktor'] ?? '-') . ' (' . strtoupper((string) ($trx['peran_aktor'] ?? '-')) . ')') ?></td>
                                <td><?= esc(! empty($trx['created_at']) ? date('d M Y H:i', strtotime($trx['created_at'])) : '-') ?></td>
                                <td style="max-width:240px;white-space:normal;"><?= esc($trx['catatan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-report">Belum ada transaksi tercatat dalam periode ini.</div>
            <?php endif; ?>
        </div>
    </article>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusLabels = <?= json_encode($labelsStatus, JSON_UNESCAPED_UNICODE) ?>;
    const statusValues = <?= json_encode($valuesStatus) ?>;

    const tujuanLabels = <?= json_encode($tujuanLabels, JSON_UNESCAPED_UNICODE) ?>;
    const tujuanValues = <?= json_encode($tujuanValues) ?>;

    const trendLabels = <?= json_encode($trenLabels, JSON_UNESCAPED_UNICODE) ?>;
    const trendValues = <?= json_encode($trenValues) ?>;

    const reportCharts = [];
    function getChartTheme() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

        return isDark
            ? {
                grid: 'rgba(148, 163, 184, 0.22)',
                border: 'rgba(148, 163, 184, 0.35)',
                text: '#cbd5e1',
                legendText: '#f1f5f9',
                tooltipBackground: '#0f172a',
                tooltipBorder: 'rgba(148, 163, 184, 0.35)',
                tooltipText: '#f1f5f9'
            }
            : {
                grid: 'rgba(148, 163, 184, 0.30)',
                border: '#cbd5e1',
                text: '#475569',
                legendText: '#475569',
                tooltipBackground: '#ffffff',
                tooltipBorder: '#cbd5e1',
                tooltipText: '#1e293b'
            };
    }

    function applyChartTheme(chart) {
        const theme = getChartTheme();
        const plugins = chart.options.plugins;

        if (plugins) {
            const legend = plugins.legend;
            if (legend && typeof legend === 'object' && legend.labels) {
                legend.labels.color = theme.legendText;
            }

            const tooltip = plugins.tooltip && typeof plugins.tooltip === 'object'
                ? plugins.tooltip
                : {};
            plugins.tooltip = {
                ...tooltip,
                backgroundColor: theme.tooltipBackground,
                borderColor: theme.tooltipBorder,
                borderWidth: 1,
                titleColor: theme.tooltipText,
                bodyColor: theme.tooltipText
            };
        }

        Object.values(chart.options.scales || {}).forEach(function (scale) {
            if (!scale || typeof scale !== 'object') {
                return;
            }

            scale.ticks = { ...(scale.ticks || {}), color: theme.text };
            scale.grid = { ...(scale.grid || {}), color: theme.grid };
            scale.border = { ...(scale.border || {}), color: theme.border };
        });

        chart.update('none');
    }

    function createReportChart(canvas, config) {
        const chart = new Chart(canvas, config);
        reportCharts.push(chart);
        applyChartTheme(chart);
        return chart;
    }

    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    usePointStyle: true,
                    boxWidth: 9,
                    padding: 16
                }
            }
        }
    };

    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas) {
        createReportChart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    borderWidth: 0,
                    backgroundColor: [
                        '#2563EB',
                        '#4F46E5',
                        '#DC2626',
                        '#059669',
                        '#64748B',
                        '#D97706'
                    ]
                }]
            },
            options: {
                ...commonOptions,
                cutout: '67%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 9,
                            padding: 14
                        }
                    }
                }
            }
        });
    }

    const tujuanCanvas = document.getElementById('tujuanChart');
    if (tujuanCanvas) {
        createReportChart(tujuanCanvas, {
            type: 'bar',
            data: {
                labels: tujuanLabels,
                datasets: [{
                    label: 'Permohonan',
                    data: tujuanValues,
                    borderRadius: 8,
                    backgroundColor: '#2563EB',
                    maxBarThickness: 28
                }]
            },
            options: {
                ...commonOptions,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    },
                    y: {
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    const trendCanvas = document.getElementById('trendChart');
    if (trendCanvas) {
        createReportChart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [{
                    label: 'Pengajuan',
                    data: trendValues,
                    borderColor: '#4F46E5',
                    backgroundColor: 'rgba(79, 70, 229, .10)',
                    fill: true,
                    tension: .35,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                ...commonOptions,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    const chartThemeObserver = new MutationObserver(function () {
        reportCharts.forEach(applyChartTheme);
    });
    chartThemeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme']
    });

    const mulai = document.getElementById('mulai');
    const akhir = document.getElementById('akhir');

    if (mulai && akhir) {
        mulai.addEventListener('change', function () {
            akhir.min = mulai.value;
        });

        akhir.addEventListener('change', function () {
            mulai.max = akhir.value;
        });

        if (mulai.value) {
            akhir.min = mulai.value;
        }
        if (akhir.value) {
            mulai.max = akhir.value;
        }
    }
});
</script>

<?= $this->endSection() ?>
