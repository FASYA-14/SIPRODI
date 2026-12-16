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
            $nama = trim((string) ($_POST['nama_kegiatan'] ?? ''));
            $tgl = (string) ($_POST['tanggal_kegiatan'] ?? date('Y-m-d')) ?: null;
            $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

            if ($nama === '' || $idProdi <= 0) {
                throw new RuntimeException('Program studi dan nama kegiatan wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE kegiatan_prodi SET id_prodi=?, nama_kegiatan=?, tanggal_kegiatan=?, deskripsi=? WHERE id_kegiatan=?")
                    ->execute([$idProdi, $nama, $tgl, $deskripsi ?: null, $id]);
                setFlash('success', 'Agenda kegiatan diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO kegiatan_prodi (id_prodi, nama_kegiatan, tanggal_kegiatan, deskripsi) VALUES (?, ?, ?, ?)")
                    ->execute([$idProdi, $nama, $tgl, $deskripsi ?: null]);
                setFlash('success', 'Kegiatan program studi ditambahkan.');
            }
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM kegiatan_prodi WHERE id_kegiatan = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Kegiatan berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect('pages/kegiatan.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterProdi = (int) ($_GET['prodi'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$prodiList = $pdo->query("SELECT id_prodi, nama_prodi, jenjang FROM prodi ORDER BY nama_prodi ASC")->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(kp.nama_kegiatan LIKE ? OR kp.deskripsi LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%");
}
if ($filterProdi > 0) {
    $where[] = "kp.id_prodi = ?";
    $params[] = $filterProdi;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM kegiatan_prodi kp {$whereSql}",
    "SELECT kp.*, p.nama_prodi, p.jenjang
     FROM kegiatan_prodi kp
     JOIN prodi p ON kp.id_prodi = p.id_prodi
     {$whereSql}
     ORDER BY kp.tanggal_kegiatan DESC, kp.id_kegiatan DESC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Kegiatan Program Studi';
$activePage = 'kegiatan';
$breadcrumbs = [
    ['label' => 'Informasi', 'url' => null],
    ['label' => 'Kegiatan Program Studi', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Informasi / Kegiatan Program Studi</div>
    <h1 class="page-title">Agenda &amp; Kegiatan Program Studi</h1>
    <p class="page-subtitle">Penjadwalan seminar, workshop akademik, pameran karya, kuliah umum, dan pelatihan program studi.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openKegiatanModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Kegiatan
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari agenda atau deskripsi...">
      </div>
      <select name="prodi" class="form-select" style="width:auto;min-width:190px;">
        <option value="0">Semua Program Studi</option>
        <?php foreach ($prodiList as $pr): ?>
          <option value="<?= (int) $pr['id_prodi'] ?>" <?= $filterProdi === (int) $pr['id_prodi'] ? 'selected' : '' ?>><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterProdi > 0): ?>
        <a href="kegiatan.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> agenda</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="calendar-days" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Kegiatan</div>
      <div class="empty-state-desc">Tidak ditemukan agenda kegiatan program studi.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Nama Kegiatan</th>
            <th>Program Studi</th>
            <th>Deskripsi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= formatTanggal($r['tanggal_kegiatan']) ?></td>
              <td class="cell-primary"><?= e($r['nama_kegiatan']) ?></td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <td class="text-secondary" style="max-width:340px;"><?= e($r['deskripsi'] ?: '-') ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openKegiatanModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Kegiatan
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= (int) $r['id_kegiatan'] ?>" data-label="<?= e($r['nama_kegiatan']) ?>">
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

<div class="modal fade" id="kegiatanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="kegModalTitle">Tambah Kegiatan Program Studi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="kg_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label">Program Studi</label>
              <select name="id_prodi" id="kg_prodi" class="form-select" required>
                <?php foreach ($prodiList as $pr): ?>
                  <option value="<?= (int) $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label">Tanggal Pelaksanaan</label>
              <input type="date" name="tanggal_kegiatan" id="kg_tgl" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Nama Kegiatan</label>
              <input type="text" name="nama_kegiatan" id="kg_nama" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Deskripsi</label>
              <textarea name="deskripsi" id="kg_desc" class="form-control" rows="3"></textarea>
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

<?php
$extraScripts = <<<'HTML'
<script>
const kegModal = new bootstrap.Modal(document.getElementById('kegiatanModal'));
function openKegiatanModal(mode, row = null) {
  document.getElementById('kegModalTitle').textContent = mode === 'create' ? 'Tambah Kegiatan Program Studi' : 'Edit Kegiatan Program Studi';
  document.getElementById('kg_id').value = row ? row.id_kegiatan : 0;
  if (row) {
    document.getElementById('kg_prodi').value = row.id_prodi;
    document.getElementById('kg_nama').value = row.nama_kegiatan;
    document.getElementById('kg_tgl').value = row.tanggal_kegiatan || '';
    document.getElementById('kg_desc').value = row.deskripsi || '';
  } else {
    document.getElementById('kg_nama').value = '';
    document.getElementById('kg_desc').value = '';
  }
  kegModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
