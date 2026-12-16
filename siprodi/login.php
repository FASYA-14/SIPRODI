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

$errorMsg = null;
$rememberedIdentifier = (string) ($_COOKIE['siprodi_last_username'] ?? '');
$googleConfigured = isGoogleOAuthConfigured();
$showGoogleSetup = isset($_GET['google_setup']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $identifier = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember_me']);
    $rememberedIdentifier = $identifier;

    if ($identifier === '' || $password === '') {
        $errorMsg = 'Email atau username dan kata sandi wajib diisi.';
    } elseif ($pdo instanceof PDO) {
        $result = attemptLogin($pdo, $identifier, $password, $remember);
        if ($result === 'OK') {
            setFlash('success', 'Selamat datang kembali di SIPRODI.');
            redirect('index.php');
        } elseif ($result === 'DISABLED') {
            $errorMsg = 'Akun Anda sedang dinonaktifkan. Hubungi Administrator program studi.';
        } else {
            $errorMsg = 'Email/username atau kata sandi tidak sesuai.';
        }
    }
}

$flashes = pullFlashes();
$redirectUri = getGoogleRedirectUri();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — SIPRODI</title>
  <link rel="icon" type="image/png" href="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(appUrl('assets/css/siprodi.css?v=20261216d')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
  <div class="auth-wrapper">
    <!-- Left Branding & Academic Illustration Pane -->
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

        <h1 class="fw-bold mb-3" style="font-size:26px;line-height:1.28;letter-spacing:-0.02em;">
          Platform tata kelola akademik modern untuk ekosistem program studi.
        </h1>
        <p style="font-size:13.5px;color:rgba(255,255,255,0.74);line-height:1.65;margin-bottom:0;">
          Ajukan layanan akademik, unggah dokumen pendukung, pantau proses persetujuan administrator, dan kelola seluruh data program studi secara terintegrasi.
        </p>

        <div class="auth-illustration-card">
          <svg viewBox="0 0 420 170" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-100" aria-hidden="true">
            <rect x="8" y="8" width="404" height="154" rx="12" fill="#0B152E" stroke="rgba(255,255,255,0.12)"/>
            <rect x="24" y="24" width="110" height="10" rx="5" fill="rgba(255,255,255,0.2)"/>
            <rect x="24" y="42" width="170" height="6" rx="3" fill="rgba(255,255,255,0.1)"/>
            <rect x="316" y="24" width="80" height="22" rx="6" fill="#244B9B"/>
            <rect x="330" y="32" width="52" height="6" rx="3" fill="#FFFFFF" fill-opacity="0.9"/>
            <rect x="24" y="64" width="86" height="40" rx="8" fill="rgba(255,255,255,0.06)" stroke="rgba(255,255,255,0.08)"/>
            <rect x="34" y="74" width="40" height="5" rx="2.5" fill="rgba(255,255,255,0.35)"/>
            <rect x="34" y="86" width="58" height="9" rx="3" fill="#3978D7"/>
            <rect x="120" y="64" width="86" height="40" rx="8" fill="rgba(255,255,255,0.06)" stroke="rgba(255,255,255,0.08)"/>
            <rect x="130" y="74" width="44" height="5" rx="2.5" fill="rgba(255,255,255,0.35)"/>
            <rect x="130" y="86" width="50" height="9" rx="3" fill="#16A34A"/>
            <rect x="218" y="64" width="178" height="82" rx="8" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.08)"/>
            <rect x="236" y="114" width="14" height="20" rx="3" fill="#3978D7" fill-opacity="0.6"/>
            <rect x="260" y="98" width="14" height="36" rx="3" fill="#3978D7"/>
            <rect x="284" y="106" width="14" height="28" rx="3" fill="#244B9B"/>
            <rect x="308" y="86" width="14" height="48" rx="3" fill="#3978D7"/>
            <rect x="332" y="94" width="14" height="40" rx="3" fill="#94B8EB"/>
            <rect x="356" y="78" width="14" height="56" rx="3" fill="#16A34A"/>
            <rect x="24" y="116" width="182" height="30" rx="7" fill="rgba(255,255,255,0.04)" stroke="rgba(255,255,255,0.07)"/>
            <circle cx="38" cy="131" r="6" fill="#3978D7"/>
            <rect x="52" y="126" width="90" height="5" rx="2.5" fill="rgba(255,255,255,0.4)"/>
            <rect x="52" y="135" width="60" height="4" rx="2" fill="rgba(255,255,255,0.18)"/>
          </svg>
        </div>
      </div>

      <div class="auth-aside-inner pt-4 mt-4 border-top border-light border-opacity-10">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2" style="font-size:12px;color:rgba(255,255,255,0.68);">
          <span>FPMIPA · Universitas Pendidikan Indonesia</span>
          <span>Email Umum · Google SSO · RBAC</span>
        </div>
      </div>
    </div>

    <!-- Right Minimalist Login Form Pane -->
    <div class="auth-form-pane">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <img src="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>" alt="SIPRODI" width="32" height="32" style="width:32px;height:32px;object-fit:contain;">
          <span class="fw-bold" style="font-size:14px;color:var(--primary-navy);">Portal SIPRODI</span>
        </div>
        <a href="<?= e(appUrl('register.php')) ?>" class="siprodi-badge badge-info text-decoration-none" style="font-size:11.5px;">Daftar Akun</a>
      </div>

      <div class="mb-3">
        <h2 class="fw-bold mb-1" style="font-size:22px;letter-spacing:-0.02em;color:var(--text-primary);">Masuk ke Sistem</h2>
        <p class="text-secondary mb-0" style="font-size:13px;">Gunakan email umum (Gmail, Outlook, Yahoo) atau akun Google.</p>
      </div>

      <?php foreach ($flashes as $fl): ?>
        <div class="alert alert-<?= e($fl['type'] === 'danger' ? 'danger' : ($fl['type'] === 'warning' ? 'warning' : 'success')) ?> py-2 px-3 mb-3" style="font-size:13px;border-radius:9px;">
          <?= e($fl['message']) ?>
        </div>
      <?php endforeach; ?>

      <?php if ($errorMsg !== null): ?>
        <div class="alert alert-danger py-2 px-3 mb-3" style="font-size:13px;border-radius:9px;">
          <?= e($errorMsg) ?>
        </div>
      <?php endif; ?>

      <a href="<?= e(appUrl('google_login.php')) ?>" class="btn-google-upi text-decoration-none">
        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
          <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
          <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
          <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
          <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
        </svg>
        <span>Masuk dengan Google</span>
      </a>
      <div class="d-flex align-items-center justify-content-between mt-1.5" style="font-size:11.5px;color:var(--text-secondary);">
        <span>Mendukung semua akun email Google</span>
        <button type="button" class="btn btn-link p-0 text-decoration-none" style="font-size:11.5px;" data-bs-toggle="modal" data-bs-target="#googleSetupModal">
          <?= $googleConfigured ? 'Info Google Console' : 'Setup Google Console' ?>
        </button>
      </div>

      <div class="auth-divider">atau masuk dengan email / username</div>

      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <div class="mb-3">
          <label for="username" class="form-label">Email atau Username</label>
          <input type="text"
                 class="form-control"
                 id="username"
                 name="username"
                 value="<?= e($rememberedIdentifier) ?>"
                 placeholder="nama@gmail.com atau username"
                 required>
        </div>

        <div class="mb-3">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <label for="password" class="form-label mb-0">Kata Sandi</label>
            <a href="<?= e(appUrl('forgot_password.php')) ?>" style="font-size:12px;">Lupa password?</a>
          </div>
          <div class="password-field-wrap">
            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
            <button type="button" class="password-toggle-btn" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan kata sandi">
              <i data-lucide="eye" style="width:16px;height:16px;"></i>
            </button>
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-3">
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me" value="1" <?= $rememberedIdentifier !== '' ? 'checked' : '' ?>>
            <label class="form-check-label text-secondary" for="remember_me" style="font-size:12.5px;">Ingat saya</label>
          </div>
          <a href="<?= e(appUrl('register.php')) ?>" style="font-size:12.5px;font-weight:600;">Buat akun baru &rarr;</a>
        </div>

        <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center py-2">
          Masuk ke Dashboard
        </button>
      </form>

      <div class="mt-3 pt-3 border-top">
        <div class="text-secondary mb-2" style="font-size:11.5px;font-weight:600;">Akses Cepat Demo (Sandi: <code>password</code>):</div>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-siprodi-outline btn-sm py-1 px-2" onclick="fillDemo('admin_siprodi')">Administrator</button>
          <button type="button" class="btn btn-siprodi-outline btn-sm py-1 px-2" onclick="fillDemo('operator')">Pengelola Prodi</button>
          <button type="button" class="btn btn-siprodi-outline btn-sm py-1 px-2" onclick="fillDemo('dosen_yudi')">Dosen</button>
          <button type="button" class="btn btn-siprodi-outline btn-sm py-1 px-2" onclick="fillDemo('yahfasyat')">Mahasiswa</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Panduan Konfigurasi Google Cloud Console -->
  <div class="modal fade" id="googleSetupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Integrasi Google Cloud Console</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body" style="font-size:13.5px;">
          <div class="p-3 rounded-3 border bg-light mb-3">
            <div class="fw-semibold mb-1">Status Koneksi OAuth:
              <?= $googleConfigured ? '<span class="text-success">Sudah Terkonfigurasi</span>' : '<span class="text-warning">Menunggu Client ID &amp; Secret</span>' ?>
            </div>
            <div class="text-secondary" style="font-size:12.5px;">Semua akun email Google aktif dapat masuk.</div>
          </div>
          <ol class="ps-3 mb-3 d-flex flex-column gap-2">
            <li>Buka <strong>Google Cloud Console</strong> &rarr; <em>APIs &amp; Services &rarr; Credentials</em>.</li>
            <li>Buat <strong>OAuth 2.0 Client ID</strong> (tipe <em>Web application</em>).</li>
            <li>Masukkan <strong>Authorized redirect URI</strong> berikut persis sama dengan domain hosting Anda:
              <div class="mt-1 p-2 rounded border bg-light">
                <code style="word-break:break-all;"><?= e($redirectUri) ?></code>
              </div>
            </li>
            <li>Login sebagai <strong>Administrator</strong> lalu buka menu <strong>Pengaturan &rarr; Google OAuth Console</strong> untuk menyimpan <code>Client ID</code> dan <code>Client Secret</code>.</li>
          </ol>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-primary" data-bs-dismiss="modal">Mengerti</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/lucide@0.453.0/dist/umd/lucide.min.js"></script>
  <script>
    if (window.lucide) window.lucide.createIcons();

    function fillDemo(username) {
      document.getElementById('username').value = username;
      document.getElementById('password').value = 'password';
    }

    const pwdInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePasswordBtn');
    toggleBtn?.addEventListener('click', () => {
      const isHidden = pwdInput.type === 'password';
      pwdInput.type = isHidden ? 'text' : 'password';
      toggleBtn.innerHTML = `<i data-lucide="${isHidden ? 'eye-off' : 'eye'}" style="width:16px;height:16px;"></i>`;
      if (window.lucide) window.lucide.createIcons();
    });

    <?php if ($showGoogleSetup): ?>
      new bootstrap.Modal(document.getElementById('googleSetupModal')).show();
    <?php endif; ?>
  </script>
</body>
</html>
