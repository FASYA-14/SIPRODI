<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

define('REMEMBER_COOKIE_NAME', 'siprodi_remember');
define('REMEMBER_SECRET', hash('sha256', DB_NAME . '|siprodi_auth_key_2026|' . __DIR__));

function isAuthHttps(): bool
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id_pengguna']);
}

function fetchUserSessionPayload(PDO $pdo, int $idPengguna): ?array
{
    $stmt = $pdo->prepare("
        SELECT u.id_pengguna, u.username, u.nim, u.nidn,
               COALESCE(aa.nama_tampilan, m.nama, d.nama, u.username) AS nama_lengkap,
               COALESCE(aa.email, m.email, d.email, CONCAT(u.username, '@gmail.com')) AS email,
               COALESCE(aa.is_active, 1) AS is_active,
               aa.email_verified_at
        FROM pengguna u
        LEFT JOIN akun_auth aa ON u.id_pengguna = aa.id_pengguna
        LEFT JOIN mahasiswa m ON u.nim = m.nim
        LEFT JOIN dosen d ON u.nidn = d.nidn
        WHERE u.id_pengguna = ?
        LIMIT 1
    ");
    $stmt->execute([$idPengguna]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }

    $stmtRoles = $pdo->prepare("
        SELECT pr.nama_peran
        FROM pengguna_peran pp
        JOIN peran pr ON pp.id_peran = pr.id_peran
        WHERE pp.id_pengguna = ?
        ORDER BY pr.id_peran ASC
    ");
    $stmtRoles->execute([$user['id_pengguna']]);
    $roles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN) ?: ['Pengguna'];

    return [
        'id_pengguna' => (int) $user['id_pengguna'],
        'username' => $user['username'],
        'nama_lengkap' => $user['nama_lengkap'],
        'email' => $user['email'],
        'nim' => $user['nim'],
        'nidn' => $user['nidn'],
        'is_active' => (int) $user['is_active'],
        'email_verified' => !empty($user['email_verified_at']),
        'roles' => $roles,
        'active_role' => $roles[0],
        'auth_provider' => 'password',
    ];
}

function restoreRememberedUser(PDO $pdo): void
{
    if (isLoggedIn() || empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
        return;
    }
    $raw = (string) $_COOKIE[REMEMBER_COOKIE_NAME];
    $parts = explode('.', $raw, 2);
    if (count($parts) !== 2) {
        return;
    }
    [$payloadB64, $sig] = $parts;
    $expectedSig = hash_hmac('sha256', $payloadB64, REMEMBER_SECRET);
    if (!hash_equals($expectedSig, $sig)) {
        return;
    }
    $data = json_decode(base64_decode($payloadB64, true) ?: '', true);
    if (!is_array($data) || empty($data['uid']) || ($data['exp'] ?? 0) < time()) {
        return;
    }
    $sessionUser = fetchUserSessionPayload($pdo, (int) $data['uid']);
    if ($sessionUser && (int) ($sessionUser['is_active'] ?? 1) === 1) {
        session_regenerate_id(true);
        $_SESSION['user'] = $sessionUser;
    }
}

if ($pdo instanceof PDO && $dbError === null) {
    restoreRememberedUser($pdo);
}

function requireLogin(): void
{
    global $dbError;
    if ($dbError !== null) {
        header('Location: ' . appUrl('setup.php'));
        exit;
    }
    if (!isLoggedIn()) {
        header('Location: ' . appUrl('login.php'));
        exit;
    }
}

function userRoleNames(): array
{
    return $_SESSION['user']['roles'] ?? [];
}

function primaryRole(): string
{
    return $_SESSION['user']['active_role'] ?? 'Pengguna';
}

function hasRole(string|array $roles): bool
{
    $allowed = is_array($roles) ? $roles : [$roles];
    $userRoles = userRoleNames();
    foreach ($allowed as $r) {
        if (in_array($r, $userRoles, true)) {
            return true;
        }
    }
    return false;
}

function isAdminUser(): bool
{
    return hasRole(['Administrator', 'Pengelola Prodi']);
}

function isStaffUser(): bool
{
    return hasRole(['Administrator', 'Pengelola Prodi', 'Dosen', 'Validator']);
}

function requireAdmin(): void
{
    requireLogin();
    if (!isAdminUser()) {
        http_response_code(403);
        setFlash('danger', 'Akses ditolak. Halaman ini khusus untuk Administrator / Pengelola Prodi.');
        redirect('index.php');
    }
}

function requireStaff(): void
{
    requireLogin();
    if (!isStaffUser()) {
        http_response_code(403);
        setFlash('danger', 'Akses ditolak. Anda tidak memiliki kewenangan pada modul ini.');
        redirect('index.php');
    }
}

function attemptLogin(PDO $pdo, string $identifier, string $password, bool $remember = false): string
{
    $stmt = $pdo->prepare("
        SELECT u.id_pengguna, u.username, u.password, COALESCE(aa.is_active, 1) AS is_active
        FROM pengguna u
        LEFT JOIN akun_auth aa ON u.id_pengguna = aa.id_pengguna
        LEFT JOIN mahasiswa m ON u.nim = m.nim
        LEFT JOIN dosen d ON u.nidn = d.nidn
        WHERE u.username = :u OR LOWER(aa.email) = LOWER(:e0) OR LOWER(m.email) = LOWER(:e1) OR LOWER(d.email) = LOWER(:e2)
        LIMIT 1
    ");
    $stmt->execute(['u' => $identifier, 'e0' => $identifier, 'e1' => $identifier, 'e2' => $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        return 'INVALID';
    }

    if ((int) $user['is_active'] !== 1) {
        return 'DISABLED';
    }

    $stored = (string) $user['password'];
    $isHashed = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2');
    $valid = $isHashed ? password_verify($password, $stored) : hash_equals($stored, $password);

    if (!$valid) {
        return 'INVALID';
    }

    // Pastikan password plaintext warisan langsung di-upgrade ke bcrypt
    if (!$isHashed) {
        $pdo->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?")
            ->execute([password_hash($password, PASSWORD_BCRYPT), $user['id_pengguna']]);
    }

    $payload = fetchUserSessionPayload($pdo, (int) $user['id_pengguna']);
    if (!$payload) {
        return 'INVALID';
    }

    $pdo->prepare("UPDATE akun_auth SET last_login_at = NOW() WHERE id_pengguna = ?")->execute([$payload['id_pengguna']]);

    session_regenerate_id(true);
    $_SESSION['user'] = $payload;

    logActivity($pdo, $payload['id_pengguna'], $payload['nama_lengkap'], $payload['active_role'], 'Login Sistem', 'Masuk menggunakan email/username');

    if ($remember) {
        $exp = time() + (7 * 86400);
        $b64 = base64_encode(json_encode(['uid' => $payload['id_pengguna'], 'exp' => $exp]));
        $sig = hash_hmac('sha256', $b64, REMEMBER_SECRET);
        $secure = isAuthHttps();
        setcookie(REMEMBER_COOKIE_NAME, $b64 . '.' . $sig, [
            'expires' => $exp,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        setcookie('siprodi_last_username', $payload['email'], [
            'expires' => $exp,
            'path' => '/',
            'secure' => $secure,
            'samesite' => 'Lax',
        ]);
    } else {
        setcookie(REMEMBER_COOKIE_NAME, '', ['expires' => time() - 3600, 'path' => '/']);
    }

    return 'OK';
}

function logoutUser(): void
{
    global $pdo;
    $u = currentUser();
    if ($pdo instanceof PDO && $u) {
        logActivity($pdo, (int) ($u['id_pengguna'] ?? 0), (string) ($u['nama_lengkap'] ?? 'User'), (string) ($u['active_role'] ?? 'Pengguna'), 'Logout Sistem', 'Keluar dari sesi SIPRODI');
    }
    unset($_SESSION['user']);
    setcookie(REMEMBER_COOKIE_NAME, '', ['expires' => time() - 3600, 'path' => '/']);
    session_regenerate_id(true);
}
