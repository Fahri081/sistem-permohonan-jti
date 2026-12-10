<?php
$pushUserId = (int) (session('id_user') ?? 0);
$pushLatestId = 0;
if (! empty($notifications) && is_array($notifications)) {
    $pushLatestId = (int) ($notifications[0]['id_notifikasi'] ?? 0);
}
?>
<style>
    .jti-push-toast-stack {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 9998;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: 360px;
        width: calc(100vw - 32px);
        pointer-events: none;
    }

    .jti-push-toast {
        pointer-events: auto;
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 13px 15px;
        border-radius: 14px;
        background: #0f172a;
        border: 1px solid rgba(148, 163, 184, 0.14);
        box-shadow: 0 18px 42px rgba(20, 46, 82, .18);
        animation: jtiToastSlideIn .22s ease-out;
    }

    .jti-push-toast-icon {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        border-radius: 10px;
        background: rgba(59, 130, 246, 0.16);
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .jti-push-toast-body {
        min-width: 0;
        flex: 1;
    }

    .jti-push-toast-body strong {
        display: block;
        color: #f1f5f9;
        font-size: 12px;
        font-weight: 800;
        margin-bottom: 3px;
    }

    .jti-push-toast-body p {
        margin: 0;
        color: #cbd5e1;
        font-size: 11px;
        line-height: 1.45;
    }

    .jti-push-toast-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 7px;
    }

    .jti-push-toast-link {
        color: #2563eb;
        font-size: 11px;
        font-weight: 800;
        text-decoration: none;
    }

    .jti-push-toast-close {
        border: 0;
        background: transparent;
        color: #94a3b8;
        font-size: 16px;
        line-height: 1;
        cursor: pointer;
    }

    .jti-push-enable-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 16px;
        background: #16223b;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        font-size: 10.5px;
        color: #cbd5e1;
    }

    .jti-push-enable-btn {
        border: 1px solid rgba(148, 163, 184, 0.14);
        background: rgba(59, 130, 246, 0.16);
        color: #60a5fa;
        border-radius: 7px;
        padding: 4px 9px;
        font-size: 10px;
        font-weight: 800;
        cursor: pointer;
        white-space: nowrap;
    }

    @keyframes jtiToastSlideIn {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: translateY(0); }
    }
</style>

<div id="jtiPushToastStack" class="jti-push-toast-stack" aria-live="polite"></div>

<script>
(function () {
    const userId = <?= $pushUserId ?>;
    if (!userId) return;

    let lastSeenId = <?= $pushLatestId ?>;
    const pollUrl = <?= json_encode(site_url('notifications/poll')) ?>;
    const readBaseUrl = <?= json_encode(site_url('notifications/read')) ?>;
    const toastStack = document.getElementById('jtiPushToastStack');
    const notifBtn = document.getElementById('notificationButton');
    const notifPopup = document.getElementById('notificationPopup') || document.getElementById('notificationPanel');

    // Tambahkan tombol aktifkan Browser Push Notification di dalam popup notifikasi
    if (notifPopup && 'Notification' in window && Notification.permission === 'default') {
        const head = notifPopup.querySelector('.notification-head');
        if (head && !notifPopup.querySelector('.jti-push-enable-bar')) {
            const bar = document.createElement('div');
            bar.className = 'jti-push-enable-bar';
            bar.innerHTML = '<span>Aktifkan push notifikasi browser?</span><button type="button" class="jti-push-enable-btn">Aktifkan</button>';
            head.insertAdjacentElement('afterend', bar);

            bar.querySelector('button').addEventListener('click', function () {
                Notification.requestPermission().then(function (perm) {
                    if (perm === 'granted') {
                        bar.remove();
                        new Notification('JTI Signature', {
                            body: 'Push notifikasi aktif. Anda akan menerima pemberitahuan secara real-time.'
                        });
                    } else if (perm === 'denied') {
                        bar.remove();
                    }
                });
            });
        }
    }

    function updateBadge(count) {
        if (!notifBtn) return;
        let badge = notifBtn.querySelector('.notification-badge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'notification-badge';
                notifBtn.appendChild(badge);
            }
            badge.textContent = count > 99 ? '99+' : String(count);
        } else if (badge) {
            badge.remove();
        }
    }

    function showPushToast(item) {
        if (!toastStack || !item) return;

        const toast = document.createElement('div');
        toast.className = 'jti-push-toast';

        const title = item.judul || 'Notifikasi Baru';
        const message = item.pesan || '';
        const idNotif = item.id_notifikasi || 0;

        const icon = document.createElement('div');
        icon.className = 'jti-push-toast-icon';
        icon.innerHTML = '&#128276;';

        const body = document.createElement('div');
        body.className = 'jti-push-toast-body';

        const strong = document.createElement('strong');
        strong.textContent = title;
        const p = document.createElement('p');
        p.textContent = message;

        body.appendChild(strong);
        body.appendChild(p);

        if (idNotif) {
            const actions = document.createElement('div');
            actions.className = 'jti-push-toast-actions';
            const form = document.createElement('form');
            form.method = 'post';
            form.action = readBaseUrl + '/' + idNotif;
            form.style.margin = '0';

            const csrfInput = document.querySelector('input[name="<?= csrf_token() ?>"]');
            if (csrfInput) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = csrfInput.name;
                hidden.value = csrfInput.value;
                form.appendChild(hidden);
            }

            const btn = document.createElement('button');
            btn.type = 'submit';
            btn.className = 'jti-push-toast-link';
            btn.style.border = '0';
            btn.style.padding = '0';
            btn.style.background = 'transparent';
            btn.style.cursor = 'pointer';
            btn.textContent = 'Buka detail →';
            form.appendChild(btn);
            actions.appendChild(form);
            body.appendChild(actions);
        }

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'jti-push-toast-close';
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function () {
            toast.remove();
        });

        toast.appendChild(icon);
        toast.appendChild(body);
        toast.appendChild(closeBtn);
        toastStack.appendChild(toast);

        setTimeout(function () {
            if (toast.parentNode) toast.remove();
        }, 9000);

        if ('Notification' in window && Notification.permission === 'granted') {
            try {
                const browserNotif = new Notification(title, { body: message });
                browserNotif.onclick = function () {
                    window.focus();
                    if (item.link) {
                        window.location.href = <?= json_encode(rtrim(site_url(), '/') . '/') ?> + String(item.link).replace(/^\/+/, '');
                    }
                };
            } catch (e) {
                // Abaikan jika browser membatasi Notification constructor
            }
        }
    }

    function pollNotifications() {
        if (document.hidden) return;
        fetch(pollUrl + '?after_id=' + encodeURIComponent(lastSeenId), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
        .then(function (res) {
            if (!res.ok) return null;
            return res.json();
        })
        .then(function (data) {
            if (!data || !data.authenticated) return;
            updateBadge(Number(data.unreadCount || 0));

            if (Array.isArray(data.newItems) && data.newItems.length > 0) {
                data.newItems.slice().reverse().forEach(function (item) {
                    showPushToast(item);
                });
            }

            if (data.latestId && Number(data.latestId) > lastSeenId) {
                lastSeenId = Number(data.latestId);
            }
        })
        .catch(function () {
            // Abaikan error jaringan sementara
        });
    }

    setInterval(pollNotifications, 9000);
})();
</script>
