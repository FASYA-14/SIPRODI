<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/google_oauth.php';

if ($dbError !== null || !($pdo instanceof PDO)) {
    redirect('setup.php');
}

if (isset($_GET['error'])) {
    setFlash('warning', 'Autentikasi Google dibatalkan atau ditolak.');
    redirect('login.php');
}

$state = (string) ($_GET['state'] ?? '');
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
unset($_SESSION['google_oauth_state']);

if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
    setFlash('danger', 'Parameter state OAuth tidak valid. Silakan coba masuk kembali.');
    redirect('login.php');
}

$code = trim((string) ($_GET['code'] ?? ''));
if ($code === '') {
    setFlash('danger', 'Kode otorisasi Google tidak ditemukan.');
    redirect('login.php');
}

try {
    $tokenData = exchangeGoogleCode($code);
    $accessToken = (string) ($tokenData['access_token'] ?? '');
    if ($accessToken === '') {
        throw new RuntimeException('Access token Google tidak diterima.');
    }

    $profile = fetchGoogleUserInfo($accessToken);
    $email = strtolower(trim((string) ($profile['email'] ?? '')));
    $verified = (bool) ($profile['email_verified'] ?? false);
    $googleName = trim((string) ($profile['name'] ?? ''));

    if (!$verified || $email === '') {
        throw new RuntimeException('Email Google belum terverifikasi.');
    }

    $localPart = preg_replace('/[^a-zA-Z0-9._-]/', '', explode('@', $email)[0]) ?: 'user';

    // Cari akun berdasarkan email di akun_auth, mahasiswa, dosen, atau username
    $st = $pdo->prepare("
        SELECT u.id_pengguna, COALESCE(aa.is_active, 1) AS is_active
        FROM pengguna u
        LEFT JOIN akun_auth aa ON u.id_pengguna = aa.id_pengguna
        LEFT JOIN mahasiswa m ON u.nim = m.nim
        LEFT JOIN dosen d ON u.nidn = d.nidn
        WHERE LOWER(aa.email) = ? OR LOWER(m.email) = ? OR LOWER(d.email) = ? OR LOWER(u.username) = ?
        LIMIT 1
    ");
    $st->execute([$email, $email, $email, $localPart]);
    $userRow = $st->fetch();

    if ($userRow && (int) $userRow['is_active'] !== 1) {
        throw new RuntimeException('Akun Anda sedang dinonaktifkan oleh Administrator.');
    }

    if (!$userRow) {
        $stMhs = $pdo->prepare("SELECT nim, nama FROM mahasiswa WHERE LOWER(email) = ? LIMIT 1");
        $stMhs->execute([$email]);
        $mhs = $stMhs->fetch();

        $stDsn = !$mhs ? $pdo->prepare("SELECT nidn, nama FROM dosen WHERE LOWER(email) = ? LIMIT 1") : null;
        $dsn = null;
        if ($stDsn) {
            $stDsn->execute([$email]);
            $dsn = $stDsn->fetch();
        }

        $candidate = substr($localPart, 0, 40);
        $suffix = 1;
        while (true) {
            $chk = $pdo->prepare("SELECT 1 FROM pengguna WHERE username = ? LIMIT 1");
            $chk->execute([$candidate]);
            if (!$chk->fetchColumn()) {
                break;
            }
            $candidate = substr($localPart, 0, 34) . '_' . $suffix++;
        }

        $randHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
        $displayName = $mhs['nama'] ?? ($dsn['nama'] ?? ($googleName ?: $candidate));

        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO pengguna (username, password, nim, nidn) VALUES (?, ?, ?, ?)")
            ->execute([$candidate, $randHash, $mhs['nim'] ?? null, $dsn['nidn'] ?? null]);
        $newUid = (int) $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO akun_auth (id_pengguna, email, nama_tampilan, email_verified_at, is_active) VALUES (?, ?, ?, NOW(), 1)")
            ->execute([$newUid, $email, $displayName]);

        $roleId = $dsn ? 3 : 2;
        $pdo->prepare("INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$newUid, $roleId]);
        $pdo->prepare("INSERT IGNORE INTO relasi_pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$newUid, $roleId]);
        $pdo->commit();

        $userRow = ['id_pengguna' => $newUid];

        pushNotification(
            $pdo,
            null,
            'Administrator',
            'Registrasi Google Baru',
            "{$displayName} ({$email}) masuk via Google OAuth.",
            'pages/pengaturan.php',
            'info'
        );
        logActivity($pdo, $newUid, $displayName, $dsn ? 'Dosen' : 'Mahasiswa', 'Registrasi via Google', "Email: {$email}");
    } else {
        $pdo->prepare("UPDATE akun_auth SET email_verified_at = COALESCE(email_verified_at, NOW()), last_login_at = NOW() WHERE id_pengguna = ?")
            ->execute([$userRow['id_pengguna']]);
    }

    $sessionPayload = fetchUserSessionPayload($pdo, (int) $userRow['id_pengguna']);
    if (!$sessionPayload) {
        throw new RuntimeException('Gagal memuat profil pengguna.');
    }
    $sessionPayload['email'] = $email;
    $sessionPayload['auth_provider'] = 'google';
    $sessionPayload['avatar_url'] = (string) ($profile['picture'] ?? '');

    session_regenerate_id(true);
    $_SESSION['user'] = $sessionPayload;

    logActivity($pdo, $sessionPayload['id_pengguna'], $sessionPayload['nama_lengkap'], $sessionPayload['active_role'], 'Login Google SSO', "Masuk dengan {$email}");
    setFlash('success', 'Berhasil masuk dengan Google (' . $email . ').');
    redirect('index.php');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', $ex->getMessage());
    redirect('login.php');
}
