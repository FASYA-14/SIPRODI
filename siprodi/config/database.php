<?php
declare(strict_types=1);

/**
 * SIPRODI Database Configuration (PDO MySQL)
 * Siap hosting: membaca config/database.local.php atau environment variables,
 * lalu fallback aman untuk lingkungan lokal Laragon.
 */

$localDbFile = __DIR__ . '/database.local.php';
$localDb = is_file($localDbFile) ? (require $localDbFile) : [];
if (!is_array($localDb)) {
    $localDb = [];
}

define('DB_HOST', (string) ($localDb['host'] ?? getenv('SIPRODI_DB_HOST') ?: '127.0.0.1'));
define('DB_PORT', (string) ($localDb['port'] ?? getenv('SIPRODI_DB_PORT') ?: '3306'));
define('DB_NAME', (string) ($localDb['name'] ?? getenv('SIPRODI_DB_NAME') ?: 'siprodi'));
define('DB_USER', (string) ($localDb['user'] ?? getenv('SIPRODI_DB_USER') ?: 'siprodi_user'));
define('DB_PASS', (string) ($localDb['pass'] ?? (getenv('SIPRODI_DB_PASS') !== false ? getenv('SIPRODI_DB_PASS') : 'Siprodi#2026!')));

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $GLOBALS['siprodi_db_active_user'] = DB_USER;
        return $pdo;
    } catch (PDOException $primaryEx) {
        if (DB_USER === 'siprodi_user' && in_array(DB_HOST, ['127.0.0.1', 'localhost'], true)) {
            try {
                $pdo = new PDO($dsn, 'root', '', $options);
                $GLOBALS['siprodi_db_active_user'] = 'root (fallback lokal)';
                return $pdo;
            } catch (PDOException $fallbackEx) {
                throw $fallbackEx;
            }
        }
        throw $primaryEx;
    }
}

$dbError = null;
$pdo = null;

try {
    $pdo = getDbConnection();
} catch (PDOException $e) {
    $dbError = $e->getMessage();
}
