<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SplitPimpinanPanelAndRenameKpsRoles extends Migration
{
    public function up()
    {
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'ksp1', 'ksp2', 'kps_sib', 'kps_ti')
            NOT NULL DEFAULT 'mahasiswa'
        ");

        $this->db->query("UPDATE users SET role = 'kps_sib' WHERE role = 'ksp1'");
        $this->db->query("UPDATE users SET role = 'kps_ti' WHERE role IN ('ksp2', 'kps')");

        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'kps_sib', 'kps_ti')
            NOT NULL DEFAULT 'mahasiswa'
        ");

        $this->db->query("
            UPDATE tujuan
            SET nama_tujuan = CASE
                WHEN LOWER(TRIM(nama_tujuan)) IN ('kajur', 'ketua jurusan teknologi informasi') THEN 'Kajur'
                WHEN LOWER(TRIM(nama_tujuan)) IN ('sekjur', 'sekretaris jurusan teknologi informasi') THEN 'Sekjur'
                WHEN LOWER(TRIM(nama_tujuan)) IN ('kps sib', 'ketua program studi (kps sib)', 'ketua program studi 2 (ksp 2 - sib)') THEN 'KPS SIB'
                WHEN LOWER(TRIM(nama_tujuan)) IN ('kps ti', 'ketua program studi (kps ti)', 'ketua program studi 1 (ksp 1 - ti)') THEN 'KPS TI'
                ELSE nama_tujuan
            END
            WHERE LOWER(TRIM(nama_tujuan)) IN (
                'kajur',
                'ketua jurusan teknologi informasi',
                'sekjur',
                'sekretaris jurusan teknologi informasi',
                'kps sib',
                'ketua program studi (kps sib)',
                'ketua program studi 2 (ksp 2 - sib)',
                'kps ti',
                'ketua program studi (kps ti)',
                'ketua program studi 1 (ksp 1 - ti)'
            )
        ");
    }

    public function down()
    {
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'ksp1', 'ksp2', 'kps_sib', 'kps_ti')
            NOT NULL DEFAULT 'mahasiswa'
        ");

        $this->db->query("UPDATE users SET role = 'ksp1' WHERE role = 'kps_sib'");
        $this->db->query("UPDATE users SET role = 'ksp2' WHERE role = 'kps_ti'");

        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'ksp1', 'ksp2')
            NOT NULL DEFAULT 'mahasiswa'
        ");

        $this->db->query("
            UPDATE tujuan
            SET nama_tujuan = CASE
                WHEN LOWER(TRIM(nama_tujuan)) = 'kajur' THEN 'Ketua Jurusan Teknologi Informasi'
                WHEN LOWER(TRIM(nama_tujuan)) = 'sekjur' THEN 'Sekretaris Jurusan Teknologi Informasi'
                WHEN LOWER(TRIM(nama_tujuan)) = 'kps sib' THEN 'Ketua Program Studi (KPS SIB)'
                WHEN LOWER(TRIM(nama_tujuan)) = 'kps ti' THEN 'Ketua Program Studi (KPS TI)'
                ELSE nama_tujuan
            END
            WHERE LOWER(TRIM(nama_tujuan)) IN ('kajur', 'sekjur', 'kps sib', 'kps ti')
        ");
    }
}
