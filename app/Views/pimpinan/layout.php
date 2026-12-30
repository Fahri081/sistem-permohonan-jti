<?php

use App\Libraries\NotificationService;
use App\Libraries\PimpinanRole;

$session = session();
$userId = (int) ($session->get('id_user') ?? 0);
$userName = trim((string) ($session->get('nama_lengkap') ?? 'Pimpinan'));
$role = (string) ($session->get('role') ?? '');
$roleName = PimpinanRole::targetName($role) ?? 'Pimpinan';
$roleDisplay = match ($role) {
    'kajur'   => 'Ketua Jurusan (Kajur)',
    'sekjur'  => 'Sekretaris Jurusan (Sekjur)',
    'kps_sib' => 'Ketua Program Studi SIB (KPS SIB)',
    'kps_ti'  => 'Ketua Program Studi TI (KPS TI)',
    default   => $roleName,
};
$initial = $userName !== '' ? strtoupper(substr($userName, 0, 1)) : 'P';
$notificationService = new NotificationService();
$notifications = $userId > 0 ? $notificationService->getForUser($userId, 5) : [];
$unreadCount = $userId > 0 ? $notificationService->unreadCount($userId) : 0;
$currentUri = trim(uri_string(), '/');
$documentsActive = $currentUri === 'pimpinan'
    || $currentUri === 'pimpinan/permohonan'
    || str_starts_with($currentUri, 'pimpinan/permohonan/');
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>(function(){try{var t=localStorage.getItem('jti-theme');document.documentElement.setAttribute('data-theme',(t==='light'||t==='dark')?t:'dark');}catch(e){document.documentElement.setAttribute('data-theme','dark');}}())</script>
    <title><?= $this->renderSection('title') ?: 'Panel Pimpinan - JTI Signature' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/jti-modern.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/mobile-responsive.css') ?>">
    <style>
        :root {
            color-scheme: dark;
            --navy: #142e52;
            --navy-dark: #070d18;
            --blue: #2563eb;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --border: rgba(148, 163, 184, 0.14);
            --bg: #070d18;
            --surface: #0f172a;
            --sidebar-width: 250px;
        }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        button, input, select, textarea { font: inherit; }
        .leader-shell { min-height: 100vh; }
        .leader-sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 20;
            display: flex;
            flex-direction: column;
            width: var(--sidebar-width);
            padding: 22px 16px;
            color: #dbeafe;
            background: linear-gradient(180deg, var(--navy), var(--navy-dark));
        }
        .leader-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 2px 6px 26px;
            color: #fff;
            text-decoration: none;
        }
        .leader-brand-mark {
            display: grid;
            width: 42px;
            height: 42px;
            place-items: center;
            border-radius: 13px;
            background: var(--surface);
            color: #e2e8f0;
            font-weight: 800;
        }
        .leader-brand strong, .leader-brand small { display: block; }
        .leader-brand strong { font-size: 14px; }
        .leader-brand small { margin-top: 3px; color: #e2e8f0; font-size: 10px; }
        .leader-nav-label {
            padding: 10px 11px;
            color: rgba(255, 255, 255, .85);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .leader-nav-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 12px 13px;
            border-radius: 10px;
            color: rgba(255, 255, 255, .85);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .leader-nav-link.active, .leader-nav-link:hover {
            background: rgba(255,255,255,.13);
            color: #fff;
        }
        .leader-sidebar-spacer { flex: 1; }
        .leader-logout { margin-top: 16px; }
        .leader-main { min-height: 100vh; margin-left: var(--sidebar-width); }
        .leader-topbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            min-height: 76px;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 12px 30px;
            border-bottom: 1px solid var(--border);
            background: rgba(15, 23, 42, .94);
            backdrop-filter: blur(12px);
        }
        .leader-eyebrow {
            margin-bottom: 4px;
            color: var(--blue);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .leader-title { color: var(--text); font-size: 16px; font-weight: 800; }
        .leader-actions { display: flex; align-items: center; gap: 15px; }
        .leader-role { color: var(--muted); font-size: 11px; font-weight: 700; text-align: right; }
        .leader-user { display: flex; align-items: center; gap: 9px; }
        .leader-avatar {
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.16);
            color: var(--blue);
            font-weight: 800;
        }
        .leader-user-name { color: var(--text); font-size: 11px; font-weight: 800; }
        .leader-content { max-width: 1440px; margin: auto; padding: 26px 30px 36px; }
        .leader-alert {
            margin-bottom: 16px;
            padding: 12px 15px;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            background: rgba(16, 185, 129, 0.12);
            color: #6ee7b7;
            font-size: 12px;
        }
        .leader-alert.error { border-color: rgba(148, 163, 184, 0.14); background: rgba(239, 68, 68, 0.16); color: #f87171; }
        .leader-footer {
            padding: 18px 30px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 10px;
        }
        .leader-notification { position: relative; }
        .leader-notification-button {
            position: relative;
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border: 1px solid var(--border);
            border-radius: 11px;
            background: var(--surface);
            color: var(--text);
            cursor: pointer;
        }
        .leader-notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 17px;
            padding: 2px 4px;
            border-radius: 99px;
            background: #dc2626;
            color: #fff;
            font-size: 9px;
            font-weight: 800;
        }
        .leader-notification-popup {
            position: absolute;
            top: 48px;
            right: 0;
            display: none;
            width: min(350px, calc(100vw - 30px));
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--surface);
            box-shadow: 0 18px 45px rgba(20,46,82,.16);
        }
        .leader-notification-popup.show { display: block; }
        .leader-notification-head, .leader-notification-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 13px 15px;
        }
        .leader-notification-head { align-items: center; border-bottom: 1px solid var(--border); }
        .leader-notification-head strong { color: var(--text); font-size: 12px; }
        .leader-notification-head form { margin: 0; }
        .leader-notification-head button {
            border: 0;
            background: none;
            color: var(--blue);
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }
        .leader-notification-item { width: 100%; border: 0; border-bottom: 1px solid rgba(148, 163, 184, 0.14); background: var(--surface); text-align: left; cursor: pointer; }
        .leader-notification-item.unread { background: var(--surface-soft); }
        .leader-notification-item strong { display: block; margin-bottom: 4px; color: var(--text); font-size: 11px; }
        .leader-notification-item span { display: block; color: var(--muted); font-size: 10px; line-height: 1.5; }
        .leader-notification-empty { padding: 20px; color: var(--muted); font-size: 11px; text-align: center; }
        .leader-notification-footer { padding: 11px 15px; text-align: center; }
        .leader-notification-footer a { color: var(--blue); font-size: 10px; font-weight: 800; text-decoration: none; }
        @media (max-width: 760px) {
            :root { --sidebar-width: 0px; }
            .leader-sidebar { position: static; width: auto; padding: 12px 16px; }
            .leader-brand { padding-bottom: 10px; }
            .leader-nav-label, .leader-sidebar-spacer, .leader-logout { display: none; }
            .leader-sidebar nav { display: flex; }
            .leader-nav-link { padding: 9px 11px; }
            .leader-main { margin-left: 0; }
            .leader-topbar { min-height: 66px; padding: 10px 16px; }
            .leader-content { padding: 18px 14px 28px; }
            .leader-actions { gap: 9px; }
            .leader-role { max-width: 150px; font-size: 9px; }
            .leader-user-name { display: none; }
        }

        html[data-theme="light"] {
            color-scheme: light;
            --bg: #f4f7fc;
            --surface: #ffffff;
            --surface-soft: #f8fafc;
            --text: #172033;
            --muted: #64748b;
            --border: #e2e8f0;
        }

        html[data-theme="light"] .leader-topbar {
            background: rgba(255,255,255,.94);
            border-color: #e2e8f0;
        }

        html[data-theme="light"] .leader-title,
        html[data-theme="light"] .leader-user-name {
            color: #172033;
        }

        html[data-theme="light"] .leader-notification-button,
        html[data-theme="light"] .theme-toggle {
            width: 40px;
            height: 40px;
            min-width: 40px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
        }

        html[data-theme="light"] .leader-sidebar .leader-brand,
        html[data-theme="light"] .leader-sidebar .leader-brand strong,
        html[data-theme="light"] .leader-sidebar .leader-brand small,
        html[data-theme="light"] .leader-sidebar .leader-nav-label,
        html[data-theme="light"] .leader-sidebar .leader-nav-link {
            color: #e2e8f0;
        }
    </style>
    <?= $this->renderSection('head') ?>
