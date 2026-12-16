<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';

if ($dbError !== null) {
    redirect('setup.php');
}

$statusMessage = null;
$errorMsg = null;
$devResetLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    verifyCsrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Masukkan alamat email yang valid.';
    } else {
        $st = $pdo->prepare("
            SELECT u.id_pengguna, COALESCE(aa.nama_tampilan, m.nama, d.nama, u.username) AS nama, aa.email
            FROM pengguna u
            JOIN akun_auth aa ON u.id_pengguna = aa.id_pengguna
            LEFT JOIN mahasiswa m ON u.nim = m.nim
            LEFT JOIN dosen d ON u.nidn = d.nidn
            WHERE LOWER(aa.email) = ?
            LIMIT 1
        ");
        $st->execute([$email]);
        $row = $st->fetch();

        if ($row) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $pdo->prepare("UPDATE akun_auth SET reset_token_hash = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id_pengguna = ?")
                ->execute([$tokenHash, $row['id_pengguna']]);

            $resetUrl = absoluteAppUrl('reset_password.php?token=' . urlencode($rawToken));
            logActivity($pdo, (int) $row['id_pengguna'], (string) $row['nama'], 'Pengguna', 'Permintaan Reset Password', 'Meminta tautan reset sandi via email');

            $mailRes = sendSiprodiEmailTemplate(
                $email,
                'Reset Kata Sandi SIPRODI',
                'Permintaan Reset Kata Sandi',
                '<p>Halo <strong>' . e($row['nama']) . '</strong>,</p><p>Kami menerima permintaan untuk mengatur ulang kata sandi akun SIPRODI Anda. Tautan ini berlaku selama <strong>1 jam</strong>.</p>',
                $resetUrl,
                'Atur Ulang Kata Sandi'
            );

            if (!$mailRes['ok']) {
                // Jika SMTP belum dikonfigurasi pada localhost, tampilkan link agar tetap bisa diuji
                $devResetLink = $resetUrl;
            }
        }

        $statusMessage = 'Jika email terdaftar di SIPRODI, tautan pengaturan ulang kata sandi telah diproses.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Kata Sandi — SIPRODI</title>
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
        <h1 class="h5 fw-bold mb-0">Lupa Kata Sandi</h1>
        <p class="text-secondary mb-0" style="font-size:13px;">Masukkan email akun SIPRODI Anda</p>
      </div>
    </div>

    <?php if ($errorMsg): ?>
      <div class="alert alert-danger py-2 px-3" style="font-size:13px;"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <?php if ($statusMessage): ?>
      <div class="alert alert-success py-2 px-3" style="font-size:13px;">
        <?= e($statusMessage) ?>
        <?php if ($devResetLink): ?>
          <div class="mt-2 pt-2 border-top" style="font-size:12px;">
            <strong>Mode Uji Lokal (SMTP belum aktif):</strong><br>
            <a href="<?= e($devResetLink) ?>" class="fw-semibold text-break">Klik di sini untuk Reset Password sekarang</a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="post" data-loading-submit>
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label">Alamat Email</label>
        <input type="email" name="email" class="form-control" placeholder="nama@gmail.com" required autofocus>
      </div>
      <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center py-2">
        Kirim Tautan Reset Sandi
      </button>
    </form>

    <div class="text-center mt-3" style="font-size:13px;">
      <a href="<?= e(appUrl('login.php')) ?>">&larr; Kembali ke Halaman Login</a>
    </div>
  </div>
</body>
</html>
