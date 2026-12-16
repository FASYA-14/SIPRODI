<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$setupMessage = null;
$setupError = null;
$isReady = ($dbError === null && $pdo instanceof PDO);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install_db'])) {
    verifyCsrf();
    $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
    $port = trim((string) ($_POST['db_port'] ?? '3306'));
    $rootUser = trim((string) ($_POST['root_user'] ?? 'root'));
    $rootPass = (string) ($_POST['root_pass'] ?? '');

    try {
        $adminPdo = new PDO(
            "mysql:host={$host};port={$port};charset=utf8mb4",
            $rootUser,
            $rootPass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
            ]
        );

        $sqlFile = __DIR__ . '/database/siprodi.sql';
        if (!is_file($sqlFile)) {
            throw new RuntimeException('Berkas database/siprodi.sql tidak ditemukan.');
        }

        $rawSql = file_get_contents($sqlFile);
        if ($rawSql === false) {
            throw new RuntimeException('Gagal membaca database/siprodi.sql.');
        }

        // Jalankan statement dengan dukungan DELIMITER $$ untuk trigger & stored procedure
        $lines = preg_split('/\R/', $rawSql);
        $delimiter = ';';
        $buffer = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
                $delimiter = $m[1];
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with(rtrim($buffer), $delimiter)) {
                $statement = substr(rtrim($buffer), 0, -strlen($delimiter));
                if (trim($statement) !== '') {
                    $adminPdo->exec($statement);
                }
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $adminPdo->exec($buffer);
        }

        // Jalankan tabel pendukung autentikasi & alur pengajuan
        $extSql = __DIR__ . '/database/siprodi_extensions.sql';
        if (is_file($extSql)) {
            $extRaw = file_get_contents($extSql);
            if ($extRaw !== false) {
                foreach (explode(';', $extRaw) as $stmt) {
                    $stTrim = trim($stmt);
                    if ($stTrim !== '' && !str_starts_with($stTrim, '--') && stripos($stTrim, 'USE ') !== 0) {
                        $adminPdo->exec($stTrim);
                    }
                }
            }
        }

        // Buat user MySQL khusus (non-root) sesuai spesifikasi proposal
        $userSql = __DIR__ . '/database/create_user.sql';
        if (is_file($userSql)) {
            $userRaw = file_get_contents($userSql);
            if ($userRaw !== false) {
                foreach (explode(';', $userRaw) as $stmt) {
                    if (trim($stmt) !== '' && !str_starts_with(trim($stmt), '--')) {
                        $adminPdo->exec($stmt);
                    }
                }
            }
        }

        $setupMessage = 'Database siprodi (39 tabel, view, trigger, stored procedure, data contoh) dan user MySQL khusus berhasil diinstal.';
        $isReady = true;
    } catch (Throwable $ex) {
        $setupError = 'Gagal menginstal database: ' . $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inisialisasi Database — SIPRODI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(appUrl('assets/css/siprodi.css?v=20261216')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="enterprise-card p-4" style="max-width:560px;width:100%;">
    <div class="d-flex align-items-center gap-3 mb-3">
      <img src="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>" alt="Logo SIPRODI" width="48" height="48" class="brand-logo-img" style="width:48px;height:48px;">
      <div>
        <h1 class="h5 fw-bold mb-0">Konfigurasi Basis Data SIPRODI</h1>
        <p class="text-secondary mb-0" style="font-size:13px;">MySQL 8.0 · 39 Tabel · User Khusus Non-Root</p>
      </div>
    </div>

    <?php if ($setupMessage): ?>
      <div class="alert alert-success" style="font-size:13.5px;">
        <?= e($setupMessage) ?>
      </div>
      <a href="<?= e(appUrl('login.php')) ?>" class="btn btn-siprodi-primary w-100 justify-content-center">
        Lanjutkan ke Halaman Login
      </a>
    <?php elseif ($isReady): ?>
      <div class="alert alert-success" style="font-size:13.5px;">
        Koneksi database <code>siprodi</code> sudah aktif dan siap digunakan.
      </div>
      <a href="<?= e(appUrl('login.php')) ?>" class="btn btn-siprodi-primary w-100 justify-content-center">
        Masuk ke SIPRODI
      </a>
    <?php else: ?>
      <div class="alert alert-warning" style="font-size:13px;">
        Database <code>siprodi</code> belum terhubung (<?= e($dbError ?? 'belum dibuat') ?>). Jalankan instalasi otomatis di bawah atau impor <code>database/siprodi.sql</code> melalui phpMyAdmin / MySQL CLI.
      </div>
      <?php if ($setupError): ?>
        <div class="alert alert-danger" style="font-size:13px;"><?= e($setupError) ?></div>
      <?php endif; ?>

      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="install_db" value="1">
        <div class="row g-3 mb-3">
          <div class="col-8">
            <label class="form-label">Host MySQL</label>
            <input type="text" name="db_host" class="form-control" value="127.0.0.1" required>
          </div>
          <div class="col-4">
            <label class="form-label">Port</label>
            <input type="text" name="db_port" class="form-control" value="3306" required>
          </div>
          <div class="col-6">
            <label class="form-label">Admin MySQL (untuk setup awal)</label>
            <input type="text" name="root_user" class="form-control" value="root" required>
          </div>
          <div class="col-6">
            <label class="form-label">Password Admin MySQL</label>
            <input type="password" name="root_pass" class="form-control" placeholder="Kosongkan jika Laragon default">
          </div>
        </div>
        <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center">
          Instal Schema &amp; Seed Data SIPRODI
        </button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
