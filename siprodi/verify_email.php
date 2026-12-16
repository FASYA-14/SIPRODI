<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($dbError !== null || !($pdo instanceof PDO)) {
    redirect('setup.php');
}

$token = trim((string) ($_GET['token'] ?? ''));
if ($token === '') {
    setFlash('danger', 'Token verifikasi email tidak ditemukan.');
    redirect('login.php');
}

$st = $pdo->prepare("SELECT id_pengguna, email, nama_tampilan FROM akun_auth WHERE verification_token = ? LIMIT 1");
$st->execute([$token]);
$row = $st->fetch();

if (!$row) {
    setFlash('warning', 'Tautan verifikasi tidak valid atau email sudah terverifikasi sebelumnya.');
    redirect(isLoggedIn() ? 'index.php' : 'login.php');
}

$pdo->prepare("UPDATE akun_auth SET email_verified_at = NOW(), verification_token = NULL WHERE id_pengguna = ?")
    ->execute([$row['id_pengguna']]);

if (isLoggedIn() && (int) ($_SESSION['user']['id_pengguna'] ?? 0) === (int) $row['id_pengguna']) {
    $_SESSION['user']['email_verified'] = true;
}

logActivity($pdo, (int) $row['id_pengguna'], (string) ($row['nama_tampilan'] ?? $row['email']), 'Pengguna', 'Verifikasi Email', 'Email ' . $row['email'] . ' berhasil diverifikasi');
setFlash('success', 'Email (' . $row['email'] . ') berhasil diverifikasi.');
redirect(isLoggedIn() ? 'index.php' : 'login.php');