</head>
<body>
<div class="leader-shell">
    <aside class="leader-sidebar">
        <a class="leader-brand" href="<?= site_url('pimpinan') ?>">
            <span class="leader-brand-mark">JTI</span>
            <span><strong>JTI Signature</strong><small>Academic Services</small></span>
        </a>
        <div class="leader-nav-label">Navigasi</div>
        <nav>
            <a class="leader-nav-link <?= $documentsActive ? 'active' : '' ?>" href="<?= site_url('pimpinan') ?>">
                <i class="fa-regular fa-file-lines"></i>
                <span>Dokumen Masuk</span>
            </a>
        </nav>
        <div class="leader-sidebar-spacer"></div>
        <form class="leader-logout" action="<?= site_url('logout') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="leader-nav-link" style="width:100%;border:0;background:transparent;text-align:left;cursor:pointer;">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                <span>Keluar</span>
            </button>
        </form>
    </aside>

    <main class="leader-main">
        <header class="leader-topbar">
            <div>
                <div class="leader-title">Sistem Tanda Tangan JTI</div>
            </div>
            <div class="leader-actions">
                <button type="button" class="leader-notification-button theme-toggle" id="themeToggle" title="Ganti tema" aria-label="Ganti antara dark mode dan light mode">
                    <i class="fa-solid fa-moon" aria-hidden="true"></i>
                </button>
                <div class="leader-notification">
                    <button class="leader-notification-button" id="notificationButton" type="button" aria-label="Notifikasi" aria-expanded="false">
                        <i class="fa-regular fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="leader-notification-badge notification-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="leader-notification-popup" id="notificationPopup">
                        <div class="leader-notification-head">
                            <strong>Notifikasi</strong>
                            <?php if ($unreadCount > 0): ?>
                                <form action="<?= site_url('notifications/read-all') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit">Tandai semua dibaca</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($notifications)): ?>
                            <div class="leader-notification-empty">Belum ada notifikasi.</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                                <form action="<?= site_url('notifications/read/' . $notification['id_notifikasi']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button class="leader-notification-item <?= (int) ($notification['dibaca'] ?? 1) === 0 ? 'unread' : '' ?>" type="submit">
                                        <span>
                                            <strong><?= esc($notification['judul'] ?? 'Notifikasi') ?></strong>
                                            <?= esc($notification['pesan'] ?? '') ?>
                                        </span>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="leader-notification-footer"><a href="<?= site_url('notifications') ?>">Lihat semua notifikasi</a></div>
                    </div>
                </div>
                <div class="leader-role"><?= esc($roleDisplay) ?></div>
                <div class="leader-user">
                    <span class="leader-avatar"><?= esc($initial) ?></span>
                    <span class="leader-user-name"><?= esc($userName) ?></span>
                </div>
            </div>
        </header>

        <div class="leader-content">
            <?php if ($message = session()->getFlashdata('success')): ?>
                <div class="leader-alert"><?= esc($message) ?></div>
            <?php endif; ?>
            <?php if ($message = session()->getFlashdata('error')): ?>
                <div class="leader-alert error"><?= esc($message) ?></div>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </div>
        <footer class="leader-footer">© <?= date('Y') ?> Jurusan Teknologi Informasi · JTI Signature</footer>
    </main>
</div>
<script>
    (function () {
        const button = document.getElementById('notificationButton');
        const popup = document.getElementById('notificationPopup');
        if (!button || !popup) return;
        button.addEventListener('click', function () {
            const open = popup.classList.toggle('show');
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (event) {
            if (!popup.contains(event.target) && !button.contains(event.target)) {
                popup.classList.remove('show');
                button.setAttribute('aria-expanded', 'false');
            }
        });
    })();
</script>
<?= $this->include('partials/push_notifications_script') ?>
<?= $this->renderSection('scripts') ?>
<script>
(function () {
    var button = document.getElementById('themeToggle');
    if (! button) return;
    function syncThemeIcon() {
        var dark = document.documentElement.getAttribute('data-theme') === 'dark';
        var icon = button.querySelector('i');
        if (icon) icon.className = dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        button.setAttribute('title', dark ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode');
        button.setAttribute('aria-label', dark ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode');
    }
    syncThemeIcon();
    button.addEventListener('click', function () {
        var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('jti-theme', next); } catch (e) {}
        syncThemeIcon();
    });
})();
</script>
</body>
</html>
