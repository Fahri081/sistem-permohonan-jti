<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi Akun Google - JTI Signature</title>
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
                <span>Pendaftaran Akun Polinema</span>
            </div>
        </div>

        <h1 class="auth-title">Lengkapi Data Akun</h1>
        <p class="auth-sub">Akun Google terverifikasi. Lengkapi NIM dan password Anda.</p>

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

        <form action="<?= site_url('register/google') ?>" method="post">
            <?= csrf_field() ?>

            <div class="field">
                <label class="field-label">Nama Lengkap</label>
                <div class="field-box">
                    <i class="fa-regular fa-user field-icon"></i>
                    <input type="text" value="<?= esc($googleRegistration['nama'] ?? '') ?>" readonly>
                </div>
            </div>

            <div class="field">
                <label class="field-label">Email</label>
                <div class="field-box">
                    <i class="fa-regular fa-envelope field-icon"></i>
                    <input type="email" value="<?= esc($googleRegistration['email'] ?? '') ?>" readonly>
                </div>
            </div>

            <div class="field-grid">
                <div class="field">
                    <label class="field-label" for="nim">NIM</label>
                    <div class="field-box">
                        <i class="fa-solid fa-id-card field-icon"></i>
                        <input type="text" id="nim" name="nim" value="<?= esc(old('nim')) ?>" placeholder="Masukkan NIM" maxlength="20" inputmode="numeric" pattern="[0-9]*" autocomplete="off" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="no_hp">Nomor HP</label>
                    <div class="field-box">
                        <i class="fa-solid fa-phone field-icon"></i>
                        <input type="tel" id="no_hp" name="no_hp" value="<?= esc(old('no_hp')) ?>" placeholder="0812..." maxlength="15" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>
                </div>
            </div>

            <div class="field-grid">
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <div class="field-box">
                        <i class="fa-solid fa-lock field-icon"></i>
                        <input type="password" id="password" name="password" placeholder="Min. 6 karakter" autocomplete="new-password" required>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="konfirmasi_password">Konfirmasi</label>
                    <div class="field-box">
                        <i class="fa-solid fa-lock field-icon"></i>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi password" autocomplete="new-password" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-user-plus"></i>
                <span>Buat Akun &amp; Masuk</span>
            </button>
        </form>

        <div class="auth-foot">
            <a href="<?= site_url('login') ?>">&larr; Kembali ke halaman login</a>
        </div>
    </main>
</body>
</html>
