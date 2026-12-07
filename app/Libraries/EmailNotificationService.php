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
            'Periksa Permohonan'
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

        $body = $this->renderHtml(
            $judul,
            $pesan,
            [
                'ID Permohonan' => $kode,
                'Mahasiswa'     => $namaMahasiswa,
            ],
            $detailUrl,
            'Buka Detail Permohonan'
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

        $body = $this->renderHtml(
            $judul,
            'Halo ' . $studentName . ', ' . $pesan,
            [
                'ID Permohonan' => $kode,
                'Pemohon'       => $studentName,
            ],
            $detailUrl,
            'Lihat Detail Permohonan'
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
        string $actionLabel
    ): string {
        $rowsHtml = '';
        foreach ($meta as $label => $value) {
            $rowsHtml .= '<tr>'
                . '<td style="padding:8px 12px;border-bottom:1px solid #eef2f7;color:#64748b;font-size:13px;font-weight:600;width:150px;">' . esc($label) . '</td>'
                . '<td style="padding:8px 12px;border-bottom:1px solid #eef2f7;color:#172033;font-size:13px;">' . esc((string) $value) . '</td>'
                . '</tr>';
        }

        return '<!DOCTYPE html><html lang="id"><body style="margin:0;padding:24px;background:#f4f7fc;font-family:Arial,Helvetica,sans-serif;color:#172033;">'
            . '<div style="max-width:580px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">'
            . '<div style="background:linear-gradient(135deg,#142e52,#2563eb);color:#ffffff;padding:22px 24px;">'
            . '<div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;opacity:.85;">JTI Signature • Academic Services</div>'
            . '<h2 style="margin:6px 0 0;font-size:20px;line-height:1.3;">' . esc($title) . '</h2>'
            . '</div>'
            . '<div style="padding:24px;">'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">' . nl2br(esc($message)) . '</p>'
            . '<table style="width:100%;border-collapse:collapse;border:1px solid #eef2f7;border-radius:10px;margin-bottom:20px;">'
            . $rowsHtml
            . '</table>'
            . '<a href="' . esc($actionUrl) . '" style="display:inline-block;padding:11px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:700;">'
            . esc($actionLabel)
            . '</a>'
            . '</div>'
            . '<div style="padding:14px 24px;background:#f8fafc;border-top:1px solid #eef2f7;font-size:11px;color:#94a3b8;">'
            . 'Email ini dikirim otomatis oleh Sistem Layanan Tanda Tangan Jurusan Teknologi Informasi.'
            . '</div>'
            . '</div>'
            . '</body></html>';
    }
}
