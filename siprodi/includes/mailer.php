<?php
declare(strict_types=1);

/**
 * Native PHP SMTP Email Client (STARTTLS / SSL) tanpa dependensi eksternal.
 * Konfigurasi tersimpan di config/smtp.local.php (tidak tertulis di repo publik).
 */

function getSmtpConfig(): array
{
    $localFile = __DIR__ . '/../config/smtp.local.php';
    $local = is_file($localFile) ? (require $localFile) : [];
    if (!is_array($local)) {
        $local = [];
    }
    return [
        'enabled' => (bool) ($local['enabled'] ?? false),
        'host' => (string) ($local['host'] ?? getenv('SIPRODI_SMTP_HOST') ?: ''),
        'port' => (int) ($local['port'] ?? getenv('SIPRODI_SMTP_PORT') ?: 587),
        'encryption' => (string) ($local['encryption'] ?? 'tls'),
        'username' => (string) ($local['username'] ?? getenv('SIPRODI_SMTP_USER') ?: ''),
        'password' => (string) ($local['password'] ?? getenv('SIPRODI_SMTP_PASS') ?: ''),
        'from_email' => (string) ($local['from_email'] ?? getenv('SIPRODI_SMTP_FROM') ?: ''),
        'from_name' => (string) ($local['from_name'] ?? 'SIPRODI Akademik'),
        'admin_notify_email' => (string) ($local['admin_notify_email'] ?? ''),
    ];
}

function smtpReadResponse($fp): string
{
    $data = '';
    while ($line = fgets($fp, 515)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtpCommand($fp, string $cmd, array $expectedCodes): void
{
    fwrite($fp, $cmd . "\r\n");
    $resp = smtpReadResponse($fp);
    $code = (int) substr($resp, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException("SMTP Error ({$cmd}): " . trim($resp));
    }
}

function sendSmtpEmail(string $toEmail, string $subject, string $htmlBody): array
{
    $cfg = getSmtpConfig();
    if (!$cfg['enabled'] || $cfg['host'] === '' || $cfg['username'] === '') {
        return ['ok' => false, 'error' => 'SMTP belum diaktifkan di Pengaturan.'];
    }
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Alamat email tujuan tidak valid.'];
    }

    $prefix = $cfg['encryption'] === 'ssl' ? 'ssl://' : '';
    $fp = @stream_socket_client(
        $prefix . $cfg['host'] . ':' . $cfg['port'],
        $errno,
        $errstr,
        12,
        STREAM_CLIENT_CONNECT
    );
    if (!$fp) {
        return ['ok' => false, 'error' => "Koneksi SMTP gagal: {$errstr} ({$errno})"];
    }

    stream_set_timeout($fp, 12);

    try {
        $greeting = smtpReadResponse($fp);
        if ((int) substr($greeting, 0, 3) !== 220) {
            throw new RuntimeException('Greeting SMTP tidak valid: ' . trim($greeting));
        }

        $serverHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
        smtpCommand($fp, "EHLO {$serverHost}", [250]);

        if ($cfg['encryption'] === 'tls') {
            smtpCommand($fp, 'STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Gagal mengaktifkan enkripsi STARTTLS.');
            }
            smtpCommand($fp, "EHLO {$serverHost}", [250]);
        }

        smtpCommand($fp, 'AUTH LOGIN', [334]);
        smtpCommand($fp, base64_encode($cfg['username']), [334]);
        smtpCommand($fp, base64_encode($cfg['password']), [235]);

        $fromEmail = $cfg['from_email'] ?: $cfg['username'];
        smtpCommand($fp, "MAIL FROM:<{$fromEmail}>", [250]);
        smtpCommand($fp, "RCPT TO:<{$toEmail}>", [250, 251]);
        smtpCommand($fp, 'DATA', [354]);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            "From: {$cfg['from_name']} <{$fromEmail}>",
            "To: <{$toEmail}>",
            "Subject: {$encodedSubject}",
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
        smtpCommand($fp, $message, [250]);
        smtpCommand($fp, 'QUIT', [221]);
        fclose($fp);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $ex) {
        @fclose($fp);
        return ['ok' => false, 'error' => $ex->getMessage()];
    }
}

function sendSiprodiEmailTemplate(string $toEmail, string $subject, string $title, string $bodyHtml, ?string $ctaUrl = null, ?string $ctaLabel = null): array
{
    $ctaBlock = '';
    if ($ctaUrl && $ctaLabel) {
        $safeUrl = htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8');
        $safeLabel = htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8');
        $ctaBlock = "<p style=\"margin:24px 0;\"><a href=\"{$safeUrl}\" style=\"background:#244B9B;color:#ffffff;padding:11px 20px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;\">{$safeLabel}</a></p>";
    }
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $html = "
    <div style=\"font-family:Inter,Arial,sans-serif;background:#F3F6FC;padding:28px;\">
      <div style=\"max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #E5EAF2;border-radius:12px;padding:28px;\">
        <div style=\"font-size:13px;font-weight:700;color:#244B9B;letter-spacing:0.04em;margin-bottom:8px;\">SIPRODI · SISTEM INFORMASI PROGRAM STUDI</div>
        <h2 style=\"margin:0 0 14px;color:#172033;font-size:20px;\">{$safeTitle}</h2>
        <div style=\"color:#475569;font-size:14px;line-height:1.6;\">{$bodyHtml}</div>
        {$ctaBlock}
        <hr style=\"border:none;border-top:1px solid #E5EAF2;margin:22px 0;\">
        <div style=\"font-size:12px;color:#718096;\">Email ini dikirim otomatis oleh sistem SIPRODI.</div>
      </div>
    </div>";

    return sendSmtpEmail($toEmail, $subject, $html);
}
