<?php
declare(strict_types=1);

/**
 * Konfigurasi Google OAuth 2.0 (Google Cloud Console) untuk Login Akun Email Biasa / Gmail.
 * Siap hosting (mendukung HTTPS reverse proxy & custom domain).
 */

$localGoogleConfig = __DIR__ . '/google_oauth.local.php';
$googleLocal = is_file($localGoogleConfig) ? (require $localGoogleConfig) : [];
if (!is_array($googleLocal)) {
    $googleLocal = [];
}

define('GOOGLE_CLIENT_ID', (string) ($googleLocal['client_id'] ?? getenv('GOOGLE_CLIENT_ID') ?: ''));
define('GOOGLE_CLIENT_SECRET', (string) ($googleLocal['client_secret'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: ''));

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function getGoogleRedirectUri(): string
{
    global $googleLocal;
    if (!empty($googleLocal['redirect_uri'])) {
        return (string) $googleLocal['redirect_uri'];
    }
    $envUri = getenv('GOOGLE_REDIRECT_URI');
    if (!empty($envUri)) {
        return (string) $envUri;
    }
    $scheme = isHttpsRequest() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $callbackPath = function_exists('appUrl') ? appUrl('google_callback.php') : '/siprodi/google_callback.php';
    return $scheme . '://' . $host . $callbackPath;
}

function isGoogleOAuthConfigured(): bool
{
    return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

function getGoogleAuthUrl(string $state): string
{
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => getGoogleRedirectUri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'online',
        'prompt' => 'select_account',
        'state' => $state,
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

function googleHttpRequest(string $url, ?array $postFields = null, array $headers = []): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi PHP cURL belum aktif.');
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    if ($postFields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $body = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException('Gagal menghubungi Google OAuth: ' . $err);
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Respons Google OAuth tidak valid (HTTP ' . $status . ').');
    }
    if ($status >= 400) {
        $msg = $decoded['error_description'] ?? $decoded['error'] ?? ('HTTP ' . $status);
        throw new RuntimeException('Google OAuth Error: ' . (is_string($msg) ? $msg : json_encode($msg)));
    }
    return $decoded;
}

function exchangeGoogleCode(string $code): array
{
    return googleHttpRequest('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => getGoogleRedirectUri(),
        'grant_type' => 'authorization_code',
    ]);
}

function fetchGoogleUserInfo(string $accessToken): array
{
    return googleHttpRequest(
        'https://openidconnect.googleapis.com/v1/userinfo',
        null,
        ['Authorization: Bearer ' . $accessToken]
    );
}
