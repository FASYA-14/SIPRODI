<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$q = trim((string) ($_GET['q'] ?? ''));
$pageTitle = 'Pencarian Global';
$activePage = 'dashboard';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => appUrl('index.php')],
    ['label' => 'Pencarian', 'url' => null],
];

$results = [
    'mahasiswa' => [],
    'dosen' => [],
    'skripsi' => [],
    'inventaris' => [],
    'kompetisi' => [],
    'pengumuman' => [],
];

if ($q !== '') {
    $like = '%' . $q . '%';

    $st = $pdo->prepare("SELECT nim, nama, email, angkatan FROM mahasiswa WHERE nim LIKE ? OR nama LIKE ? OR email LIKE ? LIMIT 8");
    $st->execute([$like, $like, $like]);
    $results['mahasiswa'] = $st->fetchAll();

    $st = $pdo->prepare("SELECT nidn, nama, email FROM dosen WHERE nidn LIKE ? OR nama LIKE ? OR email LIKE ? LIMIT 8");
    $st->execute([$like, $like, $like]);
    $results['dosen'] = $st->fetchAll();

    $st = $pdo->prepare("SELECT s.id_skripsi, s.judul, s.status, m.nama AS mahasiswa FROM skripsi s JOIN mahasiswa m ON s.nim = m.nim WHERE s.judul LIKE ? OR m.nama LIKE ? LIMIT 8");
    $st->execute([$like, $like]);
    $results['skripsi'] = $st->fetchAll();

    $st = $pdo->prepare("SELECT id_barang, kode_barang, nama_barang, kondisi FROM inventaris WHERE kode_barang LIKE ? OR nama_barang LIKE ? LIMIT 8");
    $st->execute([$like, $like]);
    $results['inventaris'] = $st->fetchAll();

    $st = $pdo->prepare("SELECT id_kompetisi, nama_lomba, penyelenggara, tanggal_mulai FROM kompetisi WHERE nama_lomba LIKE ? OR penyelenggara LIKE ? LIMIT 8");
    $st->execute([$like, $like]);
    $results['kompetisi'] = $st->fetchAll();

    $st = $pdo->prepare("SELECT id_pengumuman, judul, tanggal_publikasi FROM pengumuman WHERE judul LIKE ? OR isi LIKE ? LIMIT 8");
    $st->execute([$like, $like]);
    $results['pengumuman'] = $st->fetchAll();
}

$totalFound = array_sum(array_map('count', $results));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">SIPRODI / Pencarian Terintegrasi</div>
    <h1 class="page-title">Hasil Pencarian</h1>
    <p class="page-subtitle">
      <?= $q !== '' ? 'Ditemukan ' . $totalFound . ' hasil untuk kata kunci "' . e($q) . '"' : 'Masukkan kata kunci untuk mencari data lintas modul.' ?>
    </p>
  </div>
</div>

<?php if ($q === '' || $totalFound === 0): ?>
  <div class="enterprise-card">
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="search" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title"><?= $q === '' ? 'Mulai Pencarian Cepat' : 'Tidak Ada Hasil Cocok' ?></div>
      <div class="empty-state-desc">
        <?= $q === '' ? 'Ketik nama mahasiswa, NIM, judul skripsi, kode barang, atau nama kompetisi pada kolom pencarian di atas.' : 'Coba gunakan kata kunci yang lebih singkat atau periksa ejaan Anda.' ?>
      </div>
      <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-siprodi-outline">Kembali ke Dashboard</a>
    </div>
  </div>
