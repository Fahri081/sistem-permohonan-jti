<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - JTI Signature</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/jti-auth.css') ?>">
</head>
<body>
    <main class="auth-card wide">
        <div class="auth-brand">
            <div class="auth-mark">JTI</div>
            <div>
                <strong>JTI Signature</strong>
                <span>Pendaftaran Akun Mahasiswa</span>
            </div>
        </div>

        <h1 class="auth-title">Buat Akun Mahasiswa</h1>
        <p class="auth-sub">Lengkapi data di bawah ini untuk mendaftar.</p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= esc(session()->getFlashdata('error')) ?></div>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('errors')): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <strong>Periksa kembali data:</strong>
                    <ul class="error-list">
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('register') ?>" method="post">
            <?= csrf_field() ?>

            <div class="field">
                <label class="field-label" for="nama_lengkap">Nama Lengkap</label>
                <div class="field-box">
                    <i class="fa-regular fa-user field-icon"></i>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= esc(old('nama_lengkap')) ?>" placeholder="Nama lengkap" autocomplete="name" required>
                </div>
            </div>

            <div class="field-grid">
                <div class="field">
                    <label class="field-label" for="nim">NIM</label>
                    <div class="field-box">
                        <i class="fa-solid fa-id-card field-icon"></i>
                        <input type="text" id="nim" name="nim" value="<?= esc(old('nim')) ?>" placeholder="NIM" autocomplete="off" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="no_hp">Nomor HP</label>
                    <div class="field-box">
                        <i class="fa-solid fa-phone field-icon"></i>
                        <input type="tel" id="no_hp" name="no_hp" value="<?= esc(old('no_hp')) ?>" placeholder="0812..." autocomplete="tel" maxlength="15" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>
                </div>
            </div>

            <div class="field">
                <label class="field-label" for="email">Email</label>
                <div class="field-box">
                    <i class="fa-regular fa-envelope field-icon"></i>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" placeholder="Email aktif" autocomplete="email" required>
                </div>
            </div>

            <div class="field-grid">
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <div class="field-box">
                        <i class="fa-solid fa-lock field-icon"></i>
                        <input type="password" id="password" name="password" placeholder="Min. 6 karakter" autocomplete="new-password" required>
                        <button type="button" class="password-button" onclick="togglePassword('password','passwordIcon')" aria-label="Tampilkan password">
                            <i id="passwordIcon" class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="konfirmasi_password">Konfirmasi</label>
                    <div class="field-box">
                        <i class="fa-solid fa-lock field-icon"></i>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi password" autocomplete="new-password" required>
                        <button type="button" class="password-button" onclick="togglePassword('konfirmasi_password','confirmIcon')" aria-label="Tampilkan password">
                            <i id="confirmIcon" class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-user-plus"></i>
                <span>Buat Akun</span>
            </button>
        </form>

        <div class="auth-divider">atau</div>

        <a href="<?= site_url('login/google?mode=register') ?>" class="btn-google">
            <i class="fa-brands fa-google"></i>
            <span>Daftar dengan Akun Polinema</span>
        </a>

        <div class="auth-foot">
            Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk sekarang</a>
        </div>
    </main>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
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
