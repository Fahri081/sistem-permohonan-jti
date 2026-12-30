<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);


/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

// Tampilkan halaman login
$routes->get(
    'login',
    'Auth::login'
);

// Proses login
$routes->post(
    'login',
    'Auth::attempt'
);

// Tampilkan halaman register lokal
$routes->get(
    'register',
    'Auth::register'
);

// Proses register lokal
$routes->post(
    'register',
    'Auth::processRegister'
);

// Form melengkapi register Google
$routes->get(
    'register/google',
    'Auth::googleRegister'
);

// Proses melengkapi register Google
$routes->post(
    'register/google',
    'Auth::processGoogleRegister'
);

// Logout
$routes->post(
    'logout',
    'Auth::logout'
);

// Login / register dengan akun Google / Polinema
$routes->get(
    'login/google',
    'Auth::google'
);

$routes->get(
    'auth/google/callback',
    'Auth::googleCallback'
);


/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
|
| Setelah login, Auth akan mengarahkan user
| ke dashboard berdasarkan role masing-masing.
|
*/

$routes->get(
    '/',
    'Auth::login'
);


/*
|--------------------------------------------------------------------------
| MAHASISWA
|--------------------------------------------------------------------------
*/

$routes->group(
    'mahasiswa',
    ['filter' => 'role:mahasiswa'],
    static function (RouteCollection $routes) {

        // Dashboard Mahasiswa
        $routes->get(
            '/',
            'Mahasiswa::index'
        );

        // Permohonan Saya
        $routes->get(
            'permohonan',
            'Mahasiswa::permohonan'
        );

        // Form Ajukan Permohonan Baru
        $routes->get(
            'permohonan/create',
            'Mahasiswa::create'
        );

        // Simpan Permohonan Baru
        $routes->post(
            'permohonan',
            'Mahasiswa::store'
        );

        // Detail Permohonan
        $routes->get(
            'permohonan/(:num)',
            'Mahasiswa::show/$1'
        );

        // Foto bukti privat: hanya pemilik permohonan yang dapat melihat.
        $routes->get(
            'permohonan/(:num)/bukti-fisik/(:segment)',
            'PrivateEvidence::mahasiswaBuktiFisik/$1/$2'
        );

        $routes->get(
            'permohonan/(:num)/bukti-pengambilan/(:segment)',
            'PrivateEvidence::mahasiswaBuktiPengambilan/$1/$2'
        );

        // Konfirmasi pengambilan + upload bukti pengambilan
        $routes->post(
            'permohonan/(:num)/pengambilan',
            'Mahasiswa::submitBuktiPengambilan/$1'
        );

        // Ubah / Perbaiki Bukti Fisik
        $routes->post(
            'permohonan/(:num)/bukti-fisik',
            'Mahasiswa::updateBuktiFisik/$1'
        );

        // Ajukan ulang permohonan yang ditolak
        $routes->post(
            'permohonan/(:num)/reupload',
            'Mahasiswa::reupload/$1'
        );

        // Kirim komentar / pesan ke admin
        $routes->post(
            'permohonan/(:num)/komentar',
            'Mahasiswa::postKomentar/$1'
        );

        // Profil Mahasiswa
        $routes->get(
            'profil',
            'Mahasiswa::profil'
        );

        // Update Profil Mahasiswa
        $routes->post(
            'profil',
            'Mahasiswa::updateProfil'
        );

        // Update Foto Profil Mahasiswa
        $routes->post(
            'profil/foto',
            'Mahasiswa::updateFotoProfil'
        );

        // Pengaturan Akun
        $routes->get(
            'pengaturan',
            'Mahasiswa::pengaturan'
        );

        // Update Password
        $routes->post(
            'pengaturan/password',
            'Mahasiswa::updatePassword'
        );
    }
);


/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/

