<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $idProdi = (int) ($_POST['id_prodi'] ?? 0);
            $judul = trim((string) ($_POST['judul'] ?? ''));
            $isi = trim((string) ($_POST['isi'] ?? ''));
            $tgl = (string) ($_POST['tanggal_publikasi'] ?? date('Y-m-d')) ?: null;

            if ($judul === '' || $idProdi <= 0) {
                throw new RuntimeException('Prodi dan judul pengumuman wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE pengumuman SET id_prodi=?, judul=?, isi=?, tanggal_publikasi=? WHERE id_pengumuman=?")
                    ->execute([$idProdi, $judul, $isi ?: null, $tgl, $id]);
                setFlash('success', 'Pengumuman diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO pengumuman (id_prodi, judul, isi, tanggal_publikasi) VALUES (?, ?, ?, ?)")
                    ->execute([$idProdi, $judul, $isi ?: null, $tgl]);
                setFlash('success', 'Pengumuman baru dipublikasikan.');
            }
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM pengumuman WHERE id_pengumuman = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Pengumuman berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect('pages/pengumuman.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterProdi = (int) ($_GET['prodi'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$prodiList = $pdo->query("SELECT id_prodi, nama_prodi, jenjang FROM prodi ORDER BY nama_prodi ASC")->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(pg.judul LIKE ? OR pg.isi LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%");
}
if ($filterProdi > 0) {
    $where[] = "pg.id_prodi = ?";
    $params[] = $filterProdi;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM pengumuman pg {$whereSql}",
    "SELECT pg.*, p.nama_prodi, p.jenjang
     FROM pengumuman pg
     JOIN prodi p ON pg.id_prodi = p.id_prodi
     {$whereSql}
     ORDER BY pg.tanggal_publikasi DESC, pg.id_pengumuman DESC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Pengumuman';
$activePage = 'pengumuman';
$breadcrumbs = [
    ['label' => 'Informasi', 'url' => null],
    ['label' => 'Pengumuman', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Informasi / Pengumuman</div>
    <h1 class="page-title">Papan Pengumuman Program Studi</h1>
    <p class="page-subtitle">Publikasi informasi akademik, jadwal seminar proposal, kompetisi, dan pengumuman resmi program studi.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openPengumumanModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i> Buat Pengumuman
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari judul atau isi pengumuman...">
      </div>
      <select name="prodi" class="form-select" style="width:auto;min-width:190px;">
        <option value="0">Semua Program Studi</option>
        <?php foreach ($prodiList as $pr): ?>
          <option value="<?= (int) $pr['id_prodi'] ?>" <?= $filterProdi === (int) $pr['id_prodi'] ? 'selected' : '' ?>><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterProdi > 0): ?>
        <a href="pengumuman.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> pengumuman</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="megaphone" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Pengumuman</div>
      <div class="empty-state-desc">Tidak ditemukan pengumuman sesuai filter yang Anda pilih.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tanggal Publikasi</th>
            <th>Judul &amp; Ringkasan</th>
            <th>Program Studi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_publikasi']) ?></td>
              <td style="max-width:420px;">
                <div class="cell-primary"><?= e($r['judul']) ?></div>
                <div class="cell-secondary text-truncate"><?= e($r['isi'] ?: '-') ?></div>
              </td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='viewPengumuman(<?= $jsonRow ?>)'>
                        <i data-lucide="eye" style="width:14px;height:14px;"></i> Baca Detail
                      </button>
                    </li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openPengumumanModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= (int) $r['id_pengumuman'] ?>" data-label="<?= e($r['judul']) ?>">
                        <i data-lucide="trash-2" style="width:14px;height:14px;"></i> Hapus
                      </button>
                    </li>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pagination, ['q' => $q, 'prodi' => $filterProdi]) ?>
  <?php endif; ?>
</div>

<div class="modal fade" id="pengumumanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="pgModalTitle">Buat Pengumuman</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="pg_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label">Program Studi</label>
              <select name="id_prodi" id="pg_prodi" class="form-select" required>
                <?php foreach ($prodiList as $pr): ?>
                  <option value="<?= (int) $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label">Tanggal Publikasi</label>
              <input type="date" name="tanggal_publikasi" id="pg_tgl" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Judul Pengumuman</label>
              <input type="text" name="judul" id="pg_judul" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Isi Pengumuman</label>
              <textarea name="isi" id="pg_isi" class="form-control" rows="4"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="readPgModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="readPgTitle">Detail Pengumuman</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="readPgBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const pgModal = new bootstrap.Modal(document.getElementById('pengumumanModal'));
const readPgModal = new bootstrap.Modal(document.getElementById('readPgModal'));

function openPengumumanModal(mode, row = null) {
  document.getElementById('pgModalTitle').textContent = mode === 'create' ? 'Buat Pengumuman' : 'Edit Pengumuman';
  document.getElementById('pg_id').value = row ? row.id_pengumuman : 0;
  if (row) {
    document.getElementById('pg_prodi').value = row.id_prodi;
    document.getElementById('pg_judul').value = row.judul;
    document.getElementById('pg_isi').value = row.isi || '';
    document.getElementById('pg_tgl').value = row.tanggal_publikasi || '';
  } else {
    document.getElementById('pg_judul').value = '';
    document.getElementById('pg_isi').value = '';
  }
  pgModal.show();
}

function viewPengumuman(row) {
  document.getElementById('readPgTitle').textContent = row.judul;
  document.getElementById('readPgBody').innerHTML = `
    <div class="d-flex align-items-center gap-2 mb-3">
      <span class="siprodi-badge badge-info">${escapeHtml(row.jenjang + ' ' + row.nama_prodi)}</span>
      <span class="text-secondary" style="font-size:12.5px;">${escapeHtml(row.tanggal_publikasi || '-')}</span>
    </div>
    <p class="mb-0" style="white-space:pre-line;line-height:1.65;">${escapeHtml(row.isi || '-')}</p>
  `;
  readPgModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
