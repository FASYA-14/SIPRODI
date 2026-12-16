<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($dbError !== null) {
    redirect('setup.php');
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$errorMsg = null;
$account = null;

if ($tokenHash !== '' && $pdo instanceof PDO) {
    $st = $pdo->prepare("
        SELECT aa.id_pengguna, aa.email, COALESCE(aa.nama_tampilan, u.username) AS nama
        FROM akun_auth aa
        JOIN pengguna u ON aa.id_pengguna = u.id_pengguna
        WHERE aa.reset_token_hash = ? AND aa.reset_expires_at > NOW()
        LIMIT 1
    ");
    $st->execute([$tokenHash]);
    $account = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    verifyCsrf();
    $pass1 = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password_confirm'] ?? '');

    if (!$account) {
        $errorMsg = 'Token reset kata sandi tidak valid atau sudah kedaluwarsa.';
    } elseif (strlen($pass1) < 6) {
        $errorMsg = 'Kata sandi baru minimal 6 karakter.';
    } elseif ($pass1 !== $pass2) {
        $errorMsg = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $hash = password_hash($pass1, PASSWORD_BCRYPT);
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?")->execute([$hash, $account['id_pengguna']]);
        $pdo->prepare("UPDATE akun_auth SET reset_token_hash = NULL, reset_expires_at = NULL WHERE id_pengguna = ?")->execute([$account['id_pengguna']]);
        $pdo->commit();

        logActivity($pdo, (int) $account['id_pengguna'], (string) $account['nama'], 'Pengguna', 'Reset Password Berhasil', 'Kata sandi diatur ulang melalui token');
        setFlash('success', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.');
        redirect('login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Kata Sandi — SIPRODI</title>
  <link rel="icon" type="image/png" href="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(appUrl('assets/css/siprodi.css?v=20261216d')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="enterprise-card p-4 p-md-5" style="max-width:460px;width:100%;">
    <div class="d-flex align-items-center gap-3 mb-4">
      <img src="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>" alt="SIPRODI" width="44" height="44" style="width:44px;height:44px;object-fit:contain;">
      <div>
        <h1 class="h5 fw-bold mb-0">Atur Ulang Kata Sandi</h1>
        <p class="text-secondary mb-0" style="font-size:13px;">Buat kata sandi baru yang aman</p>
      </div>
    </div>

    <?php if ($errorMsg): ?>
      <div class="alert alert-danger py-2 px-3" style="font-size:13px;"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <?php if (!$account): ?>
      <div class="alert alert-warning" style="font-size:13px;">
        Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan ajukan permintaan reset baru.
      </div>
      <a href="<?= e(appUrl('forgot_password.php')) ?>" class="btn btn-siprodi-primary w-100 justify-content-center">Ajukan Reset Baru</a>
    <?php else: ?>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="mb-3">
          <label class="form-label">Akun Email</label>
          <input type="text" class="form-control" value="<?= e($account['email']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label">Kata Sandi Baru</label>
          <input type="password" name="password" class="form-control" minlength="6" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Konfirmasi Kata Sandi Baru</label>
          <input type="password" name="password_confirm" class="form-control" minlength="6" required>
        </div>
        <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center py-2">Simpan Kata Sandi Baru</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
