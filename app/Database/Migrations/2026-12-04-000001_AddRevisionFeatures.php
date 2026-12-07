<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRevisionFeatures extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        /*
         * =====================================================
         * 1. MASTER KLASIFIKASI
         * =====================================================
         */
        if (! $this->db->tableExists('klasifikasi')) {
            $this->forge->addField([
                'id_klasifikasi' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'kode_klasifikasi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'nama_klasifikasi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                ],
                'keterangan' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id_klasifikasi', true);
            $this->forge->createTable('klasifikasi', true);

            $this->db->table('klasifikasi')->insertBatch([
                [
                    'kode_klasifikasi' => 'KLS-01',
                    'nama_klasifikasi' => 'Surat Pengantar Magang / PKL',
                    'keterangan'       => 'Permohonan tanda tangan surat pengantar atau dokumen magang/PKL.',
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'kode_klasifikasi' => 'KLS-02',
                    'nama_klasifikasi' => 'Persetujuan Skripsi / Tugas Akhir',
                    'keterangan'       => 'Pengajuan persetujuan judul, proposal, atau berkas skripsi/TA.',
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'kode_klasifikasi' => 'KLS-03',
                    'nama_klasifikasi' => 'Lembar Pengesahan Laporan',
                    'keterangan'       => 'Pengesahan laporan PKL, magang, atau tugas akhir.',
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'kode_klasifikasi' => 'KLS-04',
                    'nama_klasifikasi' => 'Peminjaman Alat / Ruang Laboratorium',
                    'keterangan'       => 'Permohonan persetujuan peminjaman fasilitas atau alat lab.',
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'kode_klasifikasi' => 'KLS-05',
                    'nama_klasifikasi' => 'Surat Keterangan / Rekomendasi',
                    'keterangan'       => 'Permohonan surat keterangan aktif, rekomendasi beasiswa, atau lomba.',
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'kode_klasifikasi' => 'KLS-99',
                    'nama_klasifikasi' => 'Lainnya',
                    'keterangan'       => 'Klasifikasi permohonan akademik lainnya.',
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
            ]);
        }

        /*
         * =====================================================
         * 2. KOLOM KLASIFIKASI & LOOP DI PERMOHONAN
         * =====================================================
         */
        if (! $this->db->fieldExists('id_klasifikasi', 'permohonan')) {
            $this->forge->addColumn('permohonan', [
                'id_klasifikasi' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'id_tujuan',
                ],
            ]);

            $this->db->query(
                'ALTER TABLE permohonan
                 ADD CONSTRAINT fk_permohonan_klasifikasi
                 FOREIGN KEY (id_klasifikasi)
                 REFERENCES klasifikasi(id_klasifikasi)
                 ON UPDATE CASCADE
                 ON DELETE SET NULL'
            );
        }

        if (! $this->db->fieldExists('loop_ke', 'permohonan')) {
            $this->forge->addColumn('permohonan', [
                'loop_ke' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 1,
                    'after'      => 'id_status',
                ],
            ]);
        }

        /*
         * =====================================================
         * 3. ROLE BARU: SEKJUR, KAJUR, KPS
         * =====================================================
         */
        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin', 'sekjur', 'kajur', 'kps')
            NOT NULL
        ");

        /*
         * =====================================================
         * 4. TABEL TRANSAKSI PERMOHONAN (HISTORY & LOOP)
         * =====================================================
         */
        if (! $this->db->tableExists('transaksi_permohonan')) {
            $this->forge->addField([
                'id_transaksi' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'id_permohonan' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                ],
                'id_user' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                ],
                'peran_aktor' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'sistem',
                ],
                'nama_aktor' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'loop_ke' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 1,
                ],
                'id_status_sebelumnya' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                ],
                'id_status_sesudahnya' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                ],
                'nama_status_sebelumnya' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                ],
                'nama_status_sesudahnya' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                ],
                'tahap' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'aksi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'catatan' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id_transaksi', true);
            $this->forge->addKey('id_permohonan');
            $this->forge->addKey('loop_ke');
            $this->forge->addForeignKey(
                'id_permohonan',
                'permohonan',
                'id_permohonan',
                'CASCADE',
                'CASCADE'
            );
            $this->forge->addForeignKey(
                'id_user',
                'users',
                'id_user',
                'SET NULL',
                'CASCADE'
            );

            $this->forge->createTable('transaksi_permohonan', true);

            // Backfill transaksi awal untuk permohonan yang sudah ada
            $this->db->query("
                INSERT INTO transaksi_permohonan (
                    id_permohonan,
                    id_user,
                    peran_aktor,
                    nama_aktor,
                    loop_ke,
                    id_status_sebelumnya,
                    id_status_sesudahnya,
                    nama_status_sebelumnya,
                    nama_status_sesudahnya,
                    tahap,
                    aksi,
                    catatan,
                    created_at
                )
                SELECT
                    p.id_permohonan,
                    p.id_user,
                    'mahasiswa',
                    u.nama_lengkap,
                    COALESCE(p.loop_ke, 1),
                    NULL,
                    p.id_status,
                    NULL,
                    s.nama_status,
                    'Pengajuan Awal',
                    'AJUKAN_PERMOHONAN',
                    p.keperluan,
                    COALESCE(p.tanggal_pengajuan, p.created_at, NOW())
                FROM permohonan p
                LEFT JOIN users u ON u.id_user = p.id_user
                LEFT JOIN status s ON s.id_status = p.id_status
            ");
        }

        /*
         * =====================================================
         * 5. TABEL KOMENTAR PERMOHONAN
         * =====================================================
         */
        if (! $this->db->tableExists('komentar_permohonan')) {
            $this->forge->addField([
                'id_komentar' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'id_permohonan' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                ],
                'id_user' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                ],
                'peran_pengirim' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'komentar' => [
                    'type' => 'TEXT',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id_komentar', true);
            $this->forge->addKey('id_permohonan');
            $this->forge->addForeignKey(
                'id_permohonan',
                'permohonan',
                'id_permohonan',
                'CASCADE',
                'CASCADE'
            );
            $this->forge->addForeignKey(
                'id_user',
                'users',
                'id_user',
                'CASCADE',
                'CASCADE'
            );

            $this->forge->createTable('komentar_permohonan', true);
        }

        /*
         * =====================================================
         * 6. TABEL RIWAYAT LAPORAN
         * =====================================================
         */
        if (! $this->db->tableExists('riwayat_laporan')) {
            $this->forge->addField([
                'id_riwayat_laporan' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'id_user' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                ],
                'judul_laporan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'tanggal_mulai' => [
                    'type' => 'DATE',
                ],
                'tanggal_akhir' => [
                    'type' => 'DATE',
                ],
                'id_klasifikasi' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'total_permohonan' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'total_transaksi' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'ringkasan_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id_riwayat_laporan', true);
            $this->forge->addForeignKey(
                'id_user',
                'users',
                'id_user',
                'SET NULL',
                'CASCADE'
            );
            $this->forge->addForeignKey(
                'id_klasifikasi',
                'klasifikasi',
                'id_klasifikasi',
                'SET NULL',
                'CASCADE'
            );

            $this->forge->createTable('riwayat_laporan', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('riwayat_laporan', true);
        $this->forge->dropTable('komentar_permohonan', true);
        $this->forge->dropTable('transaksi_permohonan', true);

        if ($this->db->fieldExists('id_klasifikasi', 'permohonan')) {
            try {
                $this->db->query('ALTER TABLE permohonan DROP FOREIGN KEY fk_permohonan_klasifikasi');
            } catch (\Throwable $e) {
            }
            $this->forge->dropColumn('permohonan', 'id_klasifikasi');
        }

        if ($this->db->fieldExists('loop_ke', 'permohonan')) {
            $this->forge->dropColumn('permohonan', 'loop_ke');
        }

        $this->forge->dropTable('klasifikasi', true);

        $this->db->query("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('mahasiswa', 'admin', 'super_admin')
            NOT NULL
        ");
    }
}