<?php else: ?>
  <div class="row g-4">
    <?php if ($results['mahasiswa']): ?>
      <div class="col-lg-6">
        <div class="enterprise-card h-100">
          <div class="enterprise-card-header">
            <h2 class="enterprise-card-title">Mahasiswa (<?= count($results['mahasiswa']) ?>)</h2>
            <a href="<?= e(appUrl('pages/mahasiswa.php?q=' . urlencode($q))) ?>" class="btn btn-siprodi-outline btn-sm">Lihat di Modul</a>
          </div>
          <div class="table-responsive-siprodi">
            <table class="siprodi-table">
              <tbody>
                <?php foreach ($results['mahasiswa'] as $row): ?>
                  <tr>
                    <td>
                      <div class="cell-primary"><?= e($row['nama']) ?></div>
                      <div class="cell-secondary">NIM <?= e($row['nim']) ?> · Angkatan <?= e($row['angkatan']) ?></div>
                    </td>
                    <td class="text-end text-secondary" style="font-size:12px;"><?= e($row['email']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($results['dosen']): ?>
      <div class="col-lg-6">
        <div class="enterprise-card h-100">
          <div class="enterprise-card-header">
            <h2 class="enterprise-card-title">Dosen (<?= count($results['dosen']) ?>)</h2>
            <a href="<?= e(appUrl('pages/dosen.php?q=' . urlencode($q))) ?>" class="btn btn-siprodi-outline btn-sm">Lihat di Modul</a>
          </div>
          <div class="table-responsive-siprodi">
            <table class="siprodi-table">
              <tbody>
                <?php foreach ($results['dosen'] as $row): ?>
                  <tr>
                    <td>
                      <div class="cell-primary"><?= e($row['nama']) ?></div>
                      <div class="cell-secondary">NIDN <?= e($row['nidn']) ?> · <?= e($row['email']) ?></div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($results['skripsi']): ?>
      <div class="col-lg-6">
        <div class="enterprise-card h-100">
          <div class="enterprise-card-header">
            <h2 class="enterprise-card-title">Bimbingan Skripsi (<?= count($results['skripsi']) ?>)</h2>
            <a href="<?= e(appUrl('pages/skripsi.php?q=' . urlencode($q))) ?>" class="btn btn-siprodi-outline btn-sm">Lihat di Modul</a>
          </div>
          <div class="table-responsive-siprodi">
            <table class="siprodi-table">
              <tbody>
                <?php foreach ($results['skripsi'] as $row): ?>
                  <tr>
                    <td>
                      <div class="cell-primary"><?= e($row['judul']) ?></div>
                      <div class="cell-secondary"><?= e($row['mahasiswa']) ?></div>
                    </td>
                    <td class="text-end"><?= statusBadge($row['status']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($results['inventaris']): ?>
      <div class="col-lg-6">
        <div class="enterprise-card h-100">
          <div class="enterprise-card-header">
            <h2 class="enterprise-card-title">Inventaris Sarana (<?= count($results['inventaris']) ?>)</h2>
            <a href="<?= e(appUrl('pages/inventaris.php?q=' . urlencode($q))) ?>" class="btn btn-siprodi-outline btn-sm">Lihat di Modul</a>
          </div>
          <div class="table-responsive-siprodi">
            <table class="siprodi-table">
              <tbody>
                <?php foreach ($results['inventaris'] as $row): ?>
                  <tr>
                    <td>
                      <div class="cell-primary"><?= e($row['nama_barang']) ?></div>
                      <div class="cell-secondary"><?= e($row['kode_barang']) ?></div>
                    </td>
                    <td class="text-end"><?= statusBadge($row['kondisi']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($results['kompetisi'] || $results['pengumuman']): ?>
      <div class="col-12">
        <div class="enterprise-card">
          <div class="enterprise-card-header">
            <h2 class="enterprise-card-title">Kompetisi &amp; Pengumuman</h2>
          </div>
          <div class="table-responsive-siprodi">
            <table class="siprodi-table">
              <tbody>
                <?php foreach ($results['kompetisi'] as $row): ?>
                  <tr>
                    <td><span class="siprodi-badge badge-info">Kompetisi</span></td>
                    <td class="cell-primary"><?= e($row['nama_lomba']) ?></td>
                    <td class="text-secondary"><?= e($row['penyelenggara']) ?></td>
                    <td class="text-end"><a href="<?= e(appUrl('pages/kompetisi.php?q=' . urlencode($q))) ?>" class="btn btn-siprodi-outline btn-sm">Buka</a></td>
                  </tr>
                <?php endforeach; ?>
                <?php foreach ($results['pengumuman'] as $row): ?>
                  <tr>
                    <td><span class="siprodi-badge badge-neutral">Pengumuman</span></td>
                    <td class="cell-primary"><?= e($row['judul']) ?></td>
                    <td class="text-secondary"><?= formatTanggal($row['tanggal_publikasi']) ?></td>
                    <td class="text-end"><a href="<?= e(appUrl('pages/pengumuman.php?q=' . urlencode($q))) ?>" class="btn btn-siprodi-outline btn-sm">Buka</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
