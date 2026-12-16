<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../config/google_oauth.php';
requireLogin();

$user = currentUser();
$uid = (int) ($user['id_pengguna'] ?? 0);
$isAdmin = isAdminUser();

if (isset($_GET['switch_role'])) {
    $targetRole = (string) $_GET['switch_role'];
    if (in_array($targetRole, $user['roles'] ?? [], true)) {
        $_SESSION['user']['active_role'] = $targetRole;
        setFlash('info', "Peran aktif diubah ke {$targetRole}.");
    }
    redirect('pages/pengaturan.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'update_password') {
            $currPass = (string) ($_POST['current_password'] ?? '');
            $newPass = (string) ($_POST['new_password'] ?? '');
            $confirmPass = (string) ($_POST['confirm_password'] ?? '');
            if (strlen($newPass) < 6) {
                throw new RuntimeException('Kata sandi baru minimal 6 karakter.');
            }
            if ($newPass !== $confirmPass) {
                throw new RuntimeException('Konfirmasi kata sandi tidak cocok.');
            }

            $stCur = $pdo->prepare("SELECT password FROM pengguna WHERE id_pengguna = ? LIMIT 1");
            $stCur->execute([$uid]);
            $stored = (string) $stCur->fetchColumn();
            if (($user['auth_provider'] ?? 'password') === 'password' && $stored !== '') {
                $okCur = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')
                    ? password_verify($currPass, $stored)
                    : hash_equals($stored, $currPass);
                if (!$okCur) {
                    throw new RuntimeException('Kata sandi saat ini tidak sesuai.');
                }
            }

            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?")->execute([$hash, $uid]);
            logActivity($pdo, $uid, (string) ($user['nama_lengkap'] ?? 'User'), (string) ($user['active_role'] ?? 'Pengguna'), 'Ubah Password', 'Pengguna memperbarui kata sandi');
            setFlash('success', 'Kata sandi akun berhasil diperbarui.');
        } elseif ($action === 'save_google_oauth') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang.');
            }
            $configArray = [
                'client_id' => trim((string) ($_POST['google_client_id'] ?? '')),
                'client_secret' => trim((string) ($_POST['google_client_secret'] ?? '')),
                'redirect_uri' => trim((string) ($_POST['google_redirect_uri'] ?? '')),
            ];
            $phpCode = "<?php\nreturn " . var_export($configArray, true) . ";\n";
            if (file_put_contents(__DIR__ . '/../config/google_oauth.local.php', $phpCode) === false) {
                throw new RuntimeException('Gagal menulis file config/google_oauth.local.php.');
            }
            logActivity($pdo, $uid, (string) $user['nama_lengkap'], (string) $user['active_role'], 'Update Google OAuth', 'Konfigurasi Google Console diperbarui');
            setFlash('success', 'Konfigurasi Google Cloud OAuth berhasil disimpan.');
        } elseif ($action === 'save_smtp' || $action === 'test_smtp') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang.');
            }
            $smtpArr = [
                'enabled' => isset($_POST['smtp_enabled']),
                'host' => trim((string) ($_POST['smtp_host'] ?? '')),
                'port' => (int) ($_POST['smtp_port'] ?? 587),
                'encryption' => (string) ($_POST['smtp_encryption'] ?? 'tls'),
                'username' => trim((string) ($_POST['smtp_username'] ?? '')),
                'password' => (string) ($_POST['smtp_password'] ?? ''),
                'from_email' => trim((string) ($_POST['smtp_from_email'] ?? '')),
                'from_name' => trim((string) ($_POST['smtp_from_name'] ?? 'SIPRODI Akademik')),
                'admin_notify_email' => trim((string) ($_POST['smtp_admin_email'] ?? '')),
            ];
            $phpCode = "<?php\nreturn " . var_export($smtpArr, true) . ";\n";
            if (file_put_contents(__DIR__ . '/../config/smtp.local.php', $phpCode) === false) {
                throw new RuntimeException('Gagal menulis config/smtp.local.php.');
            }
            if ($action === 'test_smtp') {
                $target = trim((string) ($_POST['smtp_admin_email'] ?? $user['email'] ?? ''));
                $res = sendSiprodiEmailTemplate(
                    $target,
                    '[SIPRODI] Uji Koneksi SMTP',
                    'Uji Pengiriman Email Berhasil',
                    '<p>Notifikasi SMTP pada portal SIPRODI Anda telah terkonfigurasi dan berfungsi dengan baik.</p>'
                );
                if (!$res['ok']) {
                    throw new RuntimeException('Konfigurasi tersimpan, namun kirim email uji gagal: ' . $res['error']);
                }
                setFlash('success', 'Konfigurasi SMTP tersimpan & email uji berhasil dikirim ke ' . $target . '.');
            } else {
                setFlash('success', 'Konfigurasi SMTP Email berhasil disimpan.');
            }
        } elseif ($action === 'create_user') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang.');
            }
            $username = trim((string) ($_POST['username'] ?? ''));
            $namaTampilan = trim((string) ($_POST['nama_tampilan'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $idPeran = (int) ($_POST['id_peran'] ?? 2);
            $nim = trim((string) ($_POST['nim'] ?? '')) ?: null;
            $nidn = trim((string) ($_POST['nidn'] ?? '')) ?: null;

            if ($username === '' || $email === '' || strlen($password) < 6) {
                throw new RuntimeException('Username, email valid, dan kata sandi (min. 6 karakter) wajib diisi.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Format alamat email tidak valid.');
            }

            $chkEmail = $pdo->prepare("SELECT 1 FROM akun_auth WHERE LOWER(email) = ? LIMIT 1");
            $chkEmail->execute([$email]);
            if ($chkEmail->fetchColumn()) {
                throw new RuntimeException('Email sudah dipakai oleh akun lain.');
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO pengguna (username, password, nim, nidn) VALUES (?, ?, ?, ?)")
                ->execute([$username, $hash, $nim, $nidn]);
            $newUid = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO akun_auth (id_pengguna, email, nama_tampilan, email_verified_at, is_active) VALUES (?, ?, ?, NOW(), 1)")
                ->execute([$newUid, $email, $namaTampilan ?: $username]);
            $pdo->prepare("INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$newUid, $idPeran]);
            $pdo->prepare("INSERT IGNORE INTO relasi_pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$newUid, $idPeran]);
            $pdo->commit();

            logActivity($pdo, $uid, (string) $user['nama_lengkap'], (string) $user['active_role'], 'Tambah Pengguna', "Username: {$username} ({$email})");
            setFlash('success', "Akun pengguna {$username} berhasil dibuat.");
        } elseif ($action === 'edit_user') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang.');
            }
            $targetUid = (int) ($_POST['id_pengguna'] ?? 0);
            $namaTampilan = trim((string) ($_POST['nama_tampilan'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $roleIds = array_map('intval', (array) ($_POST['roles'] ?? []));
            $newPass = (string) ($_POST['new_password'] ?? '');

            if ($targetUid <= 0 || $email === '' || empty($roleIds)) {
                throw new RuntimeException('Email dan minimal satu role wajib diisi.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Format email tidak valid.');
            }

            $chkEmail = $pdo->prepare("SELECT 1 FROM akun_auth WHERE LOWER(email) = ? AND id_pengguna <> ? LIMIT 1");
            $chkEmail->execute([$email, $targetUid]);
            if ($chkEmail->fetchColumn()) {
                throw new RuntimeException('Email sudah dipakai akun lain.');
            }

            $pdo->beginTransaction();
            $pdo->prepare("
                INSERT INTO akun_auth (id_pengguna, email, nama_tampilan, email_verified_at, is_active)
                VALUES (?, ?, ?, NOW(), 1)
                ON DUPLICATE KEY UPDATE email = VALUES(email), nama_tampilan = VALUES(nama_tampilan)
            ")->execute([$targetUid, $email, $namaTampilan]);

            if ($newPass !== '') {
                $pdo->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?")
                    ->execute([password_hash($newPass, PASSWORD_BCRYPT), $targetUid]);
            }

            $pdo->prepare("DELETE FROM pengguna_peran WHERE id_pengguna = ?")->execute([$targetUid]);
            $pdo->prepare("DELETE FROM relasi_pengguna_peran WHERE id_pengguna = ?")->execute([$targetUid]);
            foreach ($roleIds as $rid) {
                $pdo->prepare("INSERT IGNORE INTO pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$targetUid, $rid]);
                $pdo->prepare("INSERT IGNORE INTO relasi_pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)")->execute([$targetUid, $rid]);
            }
            $pdo->commit();

            logActivity($pdo, $uid, (string) $user['nama_lengkap'], (string) $user['active_role'], 'Edit Pengguna & Role', "ID Pengguna #{$targetUid}");
            setFlash('success', 'Data pengguna dan hak akses berhasil diperbarui.');
        } elseif ($action === 'toggle_active') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang.');
            }
            $targetUid = (int) ($_POST['id_pengguna'] ?? 0);
            if ($targetUid === $uid) {
                throw new RuntimeException('Tidak dapat menonaktifkan akun yang sedang login.');
            }
            $pdo->prepare("UPDATE akun_auth SET is_active = 1 - is_active WHERE id_pengguna = ?")->execute([$targetUid]);
            logActivity($pdo, $uid, (string) $user['nama_lengkap'], (string) $user['active_role'], 'Ubah Status Akun', "ID Pengguna #{$targetUid}");
            setFlash('success', 'Status aktif akun pengguna diperbarui.');
        } elseif ($action === 'delete_user') {
            if (!$isAdmin) {
                http_response_code(403);
                throw new RuntimeException('Hanya Administrator yang berwenang.');
            }
            $targetUid = (int) ($_POST['id'] ?? 0);
            if ($targetUid === $uid) {
                throw new RuntimeException('Tidak dapat menghapus akun yang sedang digunakan.');
            }
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM pengguna_peran WHERE id_pengguna = ?")->execute([$targetUid]);
            $pdo->prepare("DELETE FROM relasi_pengguna_peran WHERE id_pengguna = ?")->execute([$targetUid]);
            $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ?")->execute([$targetUid]);
            $pdo->commit();
            logActivity($pdo, $uid, (string) $user['nama_lengkap'], (string) $user['active_role'], 'Hapus Pengguna', "ID Pengguna #{$targetUid}");
            setFlash('success', 'Akun pengguna berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', $ex->getMessage());
    }
    redirect('pages/pengaturan.php');
}

$peranList = $pdo->query("SELECT * FROM peran ORDER BY id_peran ASC")->fetchAll();
$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();
$dosenList = $pdo->query("SELECT nidn, nama FROM dosen ORDER BY nama ASC")->fetchAll();

$usersList = $isAdmin ? $pdo->query("
    SELECT u.id_pengguna, u.username, u.nim, u.nidn,
           COALESCE(aa.nama_tampilan, m.nama, d.nama, u.username) AS nama_lengkap,
           COALESCE(aa.email, m.email, d.email, '-') AS email,
           COALESCE(aa.is_active, 1) AS is_active,
           aa.email_verified_at,
           GROUP_CONCAT(DISTINCT pr.nama_peran ORDER BY pr.id_peran SEPARATOR ', ') AS daftar_peran,
           GROUP_CONCAT(DISTINCT pr.id_peran ORDER BY pr.id_peran SEPARATOR ',') AS role_ids
    FROM pengguna u
    LEFT JOIN akun_auth aa ON u.id_pengguna = aa.id_pengguna
    LEFT JOIN mahasiswa m ON u.nim = m.nim
    LEFT JOIN dosen d ON u.nidn = d.nidn
    LEFT JOIN pengguna_peran pp ON u.id_pengguna = pp.id_pengguna
    LEFT JOIN peran pr ON pp.id_peran = pr.id_peran
    GROUP BY u.id_pengguna, u.username, u.nim, u.nidn, nama_lengkap, email, is_active, aa.email_verified_at
    ORDER BY u.id_pengguna ASC
")->fetchAll() : [];

$smtpCfg = getSmtpConfig();
$googleConfigured = isGoogleOAuthConfigured();
$currentRedirectUri = getGoogleRedirectUri();

$pageTitle = $isAdmin ? 'Pengaturan & Manajemen Pengguna' : 'Profil & Kata Sandi';
$activePage = 'pengaturan';
$breadcrumbs = [
    ['label' => $isAdmin ? 'Administrator' : 'Akun', 'url' => null],
    ['label' => $isAdmin ? 'Pengaturan & Pengguna' : 'Profil Saya', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline"><?= $isAdmin ? 'Administrator / Pengaturan & RBAC' : 'Akun / Profil & Keamanan' ?></div>
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <p class="page-subtitle">
      <?= $isAdmin
        ? 'Kelola akun pengguna, role & hak akses, aktivasi akun, Google OAuth, dan notifikasi email SMTP.'
        : 'Perbarui kata sandi dan kelola keamanan akun SIPRODI Anda.' ?>
    </p>
  </div>
  <?php if ($isAdmin): ?>
    <div class="page-actions">
      <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#newUserModal">
        <i data-lucide="user-plus" style="width:16px;height:16px;"></i> Tambah Pengguna
      </button>
    </div>
  <?php endif; ?>
</div>

<div class="row g-4 mb-4">
  <!-- Profil & Ubah Kata Sandi -->
  <div class="<?= $isAdmin ? 'col-lg-4' : 'col-lg-6' ?>">
    <div class="enterprise-card h-100">
      <div class="enterprise-card-header">
        <div>
          <h2 class="enterprise-card-title">Profil &amp; Ubah Password</h2>
          <p class="enterprise-card-subtitle">Identitas &amp; pembaruan kata sandi akun Anda</p>
        </div>
        <?= statusBadge(!empty($user['email_verified']) ? 'Terverifikasi' : 'Menunggu') ?>
      </div>
      <div class="enterprise-card-body">
        <form method="post" data-loading-submit>
          <?= csrfField() ?>
          <input type="hidden" name="action" value="update_password">
          <div class="mb-2">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" class="form-control" value="<?= e($user['nama_lengkap']) ?>" disabled>
          </div>
          <div class="mb-2">
            <label class="form-label">Email</label>
            <input type="text" class="form-control" value="<?= e($user['email']) ?>" disabled>
          </div>
          <?php if (($user['auth_provider'] ?? 'password') === 'password'): ?>
            <div class="mb-2">
              <label class="form-label">Kata Sandi Saat Ini</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
          <?php endif; ?>
          <div class="mb-2">
            <label class="form-label">Kata Sandi Baru</label>
            <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Min. 6 karakter" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Konfirmasi Kata Sandi Baru</label>
            <input type="password" name="confirm_password" class="form-control" minlength="6" required>
          </div>
          <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center">Perbarui Kata Sandi</button>
        </form>
      </div>
    </div>
  </div>

  <?php if ($isAdmin): ?>
    <!-- Konfigurasi SMTP Email Hosting -->
    <div class="col-lg-4">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Notifikasi Email (SMTP)</h2>
            <p class="enterprise-card-subtitle">Kirim email verifikasi, reset sandi &amp; keputusan</p>
          </div>
          <?= statusBadge($smtpCfg['enabled'] ? 'Aktif' : 'Nonaktif') ?>
        </div>
        <div class="enterprise-card-body">
          <form method="post" data-loading-submit>
            <?= csrfField() ?>
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="smtp_enabled" id="smtp_enabled" <?= $smtpCfg['enabled'] ? 'checked' : '' ?>>
              <label class="form-check-label fw-semibold" for="smtp_enabled" style="font-size:12.5px;">Aktifkan Pengiriman SMTP</label>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-8">
                <label class="form-label">SMTP Host</label>
                <input type="text" name="smtp_host" class="form-control" value="<?= e($smtpCfg['host']) ?>" placeholder="smtp.gmail.com">
              </div>
              <div class="col-4">
                <label class="form-label">Port</label>
                <input type="number" name="smtp_port" class="form-control" value="<?= (int) $smtpCfg['port'] ?>">
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Enkripsi</label>
                <select name="smtp_encryption" class="form-select">
                  <option value="tls" <?= $smtpCfg['encryption'] === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option>
                  <option value="ssl" <?= $smtpCfg['encryption'] === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
                  <option value="none" <?= $smtpCfg['encryption'] === 'none' ? 'selected' : '' ?>>None</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label">Email Admin Notif</label>
                <input type="email" name="smtp_admin_email" class="form-control" value="<?= e($smtpCfg['admin_notify_email']) ?>" placeholder="admin@gmail.com">
              </div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label">Username SMTP</label>
                <input type="text" name="smtp_username" class="form-control" value="<?= e($smtpCfg['username']) ?>">
              </div>
              <div class="col-6">
                <label class="form-label">App Password</label>
                <input type="password" name="smtp_password" class="form-control" value="<?= e($smtpCfg['password']) ?>">
              </div>
            </div>
            <input type="hidden" name="smtp_from_email" value="<?= e($smtpCfg['from_email']) ?>">
            <input type="hidden" name="smtp_from_name" value="<?= e($smtpCfg['from_name']) ?>">
            <div class="d-flex gap-2">
              <button type="submit" name="action" value="save_smtp" class="btn btn-siprodi-primary flex-grow-1 justify-content-center">Simpan SMTP</button>
              <button type="submit" name="action" value="test_smtp" class="btn btn-siprodi-outline">Uji Kirim</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Konfigurasi Google Cloud Console -->
    <div class="col-lg-4">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Google OAuth Console</h2>
            <p class="enterprise-card-subtitle">Login akun Google umum</p>
          </div>
          <?= statusBadge($googleConfigured ? 'Aktif' : 'Menunggu') ?>
        </div>
        <div class="enterprise-card-body">
          <form method="post" data-loading-submit>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_google_oauth">
            <div class="mb-2">
              <label class="form-label">Google Client ID</label>
              <input type="text" name="google_client_id" class="form-control" value="<?= e(GOOGLE_CLIENT_ID) ?>" placeholder="xxxx.apps.googleusercontent.com">
            </div>
            <div class="mb-2">
              <label class="form-label">Google Client Secret</label>
              <input type="password" name="google_client_secret" class="form-control" value="<?= e(GOOGLE_CLIENT_SECRET) ?>" placeholder="GOCSPX-...">
            </div>
            <div class="mb-3">
              <label class="form-label">Authorized Redirect URI</label>
              <input type="url" name="google_redirect_uri" class="form-control" value="<?= e($currentRedirectUri) ?>" required>
            </div>
            <button type="submit" class="btn btn-siprodi-primary w-100 justify-content-center">Simpan Google OAuth</button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
  <!-- Tabel Pengelolaan Akun Pengguna, Role & Status Aktif -->
  <div class="enterprise-card">
    <div class="enterprise-card-header">
      <div>
        <h2 class="enterprise-card-title">Pengelolaan Akun Pengguna, Role &amp; Hak Akses</h2>
        <p class="enterprise-card-subtitle">Atur role multi-peran, aktif/nonaktifkan akun, ubah data, atau hapus pengguna</p>
      </div>
    </div>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Username</th>
            <th>Pengguna &amp; Email</th>
            <th>Role / Hak Akses</th>
            <th>Verifikasi</th>
            <th>Status Akun</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($usersList as $u):
            $jsonRow = htmlspecialchars(json_encode($u, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="fw-semibold"><code><?= e($u['username']) ?></code></td>
              <td><?= userAvatar($u['nama_lengkap'], $u['email']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($u['daftar_peran'] ?: 'Pengguna') ?></span></td>
              <td><?= statusBadge(!empty($u['email_verified_at']) ? 'Terverifikasi' : 'Menunggu') ?></td>
              <td><?= statusBadge((int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif') ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openEditUserModal(<?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit &amp; Atur Role
                      </button>
                    </li>
                    <?php if ((int) $u['id_pengguna'] !== $uid): ?>
                      <li>
                        <form method="post">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="toggle_active">
                          <input type="hidden" name="id_pengguna" value="<?= (int) $u['id_pengguna'] ?>">
                          <button type="submit" class="dropdown-item d-flex align-items-center gap-2">
                            <i data-lucide="power" style="width:14px;height:14px;"></i>
                            <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>
                          </button>
                        </form>
                      </li>
                      <li><hr class="dropdown-divider"></li>
                      <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                                data-confirm-delete data-action="delete_user" data-id="<?= (int) $u['id_pengguna'] ?>" data-label="<?= e($u['username']) ?>">
                          <i data-lucide="trash-2" style="width:14px;height:14px;"></i> Hapus Akun
                        </button>
                      </li>
                    <?php endif; ?>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal Tambah Pengguna -->
  <div class="modal fade" id="newUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Akun Pengguna</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" data-loading-submit>
          <?= csrfField() ?>
          <input type="hidden" name="action" value="create_user">
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_tampilan" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="nama@gmail.com" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Peran Utama</label>
                <select name="id_peran" class="form-select" required>
                  <?php foreach ($peranList as $pr): ?>
                    <option value="<?= (int) $pr['id_peran'] ?>"><?= e($pr['nama_peran']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Tautan Mahasiswa (Opsional)</label>
                <select name="nim" class="form-select">
                  <option value="">-- Bukan Mahasiswa --</option>
                  <?php foreach ($mahasiswaList as $m): ?>
                    <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Tautan Dosen (Opsional)</label>
                <select name="nidn" class="form-select">
                  <option value="">-- Bukan Dosen --</option>
                  <?php foreach ($dosenList as $d): ?>
                    <option value="<?= e($d['nidn']) ?>"><?= e($d['nidn'] . ' — ' . $d['nama']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Kata Sandi Awal</label>
                <input type="password" name="password" class="form-control" minlength="6" placeholder="Min. 6 karakter" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-siprodi-primary">Buat Akun</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Edit Pengguna & Multi-Role -->
  <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Pengguna &amp; Hak Akses</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" data-loading-submit>
          <?= csrfField() ?>
          <input type="hidden" name="action" value="edit_user">
          <input type="hidden" name="id_pengguna" id="eu_id" value="0">
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Tampilan</label>
                <input type="text" name="nama_tampilan" id="eu_nama" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" id="eu_email" class="form-control" required>
              </div>
              <div class="col-12">
                <label class="form-label">Role / Hak Akses</label>
                <div class="d-flex flex-wrap gap-3 p-2.5 rounded border bg-light">
                  <?php foreach ($peranList as $pr): ?>
                    <div class="form-check mb-0">
                      <input class="form-check-input eu-role-cb" type="checkbox" name="roles[]" value="<?= (int) $pr['id_peran'] ?>" id="eu_role_<?= (int) $pr['id_peran'] ?>">
                      <label class="form-check-label" for="eu_role_<?= (int) $pr['id_peran'] ?>"><?= e($pr['nama_peran']) ?></label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label">Reset Kata Sandi (Opsional)</label>
                <input type="password" name="new_password" class="form-control" placeholder="Kosongkan jika tidak mengubah sandi">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-siprodi-primary">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php
$extraScripts = $isAdmin ? <<<'HTML'
<script>
const editUserModal = new bootstrap.Modal(document.getElementById('editUserModal'));
function openEditUserModal(row) {
  document.getElementById('eu_id').value = row.id_pengguna;
  document.getElementById('eu_nama').value = row.nama_lengkap || row.username;
  document.getElementById('eu_email').value = row.email !== '-' ? row.email : '';
  const activeIds = String(row.role_ids || '').split(',').map((s) => s.trim());
  document.querySelectorAll('.eu-role-cb').forEach((cb) => {
    cb.checked = activeIds.includes(cb.value);
  });
  editUserModal.show();
}
</script>
HTML : '';

require_once __DIR__ . '/../includes/footer.php';
?>
