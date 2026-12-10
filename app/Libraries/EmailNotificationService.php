<?php

namespace App\Libraries;

use Config\Email as EmailConfig;
use Config\Services;

class EmailNotificationService
{
    /**
     * Mengirim email notifikasi ketika mahasiswa mengajukan permohonan baru ke admin (Mbak Yuyun).
     */
    public function notifyAdminsNewPermohonan(
        int $idPermohonan,
        string $namaMahasiswa,
        string $nim,
        string $klasifikasi,
        string $tujuan,
        string $keperluan
    ): bool {
        $recipients = $this->getAdminEmails();
        if (empty($recipients)) {
            return false;
        }

        $kode = '#REQ-' . str_pad((string) $idPermohonan, 4, '0', STR_PAD_LEFT);
        $subject = '[JTI Signature] Permohonan Baru ' . $kode . ' - ' . $namaMahasiswa;
        $detailUrl = site_url('admin/permohonan/' . $idPermohonan);
        $emailContext = $this->getEmailContext($idPermohonan);

        $body = $this->renderHtml(
            'Permohonan Baru Masuk',
            'Halo Admin (Mbak Yuyun), ada permohonan tanda tangan baru yang diajukan oleh mahasiswa.',
            [
                'ID Permohonan' => $kode,
                'Mahasiswa'     => $namaMahasiswa . ($nim !== '' ? ' (NIM: ' . $nim . ')' : ''),
                'Klasifikasi'   => $klasifikasi !== '' ? $klasifikasi : '-',
                'Tujuan'        => $tujuan !== '' ? $tujuan : '-',
                'Keperluan'     => $keperluan !== '' ? $keperluan : '-',
            ],
            $detailUrl,
            'Periksa Permohonan',
            $emailContext['permohonan'],
            $emailContext['history']
        );

        return $this->send($recipients, $subject, $body);
    }

    /**
     * Mengirim email notifikasi aktivitas/komentar mahasiswa ke admin (Mbak Yuyun).
     */
    public function notifyAdminsActivity(
        int $idPermohonan,
        string $namaMahasiswa,
        string $judul,
        string $pesan
    ): bool {
        $recipients = $this->getAdminEmails();
        if (empty($recipients)) {
            return false;
        }

        $kode = '#REQ-' . str_pad((string) $idPermohonan, 4, '0', STR_PAD_LEFT);
        $subject = '[JTI Signature] ' . $judul . ' (' . $kode . ')';
        $detailUrl = site_url('admin/permohonan/' . $idPermohonan);
        $emailContext = $this->getEmailContext($idPermohonan);

        $body = $this->renderHtml(
            $judul,
            $pesan,
            [
                'ID Permohonan' => $kode,
                'Mahasiswa'     => $namaMahasiswa,
            ],
            $detailUrl,
            'Buka Detail Permohonan',
            $emailContext['permohonan'],
            $emailContext['history']
        );

        return $this->send($recipients, $subject, $body);
    }

    /**
     * Mengirim email notifikasi perubahan status / komentar ke mahasiswa.
     */
    public function notifyStudent(
        string $studentEmail,
        string $studentName,
        int $idPermohonan,
        string $judul,
        string $pesan
    ): bool {
        $email = trim($studentEmail);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $kode = '#REQ-' . str_pad((string) $idPermohonan, 4, '0', STR_PAD_LEFT);
        $subject = '[JTI Signature] ' . $judul . ' (' . $kode . ')';
        $detailUrl = site_url('mahasiswa/permohonan/' . $idPermohonan);
        $emailContext = $this->getEmailContext($idPermohonan, true);

        $body = $this->renderHtml(
            $judul,
            'Halo ' . $studentName . ', ' . $pesan,
            [
                'ID Permohonan' => $kode,
                'Pemohon'       => $studentName,
            ],
            $detailUrl,
            'Lihat Detail Permohonan',
            $emailContext['permohonan'],
            $emailContext['history']
        );

        return $this->send([$email], $subject, $body);
    }

