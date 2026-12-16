<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$tab = (string) ($_GET['tab'] ?? 'penelitian');
if (!in_array($tab, ['penelitian', 'publikasi'], true)) {
    $tab = 'penelitian';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetTab = (string) ($_POST['tab'] ?? $tab);

    try {
        if ($action === 'save_penelitian') {
            $id = (int) ($_POST['id'] ?? 0);
            $nidn = trim((string) ($_POST['nidn'] ?? ''));
            $judul = trim((string) ($_POST['judul_penelitian'] ?? ''));
            $tahun = (int) ($_POST['tahun'] ?? date('Y'));

            if ($nidn === '' || $judul === '') {
                throw new RuntimeException('Dosen dan judul penelitian wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE penelitian_dosen SET nidn=?, judul_penelitian=?, tahun=? WHERE id_penelitian=?")
                    ->execute([$nidn, $judul, $tahun, $id]);
                setFlash('success', 'Data penelitian dosen diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO penelitian_dosen (nidn, judul_penelitian, tahun) VALUES (?, ?, ?)")
                    ->execute([$nidn, $judul, $tahun]);
                setFlash('success', 'Penelitian dosen berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_penelitian') {
            $idP = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM publikasi WHERE id_penelitian = ?")->execute([$idP]);
            $pdo->prepare("DELETE FROM penelitian_dosen WHERE id_penelitian = ?")->execute([$idP]);
            $pdo->commit();
            setFlash('success', 'Data penelitian dihapus.');
        } elseif ($action === 'save_publikasi') {
            $id = (int) ($_POST['id'] ?? 0);
            $idPen = (int) ($_POST['id_penelitian'] ?? 0);
            $jurnal = trim((string) ($_POST['nama_jurnal'] ?? ''));
            $tahun = (int) ($_POST['tahun'] ?? date('Y'));

            if ($idPen <= 0 || $jurnal === '') {
                throw new RuntimeException('Penelitian induk dan nama jurnal wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE publikasi SET id_penelitian=?, nama_jurnal=?, tahun=? WHERE id_publikasi=?")
                    ->execute([$idPen, $jurnal, $tahun, $id]);
                setFlash('success', 'Data publikasi diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO publikasi (id_penelitian, nama_jurnal, tahun) VALUES (?, ?, ?)")
                    ->execute([$idPen, $jurnal, $tahun]);
                setFlash('success', 'Publikasi ilmiah ditambahkan.');
            }
            $targetTab = 'publikasi';
        } elseif ($action === 'delete_publikasi') {
            $pdo->prepare("DELETE FROM publikasi WHERE id_publikasi = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Publikasi ilmiah dihapus.');
            $targetTab = 'publikasi';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/penelitian.php?tab=' . urlencode($targetTab));
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterTahun = trim((string) ($_GET['tahun'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$dosenList = $pdo->query("SELECT nidn, nama FROM dosen ORDER BY nama ASC")->fetchAll();
$penelitianOptions = $pdo->query("SELECT id_penelitian, judul_penelitian FROM penelitian_dosen ORDER BY tahun DESC")->fetchAll();
$tahunList = $pdo->query("SELECT DISTINCT tahun FROM penelitian_dosen WHERE tahun IS NOT NULL ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);

if ($tab === 'penelitian') {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(pd.judul_penelitian LIKE ? OR d.nama LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%");
    }
    if ($filterTahun !== '') {
        $where[] = "pd.tahun = ?";
        $params[] = $filterTahun;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM penelitian_dosen pd JOIN dosen d ON pd.nidn = d.nidn {$whereSql}",
        "SELECT pd.*, d.nama AS nama_dosen,
                (SELECT COUNT(*) FROM publikasi pb WHERE pb.id_penelitian = pd.id_penelitian) AS jml_publikasi
         FROM penelitian_dosen pd
         JOIN dosen d ON pd.nidn = d.nidn
         {$whereSql}
         ORDER BY pd.tahun DESC, pd.id_penelitian DESC",
        $params,
        $page,
        10
    );
} else {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(pb.nama_jurnal LIKE ? OR pd.judul_penelitian LIKE ? OR d.nama LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    if ($filterTahun !== '') {
        $where[] = "pb.tahun = ?";
        $params[] = $filterTahun;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM publikasi pb JOIN penelitian_dosen pd ON pb.id_penelitian = pd.id_penelitian JOIN dosen d ON pd.nidn = d.nidn {$whereSql}",
        "SELECT pb.*, pd.judul_penelitian, d.nama AS nama_dosen
         FROM publikasi pb
         JOIN penelitian_dosen pd ON pb.id_penelitian = pd.id_penelitian
         JOIN dosen d ON pd.nidn = d.nidn
         {$whereSql}
         ORDER BY pb.tahun DESC, pb.id_publikasi DESC",
        $params,
        $page,
        10
    );
}
$rows = $pagination['rows'];

$pageTitle = 'Penelitian dan Publikasi';
$activePage = 'penelitian';
$breadcrumbs = [
    ['label' => 'Mutu & Riset', 'url' => null],
    ['label' => 'Penelitian & Publikasi', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Mutu &amp; Riset / Penelitian &amp; Publikasi</div>
    <h1 class="page-title">Penelitian Dosen &amp; Publikasi Ilmiah</h1>
    <p class="page-subtitle">Portofolio penelitian dosen serta luaran publikasi jurnal akademik program studi.</p>
  </div>
  <div class="page-actions">
    <?php if ($tab === 'penelitian'): ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openPenelitianModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Penelitian
      </button>
    <?php else: ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openPublikasiModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Publikasi
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="siprodi-tabs">
  <a href="?tab=penelitian" class="siprodi-tab <?= $tab === 'penelitian' ? 'active' : '' ?>">Penelitian Dosen</a>
  <a href="?tab=publikasi" class="siprodi-tab <?= $tab === 'publikasi' ? 'active' : '' ?>">Luaran Publikasi</a>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari judul, dosen, atau jurnal...">
      </div>
      <select name="tahun" class="form-select" style="width:auto;min-width:140px;">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahunList as $th): ?>
          <option value="<?= e($th) ?>" <?= $filterTahun === (string) $th ? 'selected' : '' ?>><?= e($th) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Filter</button>
      <?php if ($q !== '' || $filterTahun !== ''): ?>
        <a href="?tab=<?= e($tab) ?>" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> entri</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="flask-conical" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Data</div>
      <div class="empty-state-desc">Tidak ada penelitian atau publikasi yang sesuai dengan filter.</div>
    </div>
  <?php elseif ($tab === 'penelitian'): ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tahun</th>
            <th>Judul Penelitian</th>
            <th>Dosen Peneliti</th>
            <th>Publikasi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= e($r['tahun']) ?></td>
              <td class="cell-primary" style="max-width:360px;"><?= e($r['judul_penelitian']) ?></td>
              <td><?= userAvatar($r['nama_dosen']) ?></td>
              <td><span class="siprodi-badge badge-info tabular-nums"><?= (int) $r['jml_publikasi'] ?> artikel</span></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openPenelitianModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Penelitian
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_penelitian" data-id="<?= (int) $r['id_penelitian'] ?>" data-label="<?= e($r['judul_penelitian']) ?>">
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
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tahun</th>
            <th>Nama Jurnal</th>
            <th>Penelitian Terkait</th>
            <th>Dosen Peneliti</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= e($r['tahun']) ?></td>
              <td class="cell-primary"><?= e($r['nama_jurnal']) ?></td>
              <td style="max-width:320px;"><?= e($r['judul_penelitian']) ?></td>
              <td><?= userAvatar($r['nama_dosen']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openPublikasiModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Publikasi
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_publikasi" data-id="<?= (int) $r['id_publikasi'] ?>" data-label="<?= e($r['nama_jurnal']) ?>">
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
  <?php endif; ?>

  <?= renderPagination($pagination, ['tab' => $tab, 'q' => $q, 'tahun' => $filterTahun]) ?>
</div>

<!-- Modal Penelitian -->
<div class="modal fade" id="penelitianModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="penModalTitle">Tambah Penelitian Dosen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_penelitian">
        <input type="hidden" name="tab" value="penelitian">
        <input type="hidden" name="id" id="pn_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Dosen Peneliti</label>
              <select name="nidn" id="pn_nidn" class="form-select" required>
                <?php foreach ($dosenList as $d): ?>
                  <option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Tahun</label>
              <input type="number" name="tahun" id="pn_tahun" class="form-control" value="2026" required>
            </div>
            <div class="col-12">
              <label class="form-label">Judul Penelitian</label>
              <textarea name="judul_penelitian" id="pn_judul" class="form-control" rows="3" required></textarea>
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

<!-- Modal Publikasi -->
<div class="modal fade" id="publikasiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="pubModalTitle">Tambah Publikasi Ilmiah</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_publikasi">
        <input type="hidden" name="tab" value="publikasi">
        <input type="hidden" name="id" id="pb_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Penelitian Induk</label>
              <select name="id_penelitian" id="pb_penelitian" class="form-select" required>
                <?php foreach ($penelitianOptions as $po): ?>
                  <option value="<?= (int) $po['id_penelitian'] ?>"><?= e(mb_strimwidth($po['judul_penelitian'], 0, 70, '...')) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Jurnal / Prosiding</label>
              <input type="text" name="nama_jurnal" id="pb_jurnal" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Tahun</label>
              <input type="number" name="tahun" id="pb_tahun" class="form-control" value="2026" required>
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
const penelitianModal = new bootstrap.Modal(document.getElementById('penelitianModal'));
const publikasiModal = new bootstrap.Modal(document.getElementById('publikasiModal'));

function openPenelitianModal(mode, row = null) {
  document.getElementById('penModalTitle').textContent = mode === 'create' ? 'Tambah Penelitian Dosen' : 'Edit Penelitian Dosen';
  document.getElementById('pn_id').value = row ? row.id_penelitian : 0;
  if (row) {
    document.getElementById('pn_nidn').value = row.nidn;
    document.getElementById('pn_judul').value = row.judul_penelitian;
    document.getElementById('pn_tahun').value = row.tahun;
  } else {
    document.getElementById('pn_judul').value = '';
  }
  penelitianModal.show();
}

function openPublikasiModal(mode, row = null) {
  document.getElementById('pubModalTitle').textContent = mode === 'create' ? 'Tambah Publikasi Ilmiah' : 'Edit Publikasi Ilmiah';
  document.getElementById('pb_id').value = row ? row.id_publikasi : 0;
  if (row) {
    document.getElementById('pb_penelitian').value = row.id_penelitian;
    document.getElementById('pb_jurnal').value = row.nama_jurnal;
    document.getElementById('pb_tahun').value = row.tahun;
  } else {
    document.getElementById('pb_jurnal').value = '';
  }
  publikasiModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
