<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <script>(function(){try{var t=localStorage.getItem('jti-theme');document.documentElement.setAttribute('data-theme',(t==='light'||t==='dark')?t:'dark');}catch(e){document.documentElement.setAttribute('data-theme','dark');}}())</script>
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
    <button type="button" class="auth-theme-toggle theme-toggle" id="themeToggle" title="Ganti tema" aria-label="Ganti antara dark mode dan light mode"><i class="fa-solid fa-moon"></i></button>
    <main class="auth-card wide">
        <div class="auth-brand">
            <div class="auth-mark">JTI</div>
            <div>
                <strong>JTI Signature</strong>
                <span>Pendaftaran Akun Mahasiswa</span>
            </div>
        </div>

        <h1 class="auth-title">Buat Akun Mahasiswa</h1>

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
            <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" style="flex-shrink:0;">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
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
<script>
(function(){var b=document.getElementById('themeToggle');if(!b)return;function s(){var d=document.documentElement.getAttribute('data-theme')==='dark';var i=b.querySelector('i');if(i)i.className=d?'fa-solid fa-sun':'fa-solid fa-moon';b.title=d?'Beralih ke Light Mode':'Beralih ke Dark Mode';b.setAttribute('aria-label',b.title);}s();b.addEventListener('click',function(){var n=document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark';document.documentElement.setAttribute('data-theme',n);try{localStorage.setItem('jti-theme',n);}catch(e){}s();});})();
</script>
</body>
</html>
