<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$q = trim((string) ($_GET['q'] ?? ''));
$filterPeran = trim((string) ($_GET['peran'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(nama_aktor LIKE ? OR aktivitas LIKE ? OR detail LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($filterPeran !== '') {
    $where[] = "peran_aktor = ?";
    $params[] = $filterPeran;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM log_aktivitas {$whereSql}",
    "SELECT * FROM log_aktivitas {$whereSql} ORDER BY id_log DESC",
    $params,
    $page,
    15
);
$rows = $pagination['rows'];

$pageTitle = 'Log Aktivitas Sistem';
$activePage = 'aktivitas';
$breadcrumbs = [
    ['label' => 'Administrator', 'url' => null],
    ['label' => 'Log Aktivitas', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Administrator / Audit Log</div>
    <h1 class="page-title">Riwayat Aktivitas Pengguna &amp; Tindakan Administrator</h1>
    <p class="page-subtitle">Jejak audit real-time untuk autentikasi, pengajuan pengguna, keputusan administrator, dan pengelolaan data.</p>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari aktor, aktivitas, atau detail...">
      </div>
      <select name="peran" class="form-select" style="width:auto;min-width:160px;">
        <option value="">Semua Peran</option>
        <?php foreach (['Administrator','Pengelola Prodi','Dosen','Mahasiswa','Pengguna'] as $pr): ?>
          <option value="<?= e($pr) ?>" <?= $filterPeran === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterPeran !== ''): ?>
        <a href="aktivitas.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> catatan</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="activity" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Catatan Aktivitas</div>
      <div class="empty-state-desc">Aktivitas pengguna dan tindakan administrator akan tercatat otomatis di sini.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Aktor</th>
            <th>Peran</th>
            <th>Aktivitas</th>
            <th>Detail</th>
            <th>Alamat IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="tabular-nums" style="white-space:nowrap;"><?= formatTanggal($r['created_at'], true) ?></td>
              <td><?= userAvatar($r['nama_aktor']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($r['peran_aktor']) ?></span></td>
              <td class="cell-primary"><?= e($r['aktivitas']) ?></td>
              <td class="text-secondary" style="max-width:280px;"><?= e($r['detail'] ?: '-') ?></td>
              <td class="tabular-nums text-secondary" style="font-size:12px;"><?= e($r['ip_address'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pagination, ['q' => $q, 'peran' => $filterPeran]) ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
