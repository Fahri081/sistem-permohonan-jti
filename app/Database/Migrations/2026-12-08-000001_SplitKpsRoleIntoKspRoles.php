<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SplitKpsRoleIntoKspRoles extends Migration
{
    public function up()
    {
        // 1. Perluas ENUM dulu agar ksp1, ksp2, dan kps sama-sama valid sementara
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'kps', 'ksp1', 'ksp2')
            NOT NULL DEFAULT 'mahasiswa'
        ");

        // 2. Migrasikan akun lama ber-role 'kps' ke 'ksp1'
        $this->db->query("UPDATE users SET role = 'ksp1' WHERE role = 'kps'");

        // 3. Hapus 'kps' dari daftar ENUM
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'ksp1', 'ksp2')
            NOT NULL DEFAULT 'mahasiswa'
        ");
    }

    public function down()
    {
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'ksp1', 'ksp2', 'kps')
            NOT NULL DEFAULT 'mahasiswa'
        ");
        $this->db->query("UPDATE users SET role = 'kps' WHERE role IN ('ksp1', 'ksp2')");
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'kps')
            NOT NULL DEFAULT 'mahasiswa'
        ");
    }
}
