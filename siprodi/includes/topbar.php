<?php
declare(strict_types=1);

$user = currentUser() ?? [
    'nama_lengkap' => 'Pengguna SIPRODI',
    'email' => 'siprodi@upi.edu',
    'roles' => ['Administrator'],
    'active_role' => 'Administrator',
];
$parts = preg_split('/\s+/', trim($user['nama_lengkap'] ?? 'SP'));
$initials = strtoupper(substr($parts[0] ?? 'S', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'P'), 0, 1));
$notifications = isset($pdo) && $pdo instanceof PDO ? getNotifications($pdo, $user) : [];
$notifCount = count($notifications);
$searchQuery = trim((string) ($_GET['q'] ?? ''));
?>
<header class="app-topbar">
  <div class="topbar-left">
    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
      <i data-lucide="menu" style="width:18px;height:18px;"></i>
    </button>

    <nav class="topbar-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(appUrl('index.php')) ?>" class="text-secondary d-inline-flex align-items-center gap-1">
        <i data-lucide="home" style="width:14px;height:14px;"></i>
      </a>
      <?php foreach ($breadcrumbs as $idx => $crumb): ?>
        <span class="text-secondary">/</span>
        <?php if (!empty($crumb['url']) && $idx < count($breadcrumbs) - 1): ?>
          <a href="<?= e($crumb['url']) ?>" class="text-secondary"><?= e($crumb['label']) ?></a>
        <?php else: ?>
          <span class="crumb-current"><?= e($crumb['label']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </div>

  <div class="topbar-right">
    <form action="<?= e(appUrl('pages/search.php')) ?>" method="get" class="topbar-search">
      <i data-lucide="search" class="topbar-search-icon" style="width:15px;height:15px;"></i>
      <input type="search"
             id="globalSearchInput"
             name="q"
             value="<?= e($searchQuery) ?>"
             class="topbar-search-input"
             placeholder="Cari mahasiswa, skripsi, inventaris..."
             autocomplete="off">
      <span class="topbar-search-kbd">Ctrl K</span>
    </form>

    <!-- Quick Link Permintaan & Pesan -->
    <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="topbar-icon-btn" title="<?= isAdminUser() ? 'Kotak Masuk Permintaan Client' : 'Kirim Permintaan ke Admin' ?>" aria-label="Permintaan Client">
      <i data-lucide="inbox" style="width:18px;height:18px;"></i>
    </a>

    <!-- Notification Center (Live Polling) -->
    <div class="dropdown">
      <button type="button" class="topbar-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Pusat Notifikasi">
        <i data-lucide="bell" style="width:18px;height:18px;"></i>
        <span class="notif-badge <?= $notifCount === 0 ? 'd-none' : '' ?>" id="notifCountBadge"><?= $notifCount ?></span>
      </button>
      <div class="dropdown-menu dropdown-menu-end notif-dropdown">
        <div class="notif-header">
          <span>Pusat Notifikasi</span>
          <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-bg-light border" id="notifHeaderCount"><?= $notifCount ?> baru</span>
            <?php if ($notifCount > 0): ?>
              <button type="button" class="btn btn-link p-0 text-decoration-none" style="font-size:11.5px;" onclick="markAllNotificationsRead()">Tandai dibaca</button>
            <?php endif; ?>
          </div>
        </div>
        <div id="notifDropdownBody" style="max-height:320px;overflow-y:auto;">
          <?php if ($notifCount === 0): ?>
            <div class="p-4 text-center text-secondary" style="font-size:13px;">
              Tidak ada notifikasi tertunda saat ini.
            </div>
          <?php else: ?>
            <?php foreach ($notifications as $n): ?>
              <a href="<?= e($n['url']) ?>" class="notif-item">
                <span class="notif-dot <?= e($n['tone']) ?>"></span>
                <div class="min-w-0">
                  <div class="fw-semibold" style="font-size:12.5px;"><?= e($n['title']) ?></div>
                  <div class="text-secondary text-truncate" style="font-size:12px;max-width:270px;"><?= e($n['desc']) ?></div>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <div class="p-2 border-top text-center" style="background:var(--surface-muted);">
          <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="fw-semibold" style="font-size:12px;">Buka Semua Permintaan &amp; Pesan &rarr;</a>
        </div>
      </div>
    </div>

    <!-- User Profile Dropdown -->
    <div class="dropdown">
      <button type="button" class="user-menu-btn" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="user-avatar"><?= e($initials) ?></span>
        <span class="user-meta">
          <span class="user-name"><?= e($user['nama_lengkap']) ?></span>
          <span class="user-role"><?= e($user['active_role'] ?? 'Pengguna') ?></span>
        </span>
        <i data-lucide="chevron-down" style="width:14px;height:14px;color:var(--text-secondary);"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end" style="min-width:230px;">
        <li class="px-3 py-2 border-bottom mb-1">
          <div class="fw-semibold" style="font-size:13px;"><?= e($user['nama_lengkap']) ?></div>
          <div class="text-secondary" style="font-size:12px;"><?= e($user['email']) ?></div>
        </li>
        <?php if (!empty($user['roles']) && count($user['roles']) > 1): ?>
          <li class="px-3 py-1 text-secondary" style="font-size:11px;font-weight:600;text-transform:uppercase;">Peran Aktif</li>
          <?php foreach ($user['roles'] as $roleItem): ?>
            <li>
              <a class="dropdown-item d-flex align-items-center justify-content-between" href="<?= e(appUrl('pages/pengaturan.php?switch_role=' . urlencode($roleItem))) ?>">
                <span><?= e($roleItem) ?></span>
                <?php if (($user['active_role'] ?? '') === $roleItem): ?>
                  <i data-lucide="check" style="width:14px;height:14px;color:var(--success);"></i>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
          <li><hr class="dropdown-divider"></li>
        <?php endif; ?>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="<?= e(appUrl('pages/permintaan.php')) ?>">
            <i data-lucide="inbox" style="width:15px;height:15px;"></i>
            <span>Permintaan &amp; Pesan</span>
          </a>
        </li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="<?= e(appUrl('pages/pengaturan.php')) ?>">
            <i data-lucide="user-cog" style="width:15px;height:15px;"></i>
            <span>Profil &amp; Pengaturan</span>
          </a>
        </li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="<?= e(appUrl('pages/laporan.php')) ?>">
            <i data-lucide="file-spreadsheet" style="width:15px;height:15px;"></i>
            <span>Laporan Akademik</span>
          </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="<?= e(appUrl('logout.php')) ?>">
            <i data-lucide="log-out" style="width:15px;height:15px;"></i>
            <span>Keluar dari SIPRODI</span>
          </a>
        </li>
      </ul>
    </div>
  </div>
</header>
<script>
  window.SIPRODI_NOTIF_API = <?= json_encode(appUrl('api/notifications.php')) ?>;
  window.SIPRODI_IS_ADMIN = <?= isAdminUser() ? 'true' : 'false' ?>;
</script>
