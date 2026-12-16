<?php
declare(strict_types=1);

$masterPages = ['master', 'mahasiswa', 'dosen'];
$isMasterOpen = in_array($activePage, $masterPages, true);
$isAdminNav = isAdminUser();
$isStaffNav = isStaffUser();

$pendingPermintaanCount = 0;
if (isset($pdo) && $pdo instanceof PDO && $isAdminNav) {
    try {
        $pendingPermintaanCount = (int) $pdo->query("SELECT COUNT(*) FROM permintaan_layanan WHERE status IN ('Menunggu Persetujuan','Memerlukan Perbaikan')")->fetchColumn();
    } catch (Throwable) {
        $pendingPermintaanCount = 0;
    }
}
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Navigasi Utama">
  <div class="sidebar-brand">
    <a href="<?= e(appUrl('index.php')) ?>" class="brand-link">
      <img src="<?= e(appUrl('assets/img/logo-siprodi.png')) ?>" alt="Logo SIPRODI" width="44" height="44" class="brand-logo-img">
      <span class="brand-text">
        <span class="brand-title">SIPRODI</span>
        <span class="brand-subtitle">Sistem Informasi Program Studi</span>
      </span>
    </a>
    <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" title="Ciutkan / Luaskan Sidebar" aria-label="Toggle Sidebar">
      <i data-lucide="panel-left-close" class="sidebar-icon" style="width:15px;height:15px;"></i>
    </button>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Utama</div>
    <a href="<?= e(appUrl('index.php')) ?>" class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
      <i data-lucide="layout-dashboard" class="sidebar-icon"></i>
      <span class="sidebar-label"><?= $isAdminNav ? 'Dashboard Admin' : 'Dashboard' ?></span>
    </a>

    <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="sidebar-link <?= $activePage === 'permintaan' ? 'active' : '' ?>">
      <i data-lucide="inbox" class="sidebar-icon"></i>
      <span class="sidebar-label"><?= $isAdminNav ? 'Kelola Pengajuan' : 'Pengajuan Layanan' ?></span>
      <?php if ($pendingPermintaanCount > 0 && $isAdminNav): ?>
        <span class="badge rounded-pill text-bg-warning" style="font-size:10px;"><?= $pendingPermintaanCount ?></span>
      <?php endif; ?>
    </a>

    <?php if ($isStaffNav): ?>
      <!-- Data Master Submenu (Administrator & Dosen) -->
      <button type="button"
        class="sidebar-group-toggle <?= $isMasterOpen ? 'text-white' : '' ?>"
        data-bs-toggle="collapse"
        data-bs-target="#submenuMaster"
        aria-expanded="<?= $isMasterOpen ? 'true' : 'false' ?>">
        <i data-lucide="database" class="sidebar-icon"></i>
        <span class="sidebar-label">Data Master</span>
        <i data-lucide="chevron-right" class="sidebar-chevron"></i>
      </button>
      <div class="collapse sidebar-submenu <?= $isMasterOpen ? 'show' : '' ?>" id="submenuMaster">
        <?php if ($isAdminNav): ?>
          <a href="<?= e(appUrl('pages/master.php')) ?>" class="sidebar-sublink <?= $activePage === 'master' ? 'active' : '' ?>">
            <span>Prodi &amp; Referensi</span>
          </a>
        <?php endif; ?>
        <a href="<?= e(appUrl('pages/mahasiswa.php')) ?>" class="sidebar-sublink <?= $activePage === 'mahasiswa' ? 'active' : '' ?>">
          <span>Mahasiswa</span>
        </a>
        <a href="<?= e(appUrl('pages/dosen.php')) ?>" class="sidebar-sublink <?= $activePage === 'dosen' ? 'active' : '' ?>">
          <span>Dosen</span>
        </a>
      </div>
    <?php endif; ?>

    <div class="nav-section-label">Akademik &amp; Kemahasiswaan</div>
    <a href="<?= e(appUrl('pages/skripsi.php')) ?>" class="sidebar-link <?= $activePage === 'skripsi' ? 'active' : '' ?>">
      <i data-lucide="book-open-check" class="sidebar-icon"></i>
      <span class="sidebar-label">Bimbingan Skripsi</span>
    </a>
    <a href="<?= e(appUrl('pages/validasi.php')) ?>" class="sidebar-link <?= $activePage === 'validasi' ? 'active' : '' ?>">
      <i data-lucide="shield-check" class="sidebar-icon"></i>
      <span class="sidebar-label">Validasi Penelitian</span>
    </a>
    <a href="<?= e(appUrl('pages/kompetisi.php')) ?>" class="sidebar-link <?= $activePage === 'kompetisi' ? 'active' : '' ?>">
      <i data-lucide="trophy" class="sidebar-icon"></i>
      <span class="sidebar-label">Kompetisi Mahasiswa</span>
    </a>

    <div class="nav-section-label">Sarana &amp; Prasarana</div>
    <a href="<?= e(appUrl('pages/inventaris.php')) ?>" class="sidebar-link <?= $activePage === 'inventaris' ? 'active' : '' ?>">
      <i data-lucide="boxes" class="sidebar-icon"></i>
      <span class="sidebar-label">Inventaris</span>
    </a>
    <a href="<?= e(appUrl('pages/peminjaman.php')) ?>" class="sidebar-link <?= $activePage === 'peminjaman' ? 'active' : '' ?>">
      <i data-lucide="arrow-left-right" class="sidebar-icon"></i>
      <span class="sidebar-label">Peminjaman</span>
    </a>

    <?php if ($isStaffNav): ?>
      <div class="nav-section-label">Mutu, Riset &amp; Lulusan</div>
      <?php if ($isAdminNav): ?>
        <a href="<?= e(appUrl('pages/akreditasi.php')) ?>" class="sidebar-link <?= $activePage === 'akreditasi' ? 'active' : '' ?>">
          <i data-lucide="award" class="sidebar-icon"></i>
          <span class="sidebar-label">Akreditasi</span>
        </a>
      <?php endif; ?>
      <a href="<?= e(appUrl('pages/penelitian.php')) ?>" class="sidebar-link <?= $activePage === 'penelitian' ? 'active' : '' ?>">
        <i data-lucide="flask-conical" class="sidebar-icon"></i>
        <span class="sidebar-label">Penelitian dan Publikasi</span>
      </a>
      <a href="<?= e(appUrl('pages/kelulusan.php')) ?>" class="sidebar-link <?= $activePage === 'kelulusan' ? 'active' : '' ?>">
        <i data-lucide="graduation-cap" class="sidebar-icon"></i>
        <span class="sidebar-label">Data Kelulusan</span>
      </a>
    <?php endif; ?>

    <div class="nav-section-label">Informasi &amp; Tata Kelola</div>
    <a href="<?= e(appUrl('pages/kegiatan.php')) ?>" class="sidebar-link <?= $activePage === 'kegiatan' ? 'active' : '' ?>">
      <i data-lucide="calendar-days" class="sidebar-icon"></i>
      <span class="sidebar-label">Kegiatan Program Studi</span>
    </a>
    <a href="<?= e(appUrl('pages/pengumuman.php')) ?>" class="sidebar-link <?= $activePage === 'pengumuman' ? 'active' : '' ?>">
      <i data-lucide="megaphone" class="sidebar-icon"></i>
      <span class="sidebar-label">Pengumuman</span>
    </a>
    <?php if ($isStaffNav): ?>
      <a href="<?= e(appUrl('pages/laporan.php')) ?>" class="sidebar-link <?= $activePage === 'laporan' ? 'active' : '' ?>">
        <i data-lucide="bar-chart-3" class="sidebar-icon"></i>
        <span class="sidebar-label">Laporan</span>
      </a>
    <?php endif; ?>
    <?php if ($isAdminNav): ?>
      <a href="<?= e(appUrl('pages/aktivitas.php')) ?>" class="sidebar-link <?= $activePage === 'aktivitas' ? 'active' : '' ?>">
        <i data-lucide="activity" class="sidebar-icon"></i>
        <span class="sidebar-label">Log Aktivitas</span>
      </a>
    <?php endif; ?>
    <a href="<?= e(appUrl('pages/pengaturan.php')) ?>" class="sidebar-link <?= $activePage === 'pengaturan' ? 'active' : '' ?>">
      <i data-lucide="settings" class="sidebar-icon"></i>
      <span class="sidebar-label"><?= $isAdminNav ? 'Pengaturan & Pengguna' : 'Profil & Kata Sandi' ?></span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-footer-text">
      <div class="fw-semibold text-white" style="font-size:12px;">FPMIPA · UPI</div>
      <div style="font-size:11px;opacity:0.7;">Enterprise Academic v2.0</div>
    </div>
    <a href="<?= e(appUrl('logout.php')) ?>" class="text-white-50" title="Keluar" aria-label="Keluar">
      <i data-lucide="log-out" style="width:16px;height:16px;"></i>
    </a>
  </div>
</aside>
