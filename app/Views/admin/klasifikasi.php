<?= $this->extend('admin/layout') ?>

<?= $this->section('title') ?>
Master Klasifikasi - JTI Signature
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$rows = is_array($klasifikasiList ?? null) ? $klasifikasiList : [];
$totalKlasifikasi = count($rows);
$totalAktif = count(array_filter($rows, static fn($r) => (int) ($r['is_active'] ?? 1) === 1));
$totalNonaktif = $totalKlasifikasi - $totalAktif;
?>

<style>
    .klas-page { max-width: 1200px; margin: 0 auto; display: grid; gap: 20px; }
    .klas-hero {
        border-radius: 20px; padding: 26px 28px; color: #fff;
        background: linear-gradient(135deg, #142E52 0%, #2563EB 60%, #4F46E5 100%);
        box-shadow: 0 16px 36px rgba(20, 46, 82, .15);
        display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap;
    }
    .klas-kicker { font-size: 11px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; opacity: .75; margin-bottom: 6px; }
    .klas-hero h1 { margin: 0; font-size: 27px; font-weight: 800; letter-spacing: -.025em; }
    .klas-hero p { margin: 6px 0 0; font-size: 13px; color: rgba(255, 255, 255, .85); max-width: 620px; }
    .klas-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .klas-stat {
        background: var(--surface); border: 1px solid var(--border); border-radius: 15px; padding: 18px;
        box-shadow: none;
    }
    .klas-stat span { display: block; font-size: 11.5px; font-weight: 700; color: var(--muted); background: transparent; box-shadow: none; border: 0; }
    .klas-stat strong { display: block; margin-top: 7px; font-size: 26px; font-weight: 800; color: var(--text); background: transparent; box-shadow: none; border: 0; }
    .klas-grid { display: grid; grid-template-columns: 360px minmax(0, 1fr); gap: 18px; align-items: start; }
    .klas-card {
        background: var(--surface); border: 1px solid var(--border); border-radius: 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04); overflow: hidden;
    }
    .klas-card-head { padding: 18px 22px; border-bottom: 1px solid rgba(148, 163, 184, 0.14); background: transparent; box-shadow: none; }
    .klas-card-head h2 { margin: 0; font-size: 16px; font-weight: 800; color: var(--text); }
    .klas-card-head p { margin: 4px 0 0; font-size: 12px; color: var(--muted); }
    .klas-form { padding: 20px 22px; display: grid; gap: 0; background: transparent; box-shadow: none; border: 0; }
    .klas-field label { display: block; margin-bottom: 6px; font-size: 11px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
    .klas-field input, .klas-field textarea {
        width: 100%; box-sizing: border-box; margin-bottom: 14px; border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 10px; padding: 10px 13px;
        font-size: 13px; color: var(--text); background: var(--surface-soft); outline: none;
    }
    .klas-field textarea { resize: vertical; }
    .klas-field input:focus, .klas-field textarea:focus { border-color: #2563EB; background: var(--surface); box-shadow: 0 0 0 3px rgba(37,99,235,.08); }
    .klas-btn {
        border: 0; border-radius: 10px; padding: 11px 16px; font-size: 13px; font-weight: 800;
        cursor: pointer; background: linear-gradient(135deg, #2563EB, #4F46E5); color: #fff;
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    }
    .klas-table-wrap { overflow-x: auto; }
    .klas-table { width: 100%; border-collapse: collapse; min-width: 680px; }
    .klas-table th {
        padding: 12px 16px; background: var(--surface-soft); border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); text-align: left;
    }
    .klas-table td { padding: 14px 16px; border-bottom: 1px solid rgba(148, 163, 184, 0.14); font-size: 13px; vertical-align: middle; }
    .klas-code { display: inline-block; padding: 4px 8px; border-radius: 7px; background: rgba(59, 130, 246, 0.16); color: #60a5fa; font-weight: 800; font-size: 11px; }
    .klas-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; }
    .klas-badge.active { background: rgba(16, 185, 129, 0.16); color: #34d399; }
    .klas-badge.inactive { background: rgba(239, 68, 68, 0.16); color: #f87171; }
    .klas-actions { display: flex; align-items: center; gap: 6px; }
    .klas-icon-btn {
        width: 34px; height: 34px; border-radius: 9px; border: 1px solid rgba(148, 163, 184, 0.14); background: var(--surface-soft);
        color: #2563EB; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
    }
    .klas-icon-btn:hover { background: #DBEAFE; }
    .klas-icon-btn.toggle { background: rgba(245, 158, 11, 0.16); border-color: rgba(148, 163, 184, 0.14); color: #fbbf24; }
    .klas-icon-btn.toggle-on { background: rgba(16, 185, 129, 0.16); border-color: #A7F3D0; color: #34d399; }
    .klas-alert { padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 600; }
    .klas-alert.success { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid #A7F3D0; }
    .klas-alert.error { background: rgba(239, 68, 68, 0.16); color: #f87171; border: 1px solid rgba(148, 163, 184, 0.14); }
    .klas-modal {
        position: fixed; inset: 0; background: rgba(15,23,42,.55); display: none;
        align-items: center; justify-content: center; padding: 20px; z-index: 2000;
    }
    .klas-modal.open { display: flex; }
    .klas-modal-box {
        width: min(460px, 100%); background: var(--surface); color: var(--text); border-radius: 16px; padding: 22px;
        box-shadow: 0 24px 60px rgba(15,23,42,.2);
    }
    @media (max-width: 960px) { .klas-grid { grid-template-columns: 1fr; } }
    @media (max-width: 640px) { .klas-stats { grid-template-columns: 1fr; } }
</style>

<div class="klas-page">
    <section class="klas-hero">
        <div>
            <h1>Master Klasifikasi Permohonan</h1>
        </div>
    </section>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="klas-alert success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="klas-alert error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <section class="klas-stats">
        <div class="klas-stat">
            <span>Total Klasifikasi</span>
            <strong><?= $totalKlasifikasi ?></strong>
        </div>
        <div class="klas-stat">
            <span>Klasifikasi Aktif</span>
            <strong><?= $totalAktif ?></strong>
        </div>
        <div class="klas-stat">
            <span>Nonaktif</span>
            <strong><?= $totalNonaktif ?></strong>
        </div>
    </section>

    <div class="klas-grid">
        <section class="klas-card">
            <div class="klas-card-head">
                <h2>Tambah Klasifikasi</h2>
            </div>
            <form method="post" action="<?= site_url('admin/klasifikasi') ?>" class="klas-form">
                <?= csrf_field() ?>
                <div class="klas-field">
                    <label for="kode_klasifikasi">Kode Klasifikasi</label>
                    <input type="text" id="kode_klasifikasi" name="kode_klasifikasi" placeholder="Contoh: KLS-06" maxlength="30">
                </div>
                <div class="klas-field">
                    <label for="nama_klasifikasi">Nama Klasifikasi *</label>
                    <input type="text" id="nama_klasifikasi" name="nama_klasifikasi" placeholder="Contoh: Surat Izin Penelitian" maxlength="120" required>
                </div>
                <div class="klas-field">
                    <label for="keterangan">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" placeholder="Penjelasan singkat penggunaan klasifikasi..."></textarea>
                </div>
                <button type="submit" class="klas-btn">
                    <i class="fa-solid fa-plus"></i>
                    Simpan Klasifikasi
                </button>
            </form>
        </section>

        <section class="klas-card">
            <div class="klas-card-head">
                <h2>Daftar Master Klasifikasi</h2>
            </div>
            <div class="klas-table-wrap">
                <table class="klas-table">
                    <thead>
                        <tr>
                            <th>Aksi</th>
                            <th>Status</th>
                            <th>Kode</th>
                            <th>Nama Klasifikasi</th>
                            <th>Dipakai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center;color:var(--muted);padding:28px;">Belum ada data klasifikasi.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                                <?php $active = (int) ($row['is_active'] ?? 1) === 1; ?>
                                <tr>
                                    <td>
                                        <div class="klas-actions">
                                            <button
                                                type="button"
                                                class="klas-icon-btn"
                                                title="Edit Klasifikasi"
                                                onclick="openEditKlasifikasi(<?= (int) $row['id_klasifikasi'] ?>, <?= esc(json_encode((string) ($row['kode_klasifikasi'] ?? '')), 'attr') ?>, <?= esc(json_encode((string) ($row['nama_klasifikasi'] ?? '')), 'attr') ?>, <?= esc(json_encode((string) ($row['keterangan'] ?? '')), 'attr') ?>)"
                                            >
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form method="post" action="<?= site_url('admin/klasifikasi/' . $row['id_klasifikasi'] . '/toggle') ?>" style="margin:0;">
                                                <?= csrf_field() ?>
                                                <button
                                                    type="submit"
                                                    class="klas-icon-btn <?= $active ? 'toggle' : 'toggle-on' ?>"
                                                    title="<?= $active ? 'Nonaktifkan Klasifikasi' : 'Aktifkan Klasifikasi' ?>"
                                                >
                                                    <i class="fa-solid <?= $active ? 'fa-ban' : 'fa-check' ?>"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="klas-badge <?= $active ? 'active' : 'inactive' ?>" title="<?= $active ? 'Aktif' : 'Nonaktif' ?>">
                                            <i class="fa-solid <?= $active ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="klas-code"><?= esc($row['kode_klasifikasi'] ?: '-') ?></span>
                                    </td>
                                    <td>
                                        <div style="font-weight:700;color:var(--text);"><?= esc($row['nama_klasifikasi']) ?></div>
                                        <?php if (! empty($row['keterangan'])): ?>
                                            <div style="font-size:11.5px;color:var(--muted);margin-top:3px;"><?= esc($row['keterangan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= (int) ($row['total_penggunaan'] ?? 0) ?></strong> permohonan
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<div class="klas-modal" id="editKlasModal">
    <div class="klas-modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Edit Klasifikasi</h3>
            <button type="button" onclick="closeEditKlasifikasi()" style="border:0;background:transparent;font-size:20px;cursor:pointer;color:var(--muted);">&times;</button>
        </div>
        <form method="post" id="editKlasForm" class="klas-form" style="padding:0;">
            <?= csrf_field() ?>
            <div class="klas-field">
                <label for="edit_kode">Kode Klasifikasi</label>
                <input type="text" id="edit_kode" name="kode_klasifikasi" maxlength="30">
            </div>
            <div class="klas-field">
                <label for="edit_nama">Nama Klasifikasi *</label>
                <input type="text" id="edit_nama" name="nama_klasifikasi" maxlength="120" required>
            </div>
            <div class="klas-field">
                <label for="edit_keterangan">Keterangan</label>
                <textarea id="edit_keterangan" name="keterangan" rows="3"></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="closeEditKlasifikasi()" style="padding:10px 14px;border:1px solid var(--border);border-radius:10px;background:var(--surface-soft);color:var(--text);cursor:pointer;font-weight:700;">Batal</button>
                <button type="submit" class="klas-btn">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditKlasifikasi(id, kode, nama, keterangan) {
    const modal = document.getElementById('editKlasModal');
    const form = document.getElementById('editKlasForm');
    form.action = '<?= site_url('admin/klasifikasi') ?>/' + id + '/update';
    document.getElementById('edit_kode').value = kode || '';
    document.getElementById('edit_nama').value = nama || '';
    document.getElementById('edit_keterangan').value = keterangan || '';
    modal.classList.add('open');
}
function closeEditKlasifikasi() {
    document.getElementById('editKlasModal').classList.remove('open');
}
document.getElementById('editKlasModal').addEventListener('click', function (e) {
    if (e.target === this) closeEditKlasifikasi();
});
</script>
<?= $this->endSection() ?>
