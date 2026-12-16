<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/config/google_oauth.php';

if ($dbError !== null) {
    redirect('setup.php');
}

if (isLoggedIn()) {
    redirect('index.php');
}

$errorMsg = null;
$prodiList = $pdo instanceof PDO ? $pdo->query("SELECT id_prodi, nama_prodi, jenjang FROM prodi ORDER BY nama_prodi ASC")->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    verifyCsrf();
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $roleType = (string) ($_POST['role_type'] ?? 'mahasiswa');
    $nomorInduk = trim((string) ($_POST['nomor_induk'] ?? ''));
    $idProdi = (int) ($_POST['id_prodi'] ?? 1);
    $angkatan = (int) ($_POST['angkatan'] ?? date('Y'));

    try {
        if ($nama === '' || $email === '' || $username === '' || strlen($password) < 6) {
            throw new RuntimeException('Nama, email, username wajib diisi dan kata sandi minimal 6 karakter.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format alamat email tidak valid.');
        }

        $chkUser = $pdo->prepare("SELECT 1 FROM pengguna WHERE username = ? LIMIT 1");
        $chkUser->execute([$username]);
        if ($chkUser->fetchColumn()) {
            throw new RuntimeException('Username sudah terdaftar. Gunakan username lain.');
        }

        $chkEmail = $pdo->prepare("
            SELECT 1 FROM akun_auth WHERE LOWER(email) = ?
            UNION ALL SELECT 1 FROM mahasiswa WHERE LOWER(email) = ?
            UNION ALL SELECT 1 FROM dosen WHERE LOWER(email) = ?
            LIMIT 1
        ");
        $chkEmail->execute([$email, $email, $email]);
        if ($chkEmail->fetchColumn()) {
            throw new RuntimeException('Alamat email sudah digunakan oleh akun lain.');
        }

        $pdo->beginTransaction();

        $nimRef = null;
        $nidnRef = null;
        $roleId = 2; // Mahasiswa

        if ($roleType === 'dosen') {
            $roleId = 3;
            if ($nomorInduk !== '') {
                $chkD = $pdo->prepare("SELECT nidn FROM dosen WHERE nidn = ? LIMIT 1");
                $chkD->execute([$nomorInduk]);
                $existingD = $chkD->fetchColumn();
                if ($existingD) {
                    $nidnRef = (string) $existingD;
                } else {
                    $pdo->prepare("INSERT INTO dosen (nidn, id_prodi, nama, email) VALUES (?, ?, ?, ?)")
                        ->execute([$nomorInduk, $idProdi, $nama, $email]);
                    $nidnRef = $nomorInduk;
                }
            }
        } else {
            if ($nomorInduk !== '') {
                $chkM = $pdo->prepare("SELECT nim FROM mahasiswa WHERE nim = ? LIMIT 1");
                $chkM->execute([$nomorInduk]);
                $existingM = $chkM->fetchColumn();
                if ($existingM) {
                    $nimRef = (string) $existingM;
                } else {
                    $pdo->prepare("INSERT INTO mahasiswa (nim, id_prodi, nama, email, angkatan) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$nomorInduk, $idProdi, $nama, $email, $angkatan]);
                    $nimRef = $nomorInduk;
                }
            }
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO pengguna (username, password, nim, nidn) VALUES (?, ?, ?, ?)")
            ->execute([$username, $hash, $nimRef, $nidnRef]);
        $newUid = (int) $pdo->lastInsertId();

        $verifyToken = bin2hex(random_bytes(24));
        $pdo->prepare("INSERT INTO akun_auth (id_pengguna, email, nama_tampilan, verification_token, is_active) VALUES (?, ?, ?, ?, 1)")
            ->execute([$newUid, $email, $nama, $verifyToken]);

        $pdo->prepare("INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$newUid, $roleId]);
        $pdo->prepare("INSERT IGNORE INTO relasi_pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$newUid, $roleId]);
        $pdo->commit();

        $roleLabel = $roleType === 'dosen' ? 'Dosen' : 'Mahasiswa';
        pushNotification(
            $pdo,
            null,
            'Administrator',
            'Pendaftaran Akun Baru',
            "{$nama} ({$email}) mendaftar sebagai {$roleLabel}.",
            'pages/pengaturan.php',
            'info'
        );
        logActivity($pdo, $newUid, $nama, $roleLabel, 'Registrasi Akun', "Email: {$email}");

        $verifyUrl = absoluteAppUrl('verify_email.php?token=' . urlencode($verifyToken));
        $mailRes = sendSiprodiEmailTemplate(
            $email,
            'Verifikasi Email Akun SIPRODI',
            'Selamat Datang di SIPRODI',
            '<p>Halo <strong>' . e($nama) . '</strong>,</p><p>Akun SIPRODI Anda berhasil dibuat. Klik tombol di bawah ini untuk memverifikasi alamat email Anda.</p>',
            $verifyUrl,
            'Verifikasi Email Saya'
        );

        // Auto-login setelah registrasi berhasil
        $payload = fetchUserSessionPayload($pdo, $newUid);
        if ($payload) {
            session_regenerate_id(true);
            $_SESSION['user'] = $payload;
        }

        if ($mailRes['ok']) {
            setFlash('success', 'Akun berhasil dibuat! Tautan verifikasi email telah dikirim ke ' . $email . '.');
        } else {
            setFlash('success', 'Akun berhasil dibuat! Verifikasi email tersedia di dashboard profil Anda.');
            $_SESSION['pending_verify_url'] = $verifyUrl;
        }
        redirect('index.php');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMsg = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun — SIPRODI</title>
  <link rel="icon" type="image/png" href="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(appUrl('assets/css/siprodi.css?v=20261216d')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="auth-wrapper">
    <div class="auth-aside">
      <div class="auth-aside-glow"></div>
      <div class="auth-aside-inner">
        <div class="d-flex align-items-center gap-3 mb-4">
          <img src="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>" alt="Logo SIPRODI" width="56" height="56" class="brand-logo-img" style="width:56px;height:56px;">
          <div>
            <div class="fw-bold" style="font-size:19px;letter-spacing:0.02em;">SIPRODI</div>
            <div style="font-size:12px;color:rgba(255,255,255,0.7);">Sistem Informasi Terintegrasi Program Studi</div>
          </div>
        </div>
        <h1 class="fw-bold mb-3" style="font-size:25px;line-height:1.3;">
          Buat akun menggunakan email umum Anda.
        </h1>
        <p style="font-size:13.5px;color:rgba(255,255,255,0.74);line-height:1.65;">
          Mendukung Gmail, Outlook, Yahoo, maupun email institusi lainnya tanpa batasan domain. Setelah masuk, Anda dapat mengirim pengajuan layanan, melampirkan dokumen, dan memantau keputusan Administrator.
        </p>
      </div>
      <div class="auth-aside-inner pt-4 mt-4 border-top border-light border-opacity-10">
        <div style="font-size:12px;color:rgba(255,255,255,0.68);">Sudah punya akun? <a href="<?= e(appUrl('login.php')) ?>" class="text-white fw-semibold text-decoration-underline">Masuk di sini</a></div>
      </div>
    </div>

    <div class="auth-form-pane">
      <div class="mb-3">
        <h2 class="fw-bold mb-1" style="font-size:21px;letter-spacing:-0.02em;">Registrasi Pengguna Baru</h2>
        <p class="text-secondary mb-0" style="font-size:13px;">Gunakan email aktif Anda (Gmail, Outlook, Yahoo, dll).</p>
      </div>

      <?php if ($errorMsg !== null): ?>
        <div class="alert alert-danger py-2 px-3 mb-3" style="font-size:13px;border-radius:9px;"><?= e($errorMsg) ?></div>
      <?php endif; ?>

      <a href="<?= e(appUrl('google_login.php')) ?>" class="btn-google-upi text-decoration-none mb-2">
        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
          <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
          <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
          <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
          <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
        </svg>
        <span>Daftar / Masuk dengan Google</span>
      </a>

      <div class="auth-divider">atau isi formulir</div>

      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <div class="row g-2 mb-2">
          <div class="col-md-6">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Alamat Email</label>
            <input type="email" name="email" class="form-control" placeholder="nama@gmail.com" required>
          </div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-md-6">
            <label class="form-label">Peran</label>
            <select name="role_type" class="form-select">
              <option value="mahasiswa">Mahasiswa</option>
              <option value="dosen">Dosen</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">NIM / NIDN (Opsional)</label>
            <input type="text" name="nomor_induk" class="form-control" placeholder="contoh: 2502299">
          </div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-md-8">
            <label class="form-label">Program Studi</label>
            <select name="id_prodi" class="form-select">
              <?php foreach ($prodiList as $pr): ?>
                <option value="<?= (int) $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Angkatan</label>
            <input type="number" name="angkatan" class="form-control" value="<?= date('Y') ?>">
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-md-6">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Kata Sandi</label>
            <input type="password" name="password" class="form-control" minlength="6" placeholder="Min. 6 karakter" required>
          </div>
        </div>
        <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center py-2">
          Buat Akun &amp; Masuk
        </button>
      </form>
      <div class="text-center mt-3" style="font-size:13px;">
        Sudah memiliki akun? <a href="<?= e(appUrl('login.php')) ?>" class="fw-semibold">Kembali ke Login</a>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
