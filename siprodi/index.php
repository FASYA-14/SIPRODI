<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = currentUser();
$uid = (int) ($user['id_pengguna'] ?? 0);
$isAdmin = isAdminUser();

$pageTitle = $isAdmin ? 'Dashboard Administrator' : 'Portal Akademik';
$activePage = 'dashboard';
$breadcrumbs = [['label' => $pageTitle, 'url' => null]];

// Data umum: Pengumuman & Jadwal terdekat
$pengumumanList = $pdo->query("
    SELECT pg.*, pr.nama_prodi
    FROM pengumuman pg
    JOIN prodi pr ON pg.id_prodi = pr.id_prodi
    ORDER BY pg.tanggal_publikasi DESC, pg.id_pengumuman DESC
    LIMIT 4
")->fetchAll();

$jadwalBimbingan = $pdo->query("
    SELECT bb.id_booking, bb.waktu_booking, bb.status_booking,
           s.judul, m.nama AS nama_mahasiswa, m.nim, d.nama AS nama_dosen
    FROM booking_bimbingan bb
    JOIN skripsi s ON bb.id_skripsi = s.id_skripsi
    JOIN mahasiswa m ON s.nim = m.nim
    JOIN dosen d ON bb.nidn = d.nidn
    WHERE bb.status_booking IN ('Menunggu','Disetujui')
    ORDER BY bb.waktu_booking ASC
    LIMIT 4
")->fetchAll();

$kegiatanMendatang = $pdo->query("
    SELECT kp.nama_kegiatan, kp.tanggal_kegiatan, p.nama_prodi
    FROM kegiatan_prodi kp
    JOIN prodi p ON kp.id_prodi = p.id_prodi
    ORDER BY kp.tanggal_kegiatan DESC
    LIMIT 3
")->fetchAll();

if ($isAdmin) {
    // Administrator Control Center Metrics (100% Aktual dari Database)
    $totalMahasiswa = (int) $pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
    $totalDosen = (int) $pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
    $skripsiAktif = (int) $pdo->query("SELECT COUNT(*) FROM skripsi WHERE status <> 'Selesai'")->fetchColumn();
    $pengajuanMenunggu = (int) $pdo->query("SELECT COUNT(*) FROM permintaan_layanan WHERE status IN ('Menunggu Persetujuan','Memerlukan Perbaikan')")->fetchColumn();
    $kompetisiTotal = (int) $pdo->query("SELECT COUNT(*) FROM kompetisi")->fetchColumn();

    $statusOrder = ['Diajukan', 'Berjalan', 'Revisi', 'Selesai'];
    $statusCountsRaw = $pdo->query("SELECT status, COUNT(*) AS jml FROM skripsi GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $skripsiStatusLabels = $statusOrder;
    $skripsiStatusData = array_map(static fn($st) => (int) ($statusCountsRaw[$st] ?? 0), $statusOrder);
    $totalSkripsi = array_sum($skripsiStatusData);

    $activityRows = $pdo->query("
        SELECT ym,
               SUM(bimbingan_cnt) AS bimbingan_cnt,
               SUM(validasi_cnt) AS validasi_cnt,
               SUM(pinjam_cnt) AS pinjam_cnt
        FROM (
            SELECT DATE_FORMAT(tanggal, '%Y-%m-%d') AS ym, COUNT(*) AS bimbingan_cnt, 0 AS validasi_cnt, 0 AS pinjam_cnt FROM bimbingan GROUP BY ym
            UNION ALL
            SELECT DATE_FORMAT(tanggal_pengajuan, '%Y-%m-%d') AS ym, 0, COUNT(*), 0 FROM pengajuan_validasi GROUP BY ym
            UNION ALL
            SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m-%d') AS ym, 0, 0, COUNT(*) FROM peminjaman GROUP BY ym
        ) t
        GROUP BY ym
        ORDER BY ym DESC
        LIMIT 8
    ")->fetchAll();
    $activityRows = array_reverse($activityRows);

    $actLabels = [];
    $actBimbingan = [];
    $actValidasi = [];
    $actPinjam = [];
    foreach ($activityRows as $r) {
        $actLabels[] = formatTanggal($r['ym']);
        $actBimbingan[] = (int) $r['bimbingan_cnt'];
        $actValidasi[] = (int) $r['validasi_cnt'];
        $actPinjam[] = (int) $r['pinjam_cnt'];
    }

    $totalTimKompetisi = (int) $pdo->query("SELECT COUNT(*) FROM tim_kompetisi")->fetchColumn();
    $totalPesertaTim = (int) $pdo->query("SELECT COUNT(DISTINCT nim) FROM anggota_tim")->fetchColumn();
    $totalMenang = (int) $pdo->query("SELECT COUNT(*) FROM hasil_kompetisi WHERE status_menang = 1")->fetchColumn();

    $kompetisiByKategori = $pdo->query("
        SELECT kk.nama_kategori,
               COUNT(DISTINCT tk.id_tim) AS jml_tim,
               SUM(CASE WHEN hk.status_menang = 1 THEN 1 ELSE 0 END) AS jml_juara
        FROM kategori_kompetisi kk
        LEFT JOIN kompetisi k ON kk.id_kategori = k.id_kategori
        LEFT JOIN tim_kompetisi tk ON k.id_kompetisi = tk.id_kompetisi
        LEFT JOIN hasil_kompetisi hk ON tk.id_tim = hk.id_tim
        GROUP BY kk.id_kategori, kk.nama_kategori
        ORDER BY jml_tim DESC, kk.nama_kategori ASC
    ")->fetchAll();

    $prestasiTerbaru = $pdo->query("
        SELECT tk.nama_tim, k.nama_lomba, hk.peringkat, hk.status_menang
        FROM hasil_kompetisi hk
        JOIN tim_kompetisi tk ON hk.id_tim = tk.id_tim
        JOIN kompetisi k ON tk.id_kompetisi = k.id_kompetisi
        ORDER BY hk.status_menang DESC, hk.id_hasil DESC
        LIMIT 4
    ")->fetchAll();

    // Antrean Pengajuan Pengguna Terbaru untuk Administrator
    $antreanPengajuan = $pdo->query("
        SELECT id_permintaan, nama_pemohon, email_pemohon, jenis_layanan, judul_permintaan, status, created_at
        FROM permintaan_layanan
        ORDER BY FIELD(status, 'Menunggu Persetujuan', 'Memerlukan Perbaikan', 'Sedang Ditinjau', 'Disetujui', 'Selesai', 'Ditolak'), created_at DESC
        LIMIT 5
    ")->fetchAll();

    // Recent User & Admin Activities
    $logTerbaru = $pdo->query("
        SELECT nama_aktor, peran_aktor, aktivitas, detail, created_at
        FROM log_aktivitas
        ORDER BY id_log DESC
        LIMIT 6
    ")->fetchAll();
} else {
    // Portal Pengguna (Mahasiswa / Dosen)
    $stMyCounts = $pdo->prepare("SELECT status, COUNT(*) FROM permintaan_layanan WHERE id_pengguna = ? GROUP BY status");
    $stMyCounts->execute([$uid]);
    $myCounts = $stMyCounts->fetchAll(PDO::FETCH_KEY_PAIR);

    $myTotal = array_sum(array_map('intval', $myCounts));
    $myMenunggu = (int) ($myCounts['Menunggu Persetujuan'] ?? 0) + (int) ($myCounts['Sedang Ditinjau'] ?? 0);
    $myPerbaikan = (int) ($myCounts['Memerlukan Perbaikan'] ?? 0);
    $mySelesai = (int) ($myCounts['Disetujui'] ?? 0) + (int) ($myCounts['Selesai'] ?? 0);

    $stMyList = $pdo->prepare("
        SELECT id_permintaan, jenis_layanan, judul_permintaan, status, catatan_admin, updated_at
        FROM permintaan_layanan
        WHERE id_pengguna = ?
        ORDER BY updated_at DESC
        LIMIT 6
    ");
    $stMyList->execute([$uid]);
    $myPengajuan = $stMyList->fetchAll();

    $stNotif = $pdo->prepare("
        SELECT judul, pesan, tautan, tone, created_at
        FROM notifikasi_sistem
        WHERE id_pengguna_tujuan = ?
        ORDER BY id_notifikasi DESC
        LIMIT 5
    ");
    $stNotif->execute([$uid]);
    $myNotifs = $stNotif->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!empty($_SESSION['pending_verify_url']) && empty($user['email_verified'])): ?>
  <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" style="border-radius:12px;">
    <div style="font-size:13.5px;">
      <strong>Verifikasi Email Diperlukan:</strong> Email <code><?= e($user['email']) ?></code> belum terverifikasi.
    </div>
    <a href="<?= e($_SESSION['pending_verify_url']) ?>" class="btn btn-siprodi-primary btn-sm">Verifikasi Sekarang</a>
  </div>
<?php endif; ?>

<!-- Welcome Header -->
<section class="welcome-panel">
  <div>
    <div class="welcome-eyebrow">
      <i data-lucide="sparkles" style="width:13px;height:13px;"></i>
      <span><?= e($user['active_role'] ?? 'Pengguna') ?> · Tahun Akademik 2026/2027</span>
    </div>
    <h1 class="welcome-title">Selamat datang, <?= e($user['nama_lengkap'] ?? 'Pengguna') ?></h1>
    <p class="welcome-desc">
      <?= $isAdmin
        ? 'Pusat kendali Administrator SIPRODI: pantau pengajuan pengguna, setujui atau tolak permintaan, dan kelola data akademik.'
        : 'Portal layanan akademik SIPRODI: ajukan permohonan, lampirkan dokumen, dan pantau keputusan Administrator secara real-time.' ?>
    </p>
  </div>
  <div class="quick-actions-row">
    <?php if ($isAdmin): ?>
      <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="btn btn-siprodi-primary">
        <i data-lucide="inbox" style="width:15px;height:15px;"></i>
        Kelola Pengajuan (<?= $pengajuanMenunggu ?>)
      </a>
      <a href="<?= e(appUrl('pages/pengaturan.php')) ?>" class="btn btn-siprodi-outline">
        <i data-lucide="users-cog" style="width:15px;height:15px;"></i>
        Pengguna &amp; Role
      </a>
      <a href="<?= e(appUrl('pages/aktivitas.php')) ?>" class="btn btn-siprodi-outline">
        <i data-lucide="activity" style="width:15px;height:15px;"></i>
        Log Aktivitas
      </a>
      <a href="<?= e(appUrl('pages/laporan.php')) ?>" class="btn btn-siprodi-outline">
        <i data-lucide="bar-chart-3" style="width:15px;height:15px;"></i>
        Laporan
      </a>
    <?php else: ?>
      <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="btn btn-siprodi-primary">
        <i data-lucide="plus" style="width:15px;height:15px;"></i>
        Kirim Pengajuan Baru
      </a>
      <a href="<?= e(appUrl('pages/skripsi.php')) ?>" class="btn btn-siprodi-outline">
        <i data-lucide="book-open-check" style="width:15px;height:15px;"></i>
        Bimbingan Skripsi
      </a>
      <a href="<?= e(appUrl('pages/peminjaman.php')) ?>" class="btn btn-siprodi-outline">
        <i data-lucide="arrow-left-right" style="width:15px;height:15px;"></i>
        Peminjaman Sarana
      </a>
    <?php endif; ?>
  </div>
</section>

<?php if ($isAdmin): ?>
  <!-- ==================== ADMINISTRATOR CONTROL CENTER ==================== -->
  <section class="kpi-grid" aria-label="Ringkasan Statistik">
    <a href="<?= e(appUrl('pages/mahasiswa.php')) ?>" class="kpi-card text-decoration-none">
      <div class="kpi-top">
        <span class="kpi-label">Total Mahasiswa</span>
        <span class="kpi-icon"><i data-lucide="users" style="width:17px;height:17px;"></i></span>
      </div>
      <div class="kpi-value"><?= number_format($totalMahasiswa) ?></div>
      <div class="kpi-meta">Terdaftar lintas program studi</div>
    </a>

    <a href="<?= e(appUrl('pages/dosen.php')) ?>" class="kpi-card text-decoration-none">
      <div class="kpi-top">
        <span class="kpi-label">Total Dosen</span>
        <span class="kpi-icon"><i data-lucide="user-check" style="width:17px;height:17px;"></i></span>
      </div>
      <div class="kpi-value"><?= number_format($totalDosen) ?></div>
      <div class="kpi-meta">Pembimbing &amp; validator aktif</div>
    </a>

    <a href="<?= e(appUrl('pages/skripsi.php')) ?>" class="kpi-card text-decoration-none">
      <div class="kpi-top">
        <span class="kpi-label">Skripsi Aktif</span>
        <span class="kpi-icon"><i data-lucide="book-open-check" style="width:17px;height:17px;"></i></span>
      </div>
      <div class="kpi-value"><?= number_format($skripsiAktif) ?></div>
      <div class="kpi-meta">Dari <?= $totalSkripsi ?> total topik skripsi</div>
    </a>

    <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="kpi-card text-decoration-none">
      <div class="kpi-top">
        <span class="kpi-label">Pengajuan Masuk</span>
        <span class="kpi-icon" style="background:var(--warning-soft);color:#B45309;"><i data-lucide="inbox" style="width:17px;height:17px;"></i></span>
      </div>
      <div class="kpi-value"><?= number_format($pengajuanMenunggu) ?></div>
      <div class="kpi-meta">Menunggu ACC / tindak lanjut</div>
    </a>

    <a href="<?= e(appUrl('pages/kompetisi.php')) ?>" class="kpi-card text-decoration-none">
      <div class="kpi-top">
        <span class="kpi-label">Kompetisi Mahasiswa</span>
        <span class="kpi-icon" style="background:var(--success-soft);color:var(--success);"><i data-lucide="trophy" style="width:17px;height:17px;"></i></span>
      </div>
      <div class="kpi-value"><?= number_format($kompetisiTotal) ?></div>
      <div class="kpi-meta"><?= $totalMenang ?> juara dari <?= $totalTimKompetisi ?> tim</div>
    </a>
  </section>

  <!-- Antrean Pengajuan Pengguna untuk ACC Admin -->
  <section class="enterprise-card mb-4">
    <div class="enterprise-card-header">
      <div>
        <h2 class="enterprise-card-title">Pengajuan Pengguna Terbaru (Menunggu Keputusan Admin)</h2>
        <p class="enterprise-card-subtitle">Tinjau lampiran, berikan ACC, minta perbaikan, atau tolak pengajuan pengguna</p>
      </div>
      <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="btn btn-siprodi-primary btn-sm">Buka Pusat Pengajuan</a>
    </div>
    <?php if (empty($antreanPengajuan)): ?>
      <div class="empty-state py-4">
        <div class="empty-state-title">Belum Ada Pengajuan Pengguna</div>
      </div>
    <?php else: ?>
      <div class="table-responsive-siprodi">
        <table class="siprodi-table">
          <thead>
            <tr>
              <th>Pemohon</th>
              <th>Layanan &amp; Judul</th>
              <th>Tanggal</th>
              <th>Status</th>
              <th class="text-end">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($antreanPengajuan as $ap): ?>
              <tr>
                <td><?= userAvatar($ap['nama_pemohon'], $ap['email_pemohon']) ?></td>
                <td>
                  <span class="badge bg-light text-dark border mb-1"><?= e($ap['jenis_layanan']) ?></span>
                  <div class="cell-primary"><?= e($ap['judul_permintaan']) ?></div>
                </td>
                <td class="tabular-nums"><?= formatTanggal($ap['created_at'], true) ?></td>
                <td><?= statusBadge($ap['status']) ?></td>
                <td class="text-end">
                  <a href="<?= e(appUrl('pages/permintaan.php?detail=' . (int) $ap['id_permintaan'])) ?>" class="btn btn-siprodi-outline btn-sm">Tinjau &amp; Proses</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <!-- Primary Analytics Charts Row -->
  <section class="row g-4 mb-4">
    <div class="col-lg-8">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Grafik Aktivitas Akademik</h2>
            <p class="enterprise-card-subtitle">Tren aktivitas bimbingan skripsi, pengajuan validasi, dan peminjaman sarana</p>
          </div>
          <a href="<?= e(appUrl('pages/laporan.php')) ?>" class="btn btn-siprodi-outline btn-sm">Detail Analitik</a>
        </div>
        <div class="enterprise-card-body">
          <div style="height:280px;position:relative;">
            <canvas id="academicActivityChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Distribusi Status Skripsi</h2>
            <p class="enterprise-card-subtitle">Proporsi tahapan tugas akhir mahasiswa</p>
          </div>
          <a href="<?= e(appUrl('pages/skripsi.php')) ?>" class="btn btn-siprodi-outline btn-sm">Lihat</a>
        </div>
        <div class="enterprise-card-body d-flex flex-column justify-content-between">
          <div style="height:205px;position:relative;">
            <canvas id="thesisStatusChart"></canvas>
          </div>
          <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
            <?php foreach ($skripsiStatusLabels as $idx => $lbl): ?>
              <span class="badge bg-light text-dark border fw-medium" style="font-size:11.5px;">
                <?= e($lbl) ?>: <strong class="tabular-nums"><?= $skripsiStatusData[$idx] ?></strong>
              </span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Statistik Kompetisi Mahasiswa -->
  <section class="enterprise-card mb-4">
    <div class="enterprise-card-header">
      <div>
        <h2 class="enterprise-card-title">Statistik Kompetisi Mahasiswa</h2>
        <p class="enterprise-card-subtitle">Partisipasi tim, sebaran kategori lomba, dan capaian juara mahasiswa</p>
      </div>
      <a href="<?= e(appUrl('pages/kompetisi.php')) ?>" class="btn btn-siprodi-outline btn-sm">Kelola Kompetisi</a>
    </div>
    <div class="enterprise-card-body">
      <div class="row g-4 align-items-center">
        <div class="col-lg-5">
          <div class="row g-3 mb-3">
            <div class="col-4">
              <div class="p-3 rounded-3 border bg-light">
                <div class="text-secondary" style="font-size:11.5px;">Total Tim</div>
                <div class="fw-bold tabular-nums" style="font-size:22px;"><?= $totalTimKompetisi ?></div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded-3 border bg-light">
                <div class="text-secondary" style="font-size:11.5px;">Mahasiswa</div>
                <div class="fw-bold tabular-nums" style="font-size:22px;"><?= $totalPesertaTim ?></div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded-3 border" style="background:var(--success-soft);border-color:#BBF7D0!important;">
                <div style="font-size:11.5px;color:#15803D;">Meraih Juara</div>
                <div class="fw-bold tabular-nums" style="font-size:22px;color:#15803D;"><?= $totalMenang ?></div>
              </div>
            </div>
          </div>

          <div class="d-flex flex-column gap-2">
            <?php foreach ($prestasiTerbaru as $pr): ?>
              <div class="d-flex align-items-center justify-content-between p-2.5 px-3 rounded-3 border" style="border-color:var(--border-color)!important;">
                <div class="min-w-0">
                  <div class="fw-semibold text-truncate" style="font-size:13px;"><?= e($pr['nama_tim']) ?></div>
                  <div class="text-secondary text-truncate" style="font-size:12px;"><?= e($pr['nama_lomba']) ?></div>
                </div>
                <span class="siprodi-badge <?= (int) $pr['status_menang'] === 1 ? 'badge-success' : 'badge-neutral' ?> ms-2"><?= e($pr['peringkat']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="col-lg-7">
          <div style="height:245px;position:relative;">
            <canvas id="competitionStatsChart"></canvas>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Bottom Operational Grid: Upcoming Schedules, Audit Log, Announcements -->
  <section class="row g-4">
    <div class="col-xl-5">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Upcoming Schedules</h2>
            <p class="enterprise-card-subtitle">Jadwal booking bimbingan &amp; agenda prodi</p>
          </div>
          <a href="<?= e(appUrl('pages/skripsi.php?tab=booking')) ?>" class="btn btn-siprodi-outline btn-sm">Kelola</a>
        </div>
        <div class="enterprise-card-body">
          <div class="timeline-list">
            <?php foreach ($jadwalBimbingan as $jb): ?>
              <div class="timeline-item align-items-start justify-content-between">
                <div class="d-flex gap-3 min-w-0">
                  <div class="timeline-marker"></div>
                  <div class="min-w-0">
                    <div class="cell-primary text-truncate"><?= e($jb['nama_mahasiswa']) ?></div>
                    <div class="cell-secondary text-truncate" style="max-width:250px;"><?= e($jb['judul']) ?></div>
                    <div class="cell-secondary">Pembimbing: <?= e($jb['nama_dosen']) ?> · <?= formatTanggal($jb['waktu_booking'], true) ?></div>
                  </div>
                </div>
                <div class="ms-2 flex-shrink-0"><?= statusBadge($jb['status_booking']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Recent Activities &amp; Audit</h2>
            <p class="enterprise-card-subtitle">Aktivitas pengguna &amp; tindakan administrator</p>
          </div>
          <a href="<?= e(appUrl('pages/aktivitas.php')) ?>" class="btn btn-siprodi-outline btn-sm">Semua</a>
        </div>
        <div class="enterprise-card-body">
          <?php if (empty($logTerbaru)): ?>
            <div class="text-secondary text-center py-4">Belum ada aktivitas tercatat.</div>
          <?php else: ?>
            <div class="timeline-list">
              <?php foreach ($logTerbaru as $lg): ?>
                <div class="timeline-item">
                  <span class="timeline-marker" style="background:var(--secondary-blue);"></span>
                  <div class="min-w-0 flex-grow-1">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                      <span class="fw-semibold text-primary" style="font-size:11.5px;"><?= e($lg['peran_aktor']) ?></span>
                      <span class="text-secondary" style="font-size:11px;"><?= formatTanggal($lg['created_at'], true) ?></span>
                    </div>
                    <div class="fw-semibold text-truncate" style="font-size:13px;"><?= e($lg['nama_aktor']) ?> — <?= e($lg['aktivitas']) ?></div>
                    <div class="text-secondary text-truncate" style="font-size:12px;"><?= e($lg['detail'] ?: '-') ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-xl-3">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Latest Announcements</h2>
            <p class="enterprise-card-subtitle">Pengumuman resmi prodi</p>
          </div>
          <a href="<?= e(appUrl('pages/pengumuman.php')) ?>" class="btn btn-siprodi-outline btn-sm">Semua</a>
        </div>
        <div class="enterprise-card-body">
          <div class="d-flex flex-column gap-3">
            <?php foreach ($pengumumanList as $pg): ?>
              <div class="p-3 rounded-3 border" style="background:var(--surface-muted);border-color:var(--border-color)!important;">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                  <span class="siprodi-badge badge-info" style="font-size:11px;padding:2px 8px;"><?= e($pg['nama_prodi']) ?></span>
                  <span class="text-secondary" style="font-size:11px;"><?= formatTanggal($pg['tanggal_publikasi']) ?></span>
                </div>
                <div class="fw-semibold mb-1" style="font-size:13px;line-height:1.4;"><?= e($pg['judul']) ?></div>
                <div class="text-secondary" style="font-size:12px;line-height:1.45;"><?= e(mb_strimwidth((string) $pg['isi'], 0, 88, '...')) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

<?php else: ?>
  <!-- ==================== PORTAL PENGGUNA (MAHASISWA / DOSEN) ==================== -->
  <section class="row g-3 mb-4">
    <div class="col-md-3 col-6">
      <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Total Pengajuan Saya</span><span class="kpi-icon"><i data-lucide="inbox" style="width:17px;height:17px;"></i></span></div>
        <div class="kpi-value"><?= $myTotal ?></div>
        <div class="kpi-meta">Semua layanan diajukan</div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Menunggu / Ditinjau</span><span class="kpi-icon" style="background:var(--info-soft);color:var(--secondary-blue);"><i data-lucide="clock" style="width:17px;height:17px;"></i></span></div>
        <div class="kpi-value"><?= $myMenunggu ?></div>
        <div class="kpi-meta">Sedang diproses admin</div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Perlu Perbaikan</span><span class="kpi-icon" style="background:var(--warning-soft);color:#B45309;"><i data-lucide="alert-circle" style="width:17px;height:17px;"></i></span></div>
        <div class="kpi-value"><?= $myPerbaikan ?></div>
        <div class="kpi-meta">Menunggu revisi Anda</div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Disetujui / Selesai</span><span class="kpi-icon" style="background:var(--success-soft);color:var(--success);"><i data-lucide="check-circle-2" style="width:17px;height:17px;"></i></span></div>
        <div class="kpi-value"><?= $mySelesai ?></div>
        <div class="kpi-meta">Telah di-ACC Administrator</div>
      </div>
    </div>
  </section>

  <section class="row g-4">
    <div class="col-lg-7">
      <div class="enterprise-card h-100">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Status Pengajuan Saya</h2>
            <p class="enterprise-card-subtitle">Pantau proses persetujuan &amp; tanggapan administrator</p>
          </div>
          <a href="<?= e(appUrl('pages/permintaan.php')) ?>" class="btn btn-siprodi-primary btn-sm">+ Ajukan Layanan</a>
        </div>
        <?php if (empty($myPengajuan)): ?>
          <div class="empty-state py-4">
            <div class="empty-state-title">Belum Ada Pengajuan</div>
            <div class="empty-state-desc">Klik tombol di atas untuk mengajukan layanan atau mengirim permintaan ke Administrator.</div>
          </div>
        <?php else: ?>
          <div class="table-responsive-siprodi">
            <table class="siprodi-table">
              <thead>
                <tr>
                  <th>Layanan &amp; Judul</th>
                  <th>Status</th>
                  <th>Diperbarui</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($myPengajuan as $mp): ?>
                  <tr>
                    <td>
                      <span class="badge bg-light text-dark border mb-1"><?= e($mp['jenis_layanan']) ?></span>
                      <div class="cell-primary"><?= e($mp['judul_permintaan']) ?></div>
                      <?php if (!empty($mp['catatan_admin'])): ?>
                        <div class="cell-secondary">Catatan Admin: <?= e($mp['catatan_admin']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td><?= statusBadge($mp['status']) ?></td>
                    <td class="tabular-nums"><?= formatTanggal($mp['updated_at'], true) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="enterprise-card mb-4">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Notifikasi Terbaru</h2>
            <p class="enterprise-card-subtitle">Pembaruan status dari Administrator</p>
          </div>
        </div>
        <div class="enterprise-card-body">
          <?php if (empty($myNotifs)): ?>
            <div class="text-secondary text-center py-3" style="font-size:13px;">Belum ada notifikasi keputusan baru.</div>
          <?php else: ?>
            <div class="timeline-list">
              <?php foreach ($myNotifs as $mn): ?>
                <a href="<?= e(appUrl($mn['tautan'])) ?>" class="timeline-item text-decoration-none">
                  <span class="timeline-marker"></span>
                  <div class="min-w-0">
                    <div class="fw-semibold text-dark" style="font-size:13px;"><?= e($mn['judul']) ?></div>
                    <div class="text-secondary" style="font-size:12px;"><?= e($mn['pesan']) ?></div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="enterprise-card">
        <div class="enterprise-card-header">
          <div>
            <h2 class="enterprise-card-title">Pengumuman Terbaru</h2>
          </div>
          <a href="<?= e(appUrl('pages/pengumuman.php')) ?>" class="btn btn-siprodi-outline btn-sm">Semua</a>
        </div>
        <div class="enterprise-card-body">
          <div class="d-flex flex-column gap-2">
            <?php foreach (array_slice($pengumumanList, 0, 3) as $pg): ?>
              <div class="p-2.5 rounded-3 border bg-light">
                <div class="fw-semibold" style="font-size:13px;"><?= e($pg['judul']) ?></div>
                <div class="text-secondary" style="font-size:11.5px;"><?= e($pg['nama_prodi']) ?> · <?= formatTanggal($pg['tanggal_publikasi']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php
if ($isAdmin) {
    $compLabels = array_column($kompetisiByKategori, 'nama_kategori');
    $compTim = array_map(static fn($r) => (int) $r['jml_tim'], $kompetisiByKategori);
    $compJuara = array_map(static fn($r) => (int) $r['jml_juara'], $kompetisiByKategori);

    $chartPayload = json_encode([
        'actLabels' => $actLabels,
        'actBimbingan' => $actBimbingan,
        'actValidasi' => $actValidasi,
        'actPinjam' => $actPinjam,
        'skripsiLabels' => $skripsiStatusLabels,
        'skripsiData' => $skripsiStatusData,
        'compLabels' => $compLabels,
        'compTim' => $compTim,
        'compJuara' => $compJuara,
    ], JSON_UNESCAPED_UNICODE);

    $extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function() {
  const data = {$chartPayload};
  Chart.defaults.font.family = "'Inter', sans-serif";
  Chart.defaults.color = '#718096';

  const actCanvas = document.getElementById('academicActivityChart');
  if (actCanvas) {
    new Chart(actCanvas, {
      type: 'bar',
      data: {
        labels: data.actLabels,
        datasets: [
          { label: 'Bimbingan Skripsi', data: data.actBimbingan, backgroundColor: '#244B9B', borderRadius: 6, barPercentage: 0.72 },
          { label: 'Validasi Penelitian', data: data.actValidasi, backgroundColor: '#3978D7', borderRadius: 6, barPercentage: 0.72 },
          { label: 'Peminjaman Sarana', data: data.actPinjam, backgroundColor: '#94B8EB', borderRadius: 6, barPercentage: 0.72 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle' } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEF2F8' } } }
      }
    });
  }

  const thesisCanvas = document.getElementById('thesisStatusChart');
  if (thesisCanvas) {
    new Chart(thesisCanvas, {
      type: 'doughnut',
      data: {
        labels: data.skripsiLabels,
        datasets: [{ data: data.skripsiData, backgroundColor: ['#F59E0B', '#3978D7', '#244B9B', '#16A34A'], borderWidth: 2, borderColor: '#FFFFFF' }]
      },
      options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { display: false } } }
    });
  }

  const compCanvas = document.getElementById('competitionStatsChart');
  if (compCanvas) {
    new Chart(compCanvas, {
      type: 'bar',
      data: {
        labels: data.compLabels,
        datasets: [
          { label: 'Total Tim', data: data.compTim, backgroundColor: '#3978D7', borderRadius: 6 },
          { label: 'Tim Juara', data: data.compJuara, backgroundColor: '#16A34A', borderRadius: 6 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle' } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEF2F8' } } }
      }
    });
  }
})();
</script>
HTML;
}

require_once __DIR__ . '/includes/footer.php';
?>
