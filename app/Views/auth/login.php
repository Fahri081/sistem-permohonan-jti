<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - JTI Signature</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/jti-auth.css') ?>">
</head>
<body>
    <main class="auth-card">
        <div class="auth-brand">
            <div class="auth-mark">JTI</div>
            <div>
                <strong>JTI Signature</strong>
                <span>Layanan Tanda Tangan JTI</span>
            </div>
        </div>

        <h1 class="auth-title">Masuk ke Sistem</h1>
        <p class="auth-sub">Gunakan NIM atau email dan password akun Anda.</p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= esc(session()->getFlashdata('error')) ?></div>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <div><?= esc(session()->getFlashdata('success')) ?></div>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('login') ?>" method="post">
            <?= csrf_field() ?>

            <div class="field">
                <label class="field-label" for="email">NIM / Email</label>
                <div class="field-box">
                    <i class="fa-regular fa-user field-icon"></i>
                    <input type="text" id="email" name="email" placeholder="Masukkan NIM atau email" autocomplete="username" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label" for="password">Password</label>
                <div class="field-box">
                    <i class="fa-solid fa-lock field-icon"></i>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                    <button type="button" class="password-button" onclick="togglePassword()" aria-label="Tampilkan password">
                        <i id="passwordIcon" class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-arrow-right-to-bracket"></i>
                <span>Masuk</span>
            </button>
        </form>

        <div class="auth-divider">atau</div>

        <a href="<?= site_url('login/google') ?>" class="btn-google">
            <i class="fa-brands fa-google"></i>
            <span>Masuk dengan Akun Polinema</span>
        </a>

        <div class="auth-foot">
            Belum punya akun? <a href="<?= site_url('register') ?>">Daftar sekarang</a>
        </div>
    </main>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('passwordIcon');
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
