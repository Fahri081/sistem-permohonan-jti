<?php

namespace App\Libraries;

use App\Models\TransaksiPermohonanModel;

class TransaksiService
{
    protected TransaksiPermohonanModel $transaksiModel;

    public function __construct()
    {
        $this->transaksiModel = new TransaksiPermohonanModel();
    }

    /**
     * Mencatat transaksi perubahan status / aktivitas ke tabel transaksi_permohonan.
     */
    public function record(array $payload): bool
    {
        $statusNames = $this->statusMap();

        $fromId = isset($payload['id_status_sebelumnya']) && $payload['id_status_sebelumnya'] !== null
            ? (int) $payload['id_status_sebelumnya']
            : null;
        $toId = isset($payload['id_status_sesudahnya']) && $payload['id_status_sesudahnya'] !== null
            ? (int) $payload['id_status_sesudahnya']
            : null;

        $row = [
            'id_permohonan'          => (int) ($payload['id_permohonan'] ?? 0),
            'id_user'                => isset($payload['id_user']) ? (int) $payload['id_user'] : null,
            'peran_aktor'            => (string) ($payload['peran_aktor'] ?? 'sistem'),
            'nama_aktor'             => (string) ($payload['nama_aktor'] ?? 'Sistem'),
            'loop_ke'                => max(1, (int) ($payload['loop_ke'] ?? 1)),
            'id_status_sebelumnya'   => $fromId,
            'id_status_sesudahnya'   => $toId,
            'nama_status_sebelumnya' => $payload['nama_status_sebelumnya'] ?? ($fromId ? ($statusNames[$fromId] ?? null) : null),
            'nama_status_sesudahnya' => $payload['nama_status_sesudahnya'] ?? ($toId ? ($statusNames[$toId] ?? null) : null),
            'tahap'                  => (string) ($payload['tahap'] ?? 'Proses'),
            'aksi'                   => (string) ($payload['aksi'] ?? 'UPDATE'),
            'catatan'                => isset($payload['catatan']) && trim((string) $payload['catatan']) !== ''
                ? trim((string) $payload['catatan'])
                : null,
            'created_at'             => $payload['created_at'] ?? date('Y-m-d H:i:s'),
        ];

        return $this->transaksiModel->insert($row) !== false;
    }

    /**
     * Mengambil seluruh riwayat transaksi untuk satu permohonan.
     */
    public function getHistory(int $idPermohonan): array
    {
        return $this->transaksiModel
            ->where('id_permohonan', $idPermohonan)
            ->orderBy('id_transaksi', 'ASC')
            ->findAll();
    }

    /**
     * Mengelompokkan transaksi permohonan berdasarkan putaran (loop_ke).
     */
    public function getLoops(int $idPermohonan): array
    {
        $rows = $this->getHistory($idPermohonan);
        $loops = [];

        foreach ($rows as $row) {
            $loopNo = max(1, (int) ($row['loop_ke'] ?? 1));

            if (! isset($loops[$loopNo])) {
                $loops[$loopNo] = [
                    'loop_ke'          => $loopNo,
                    'mulai'            => $row['created_at'] ?? null,
                    'selesai'          => $row['created_at'] ?? null,
                    'jumlah_transaksi' => 0,
                    'status_awal'      => $row['nama_status_sesudahnya'] ?? $row['nama_status_sebelumnya'] ?? '-',
                    'status_akhir'     => $row['nama_status_sesudahnya'] ?? '-',
                    'tahap_terakhir'   => $row['tahap'] ?? '-',
                    'aktor_terakhir'   => $row['nama_aktor'] ?? '-',
                    'catatan_terakhir' => $row['catatan'] ?? null,
                    'items'            => [],
                ];
            }

            $loops[$loopNo]['selesai'] = $row['created_at'] ?? $loops[$loopNo]['selesai'];
            $loops[$loopNo]['jumlah_transaksi']++;
            if (! empty($row['nama_status_sesudahnya'])) {
                $loops[$loopNo]['status_akhir'] = $row['nama_status_sesudahnya'];
            }
            $loops[$loopNo]['tahap_terakhir'] = $row['tahap'] ?? $loops[$loopNo]['tahap_terakhir'];
            $loops[$loopNo]['aktor_terakhir'] = $row['nama_aktor'] ?? $loops[$loopNo]['aktor_terakhir'];
            if (! empty($row['catatan'])) {
                $loops[$loopNo]['catatan_terakhir'] = $row['catatan'];
            }
            $loops[$loopNo]['items'][] = $row;
        }

        ksort($loops);

        return array_values($loops);
    }

    private function statusMap(): array
    {
        $rows = db_connect()
            ->table('status')
            ->select('id_status, nama_status')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id_status']] = (string) $row['nama_status'];
        }

        return $map;
    }
}
