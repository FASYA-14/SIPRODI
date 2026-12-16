<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/google_oauth.php';

if ($dbError !== null) {
    redirect('setup.php');
}

if (isLoggedIn()) {
    redirect('index.php');
}

if (!isGoogleOAuthConfigured()) {
    setFlash('warning', 'Google OAuth Client ID & Secret belum dikonfigurasi. Ikuti panduan Google Cloud Console di bawah.');
    redirect('login.php?google_setup=1');
}

$state = bin2hex(random_bytes(24));
$_SESSION['google_oauth_state'] = $state;

header('Location: ' . getGoogleAuthUrl($state));
exit;