$routes->group(
    'admin',
    ['filter' => 'role:admin,super_admin'],
    static function (RouteCollection $routes) {

        // Dashboard Administrator
        $routes->get(
            '/',
            'Admin::index'
        );

        // Semua Permohonan
        $routes->get(
            'permohonan',
            'Admin::all'
        );

        // Detail Permohonan
        $routes->get(
            'permohonan/(:num)',
            'Admin::show/$1'
        );

        // Foto bukti privat: admin dan super admin.
        $routes->get(
            'permohonan/(:num)/bukti-fisik/(:segment)',
            'PrivateEvidence::adminBuktiFisik/$1/$2'
        );

        $routes->get(
            'permohonan/(:num)/bukti-pengambilan/(:segment)',
            'PrivateEvidence::adminBuktiPengambilan/$1/$2'
        );

        // Komentar permohonan
        $routes->post(
            'permohonan/(:num)/komentar',
            'Admin::postKomentar/$1'
        );

        // Update Status Permohonan (hanya admin & super_admin)
        $routes->post(
            'permohonan/(:num)/status',
            'Admin::updateStatus/$1',
            ['filter' => 'role:admin,super_admin']
        );

        // Update Klasifikasi Permohonan (hanya admin & super_admin)
        $routes->post(
            'permohonan/(:num)/klasifikasi',
            'Admin::updateKlasifikasiPermohonan/$1',
            ['filter' => 'role:admin,super_admin']
        );

        // Verifikasi bukti pengambilan mahasiswa (hanya admin & super_admin)
        $routes->post(
            'permohonan/(:num)/verifikasi-pengambilan',
            'Admin::verifikasiPengambilan/$1',
            ['filter' => 'role:admin,super_admin']
        );

        // Laporan & History
        $routes->get(
            'laporan',
            'Admin::laporan'
        );

        $routes->post(
            'laporan/simpan',
            'Admin::simpanLaporan',
            ['filter' => 'role:admin,super_admin']
        );

        $routes->get(
            'laporan/riwayat/(:num)',
            'Admin::laporanDetail/$1'
        );

        /*
         * =====================================================
         * MASTER KLASIFIKASI - ADMIN & SUPER ADMIN
         * =====================================================
         */
        $routes->get(
            'klasifikasi',
            'Admin::klasifikasi',
            ['filter' => 'role:admin,super_admin']
        );

        $routes->post(
            'klasifikasi',
            'Admin::storeKlasifikasi',
            ['filter' => 'role:admin,super_admin']
        );

        $routes->post(
            'klasifikasi/(:num)/update',
            'Admin::updateKlasifikasi/$1',
            ['filter' => 'role:admin,super_admin']
        );

        $routes->post(
            'klasifikasi/(:num)/toggle',
            'Admin::toggleKlasifikasi/$1',
            ['filter' => 'role:admin,super_admin']
        );

        /*
         * =====================================================
         * MANAGE USER - KHUSUS SUPER ADMIN
         * =====================================================
         */
        $routes->get(
            'users',
            'Admin::users',
            ['filter' => 'role:super_admin']
        );

        $routes->post(
            'users',
            'Admin::storeUser',
            ['filter' => 'role:super_admin']
        );

        $routes->get(
            'users/(:num)',
            'Admin::userDetail/$1',
            ['filter' => 'role:super_admin']
        );

        $routes->get(
            'users/(:num)/edit',
            'Admin::editUser/$1',
            ['filter' => 'role:super_admin']
        );

        $routes->post(
            'users/(:num)/update',
            'Admin::updateUser/$1',
            ['filter' => 'role:super_admin']
        );

        $routes->post(
            'users/(:num)/delete',
            'Admin::deleteUser/$1',
            ['filter' => 'role:super_admin']
        );
    }
);

/*
|--------------------------------------------------------------------------
| PIMPINAN
|--------------------------------------------------------------------------
*/

$routes->group(
    'pimpinan',
    ['filter' => 'role:sekjur,kajur,kps_sib,kps_ti'],
    static function (RouteCollection $routes) {
        $routes->get('/', 'Pimpinan::index');
        $routes->get('permohonan', 'Pimpinan::index');
        $routes->get('permohonan/(:num)', 'Pimpinan::show/$1');
        $routes->post('permohonan/(:num)/komentar', 'Pimpinan::postKomentar/$1');
        $routes->get('permohonan/(:num)/bukti-fisik/(:segment)', 'PrivateEvidence::pimpinanBuktiFisik/$1/$2');
        $routes->get('permohonan/(:num)/bukti-pengambilan/(:segment)', 'PrivateEvidence::pimpinanBuktiPengambilan/$1/$2');
    }
);

/*
|--------------------------------------------------------------------------
| NOTIFICATIONS
|--------------------------------------------------------------------------
*/

// Daftar notifikasi — semua pengguna aktif yang sudah login
$routes->get(
    'notifications',
    'Notification::index',
    ['filter' => 'role:mahasiswa,admin,super_admin,sekjur,kajur,kps_sib,kps_ti']
);

// Polling push notifikasi secara live
$routes->get(
    'notifications/poll',
    'Notification::poll',
    ['filter' => 'role:mahasiswa,admin,super_admin,sekjur,kajur,kps_sib,kps_ti']
);

// Tandai satu notifikasi sudah dibaca (POST + CSRF)
$routes->post(
    'notifications/read/(:num)',
    'Notification::read/$1',
    ['filter' => 'role:mahasiswa,admin,super_admin,sekjur,kajur,kps_sib,kps_ti']
);

// Tandai semua notifikasi sudah dibaca (POST + CSRF)
$routes->post(
    'notifications/read-all',
    'Notification::readAll',
    ['filter' => 'role:mahasiswa,admin,super_admin,sekjur,kajur,kps_sib,kps_ti']
);