    /**
     * Mengambil daftar email admin aktif dari database (+ fallback .env ADMIN_NOTIFICATION_EMAIL).
     */
    public function getAdminEmails(): array
    {
        $emails = [];

        $rows = db_connect()
            ->table('users')
            ->select('email')
            ->where('role', 'admin')
            ->where('id_status_akun', 1)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $addr = trim((string) ($row['email'] ?? ''));
            if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $addr;
            }
        }

        $extra = trim((string) env('ADMIN_NOTIFICATION_EMAIL', ''));
        if ($extra !== '') {
            foreach (explode(',', $extra) as $item) {
                $addr = trim($item);
                if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = $addr;
                }
            }
        }

        return array_values(array_unique($emails));
    }

    private function send(array $recipients, string $subject, string $htmlBody): bool
    {
        if (empty($recipients)) {
            return false;
        }

        $config = config(EmailConfig::class);

        // Jika SMTP belum dikonfigurasi, catat di log agar tidak memblokir alur aplikasi.
        if (
            $config->protocol === 'smtp'
            && (trim($config->SMTPHost) === '' || trim($config->SMTPUser) === '')
        ) {
            log_message(
                'info',
                'Email notification skipped (SMTP not configured): {subject} -> {to}',
                [
                    'subject' => $subject,
                    'to'      => implode(', ', $recipients),
                ]
            );

            return false;
        }

        if ($config->protocol === 'mail' && trim($config->fromEmail) === '') {
            log_message(
                'info',
                'Email notification skipped (fromEmail/SMTP not configured): {subject} -> {to}',
                [
                    'subject' => $subject,
                    'to'      => implode(', ', $recipients),
                ]
            );

            return false;
        }

        try {
            $email = Services::email($config, false);
            $email->clear(true);
            $email->setFrom(
                $config->fromEmail !== '' ? $config->fromEmail : $config->SMTPUser,
                $config->fromName !== '' ? $config->fromName : 'JTI Signature'
            );
            $email->setTo($recipients);
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($htmlBody);

            if (! $email->send(false)) {
                log_message('warning', 'Email send failed: {debug}', [
                    'debug' => $email->printDebugger(['headers']),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Email exception: {message}', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function renderHtml(
        string $title,
        string $message,
        array $meta,
        string $actionUrl,
        string $actionLabel,
        ?array $permohonan = null,
        array $history = []
    ): string {
        $requestCode = (string) ($meta['ID Permohonan'] ?? '-');
        $loop = max(1, (int) ($permohonan['loop_ke'] ?? 1));
        $statusName = trim((string) ($permohonan['nama_status'] ?? ''));
        $statusKey = strtoupper($statusName);
        $statusColors = match ($statusKey) {
            'DIAJUKAN' => ['#1d4ed8', '#eef4ff'],
            'DIPROSES' => ['#b45309', '#fff7e8'],
            'DITOLAK' => ['#b91c1c', '#fef2f2'],
            'SELESAI' => ['#047857', '#ecfdf5'],
            'DIAMBIL' => ['#4338ca', '#eef2ff'],
            'MENUNGGU VERIFIKASI PENGAMBILAN' => ['#475569', '#f1f5f9'],
            default => ['#475569', '#f1f5f9'],
        };
        $statusLabel = $statusName !== '' ? $statusName : 'Status tidak tersedia';
        $activeStep = match ($statusKey) {
            'DIAJUKAN' => 0,
            'DIPROSES', 'DITOLAK' => 1,
            'SELESAI' => 2,
            'DIAMBIL', 'MENUNGGU VERIFIKASI PENGAMBILAN' => 3,
            default => -1,
        };
        $stepLabels = ['Diajukan', 'Diproses', 'Selesai', 'Diambil'];
        $stepsHtml = '';
        foreach ($stepLabels as $index => $label) {
            $isRejectedStep = $statusKey === 'DITOLAK' && $index === $activeStep;
            $isComplete = $statusKey === 'DIAMBIL'
                || ($activeStep >= 0 && $index < $activeStep);
            $isActive = $statusKey !== 'DIAMBIL'
                && $activeStep >= 0
                && $index === $activeStep;
            $stepColor = $isRejectedStep
                ? '#dc2626'
                : ($isComplete ? '#059669' : ($isActive ? '#2563eb' : '#94a3b8'));
            $stepBackground = $isRejectedStep
                ? '#fef2f2'
                : ($isComplete ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f8fafc'));
            $stepText = $isRejectedStep || $isComplete || $isActive ? $stepColor : '#64748b';
            $stepsHtml .= '<td width="25%" align="center" valign="top" style="padding:8px 3px;">'
                . '<span style="display:inline-block;width:26px;height:26px;line-height:26px;border-radius:50%;background:' . $stepBackground . ';color:' . $stepColor . ';font-size:12px;font-weight:bold;">'
                . ($isComplete ? '&#10003;' : ($isRejectedStep ? '!' : (string) ($index + 1)))
                . '</span>'
                . '<div style="padding-top:6px;color:' . $stepText . ';font-size:11px;font-weight:bold;">' . esc($label) . '</div>'
                . '</td>';
        }

        $details = [
            'Nama Mahasiswa' => $permohonan['nama_lengkap'] ?? $meta['Mahasiswa'] ?? $meta['Pemohon'] ?? '-',
            'NIM'            => $permohonan['nim'] ?? '-',
            'Tujuan'         => $permohonan['nama_tujuan'] ?? $meta['Tujuan'] ?? '-',
            'Klasifikasi'    => $permohonan['nama_klasifikasi'] ?? $meta['Klasifikasi'] ?? '-',
            'Keperluan'      => $permohonan['keperluan'] ?? $meta['Keperluan'] ?? '-',
        ];
        $detailRows = '';
        foreach ($details as $label => $value) {
            $displayValue = trim((string) $value) !== '' ? (string) $value : '-';
            $detailRows .= '<tr>'
                . '<td width="35%" style="padding:9px 10px;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:12px;font-weight:bold;">' . esc($label) . '</td>'
                . '<td style="padding:9px 10px;border-bottom:1px solid #e2e8f0;color:#172033;font-size:12px;line-height:1.5;">' . nl2br(esc($displayValue)) . '</td>'
                . '</tr>';
        }

        $historyRows = '';
        foreach (array_slice($history, -8) as $transaction) {
            $createdAt = (string) ($transaction['created_at'] ?? '');
            $timestamp = $createdAt !== '' ? strtotime($createdAt) : false;
            $date = $timestamp !== false ? date('d M Y, H:i', $timestamp) : '-';
            $stage = trim((string) ($transaction['tahap'] ?? ''));
            $actor = trim((string) ($transaction['nama_aktor'] ?? ''));
            $role = trim((string) ($transaction['peran_aktor'] ?? ''));
            $actorLabel = $actor !== '' ? $actor : 'Sistem';
            if ($role !== '') {
                $actorLabel .= ' (' . $role . ')';
            }
            $changeFrom = trim((string) ($transaction['nama_status_sebelumnya'] ?? ''));
            $changeTo = trim((string) ($transaction['nama_status_sesudahnya'] ?? ''));
            $change = $changeFrom . ' -> ' . $changeTo;
            if ($changeFrom === '' && $changeTo === '') {
                $change = '-';
            } elseif ($changeFrom === '') {
                $change = 'Awal -> ' . $changeTo;
            }
            $note = trim((string) ($transaction['catatan'] ?? ''));
            $historyRows .= '<tr>'
                . '<td style="padding:8px;border-bottom:1px solid #e2e8f0;color:#475569;font-size:11px;white-space:nowrap;">' . esc($date) . '</td>'
                . '<td style="padding:8px;border-bottom:1px solid #e2e8f0;color:#172033;font-size:11px;line-height:1.5;">'
                . '<strong>' . esc($stage !== '' ? $stage : '-') . '</strong><br>' . esc($actorLabel)
                . '</td>'
                . '<td style="padding:8px;border-bottom:1px solid #e2e8f0;color:#334155;font-size:11px;line-height:1.5;">'
                . esc($change) . ($note !== '' ? '<br><span style="color:#64748b;">' . nl2br(esc($note)) . '</span>' : '')
                . '</td>'
                . '</tr>';
        }
        if ($historyRows === '') {
            $historyRows = '<tr><td colspan="3" style="padding:12px;color:#64748b;font-size:12px;">Belum ada riwayat transaksi.</td></tr>';
        }

        $loopHtml = $loop > 1
            ? '<span style="display:inline-block;margin-left:6px;padding:4px 8px;border-radius:999px;background:#eef2ff;color:#4338ca;font-size:11px;font-weight:bold;">Loop #' . $loop . '</span>'
            : '';

        return '<!DOCTYPE html><html lang="id"><body style="margin:0;padding:16px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#172033;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f1f5f9;"><tr><td align="center" style="padding:8px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px;background:#ffffff;border:1px solid #e2e8f0;">'
            . '<tr><td style="padding:24px;background:#142e52;color:#ffffff;">'
            . '<div style="font-size:11px;font-weight:bold;letter-spacing:1px;color:#dbeafe;">JTI SIGNATURE · LAYANAN AKADEMIK</div>'
            . '<div style="padding-top:8px;font-size:21px;line-height:1.35;font-weight:bold;">' . esc($title) . '</div>'
            . '<div style="padding-top:12px;"><span style="display:inline-block;padding:6px 9px;border-radius:6px;background:#ffffff;color:#142e52;font-size:12px;font-weight:bold;">' . esc($requestCode) . '</span>'
            . $loopHtml
            . '<span style="display:inline-block;margin-left:6px;padding:6px 9px;border-radius:6px;background:' . $statusColors[1] . ';color:' . $statusColors[0] . ';font-size:11px;font-weight:bold;">' . esc($statusLabel) . '</span></div>'
            . '</td></tr>'
            . '<tr><td style="padding:22px 24px;">'
            . '<div style="margin-bottom:10px;color:#142e52;font-size:14px;font-weight:bold;">Progress Permohonan</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>' . $stepsHtml . '</tr></table>'
            . ($statusKey === 'DITOLAK' ? '<div style="margin:8px 0 18px;padding:9px 11px;background:#fef2f2;border-left:3px solid #dc2626;color:#991b1b;font-size:12px;"><strong>Status Ditolak.</strong> Silakan periksa catatan pada riwayat permohonan.</div>' : '<div style="height:14px;"></div>')
            . '<div style="margin-bottom:9px;color:#142e52;font-size:14px;font-weight:bold;">Ringkasan Detail Permohonan</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e2e8f0;">' . $detailRows . '</table>'
            . '<div style="margin:20px 0 8px;color:#142e52;font-size:14px;font-weight:bold;">Pesan Terbaru</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;color:#334155;font-size:12px;line-height:1.6;">' . nl2br(esc($message)) . '</td></tr></table>'
            . '<div style="margin:20px 0 8px;color:#142e52;font-size:14px;font-weight:bold;">Riwayat Informasi yang Sudah Dilakukan</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e2e8f0;border-collapse:collapse;">'
            . '<tr style="background:#f8fafc;"><th align="left" style="padding:8px;color:#64748b;font-size:10px;">WAKTU</th><th align="left" style="padding:8px;color:#64748b;font-size:10px;">TAHAP &amp; AKTOR</th><th align="left" style="padding:8px;color:#64748b;font-size:10px;">PERUBAHAN &amp; CATATAN</th></tr>'
            . $historyRows
            . '</table>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:22px auto 4px;"><tr><td align="center" style="border-radius:6px;background:#2563eb;">'
            . '<a href="' . esc($actionUrl) . '" style="display:inline-block;padding:12px 20px;color:#ffffff;text-decoration:none;font-size:13px;font-weight:bold;">' . esc($actionLabel) . '</a>'
            . '</td></tr></table>'
            . '</td></tr>'
            . '<tr><td style="padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;color:#94a3b8;font-size:10px;line-height:1.5;">Email ini dikirim otomatis oleh Sistem Layanan Tanda Tangan Jurusan Teknologi Informasi.</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /**
     * Load current request details and its activity history for an email.
     */
    private function getEmailContext(int $idPermohonan, bool $forStudent = false): array
    {
        $permohonan = db_connect()
            ->table('permohonan')
            ->select(
                'permohonan.*,
                 users.nama_lengkap,
                 users.nim,
                 tujuan.nama_tujuan,
                 klasifikasi.nama_klasifikasi,
                 status.nama_status'
            )
            ->join('users', 'users.id_user = permohonan.id_user')
            ->join('tujuan', 'tujuan.id_tujuan = permohonan.id_tujuan')
            ->join('klasifikasi', 'klasifikasi.id_klasifikasi = permohonan.id_klasifikasi', 'left')
            ->join('status', 'status.id_status = permohonan.id_status')
            ->where('permohonan.id_permohonan', $idPermohonan)
            ->get()
            ->getRowArray();

        $history = (new TransaksiService())->getHistory($idPermohonan);

        if ($forStudent) {
            $history = array_values(array_filter($history, static function (array $transaction): bool {
                $role = (string) ($transaction['peran_aktor'] ?? '');
                $stage = (string) ($transaction['tahap'] ?? '');

                return ! in_array($role, ['kajur', 'sekjur', 'kps_sib', 'kps_ti'], true)
                    && strpos($stage, 'Catatan Internal Pimpinan') !== 0;
            }));
        }

        return [
            'permohonan' => $permohonan ?: null,
            'history'    => $history,
        ];
    }
}
