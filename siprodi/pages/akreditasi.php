<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$tab = (string) ($_GET['tab'] ?? 'periode');
if (!in_array($tab, ['periode', 'bukti'], true)) {
    $tab = 'periode';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetTab = (string) ($_POST['tab'] ?? $tab);

    try {
        if ($action === 'save_periode') {
            $id = (int) ($_POST['id'] ?? 0);
            $idProdi = (int) ($_POST['id_prodi'] ?? 0);
            $nama = trim((string) ($_POST['nama_periode'] ?? ''));
            $mulai = (string) ($_POST['tanggal_mulai'] ?? date('Y-m-d')) ?: null;
            $selesai = (string) ($_POST['tanggal_selesai'] ?? date('Y-m-d', strtotime('+5 years'))) ?: null;

            if ($nama === '' || $idProdi <= 0) {
                throw new RuntimeException('Prodi dan nama periode wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE periode_akreditasi SET id_prodi=?, nama_periode=?, tanggal_mulai=?, tanggal_selesai=? WHERE id_periode=?")
                    ->execute([$idProdi, $nama, $mulai, $selesai, $id]);
                setFlash('success', 'Periode akreditasi diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO periode_akreditasi (id_prodi, nama_periode, tanggal_mulai, tanggal_selesai) VALUES (?, ?, ?, ?)")
                    ->execute([$idProdi, $nama, $mulai, $selesai]);
                setFlash('success', 'Periode akreditasi baru ditambahkan.');
            }
        } elseif ($action === 'delete_periode') {
            $idP = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM bukti_akreditasi WHERE id_periode = ?")->execute([$idP]);
            $pdo->prepare("DELETE FROM relasi_periode_kriteria WHERE id_periode = ?")->execute([$idP]);
            $pdo->prepare("DELETE FROM periode_akreditasi WHERE id_periode = ?")->execute([$idP]);
            $pdo->commit();
            setFlash('success', 'Periode akreditasi dihapus.');
        } elseif ($action === 'save_bukti') {
            $id = (int) ($_POST['id'] ?? 0);
            $idPeriode = (int) ($_POST['id_periode'] ?? 0);
            $idKriteria = (int) ($_POST['id_kriteria'] ?? 0);
            $namaBukti = trim((string) ($_POST['nama_bukti'] ?? ''));

            if ($namaBukti === '' || $idPeriode <= 0 || $idKriteria <= 0) {
                throw new RuntimeException('Periode, kriteria, dan nama bukti wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE bukti_akreditasi SET id_periode=?, id_kriteria=?, nama_bukti=? WHERE id_bukti=?")
                    ->execute([$idPeriode, $idKriteria, $namaBukti, $id]);
                setFlash('success', 'Bukti akreditasi diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO bukti_akreditasi (id_periode, id_kriteria, nama_bukti) VALUES (?, ?, ?)")
                    ->execute([$idPeriode, $idKriteria, $namaBukti]);
                $pdo->prepare("INSERT IGNORE INTO relasi_periode_kriteria (id_periode, id_kriteria) VALUES (?, ?)")
                    ->execute([$idPeriode, $idKriteria]);
                setFlash('success', 'Bukti dukung akreditasi ditambahkan.');
            }
            $targetTab = 'bukti';
        } elseif ($action === 'delete_bukti') {
            $pdo->prepare("DELETE FROM bukti_akreditasi WHERE id_bukti = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Bukti akreditasi dihapus.');
            $targetTab = 'bukti';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/akreditasi.php?tab=' . urlencode($targetTab));
}

$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$prodiList = $pdo->query("SELECT id_prodi, nama_prodi, jenjang FROM prodi ORDER BY nama_prodi ASC")->fetchAll();
$periodeOptions = $pdo->query("SELECT id_periode, nama_periode FROM periode_akreditasi ORDER BY id_periode DESC")->fetchAll();
$kriteriaOptions = $pdo->query("SELECT id_kriteria, nama_kriteria FROM kriteria_akreditasi ORDER BY id_kriteria ASC")->fetchAll();

if ($tab === 'periode') {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(pa.nama_periode LIKE ? OR p.nama_prodi LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%");
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM periode_akreditasi pa JOIN prodi p ON pa.id_prodi = p.id_prodi {$whereSql}",
        "SELECT pa.*, p.nama_prodi, p.jenjang,
                (SELECT COUNT(*) FROM bukti_akreditasi ba WHERE ba.id_periode = pa.id_periode) AS total_bukti
         FROM periode_akreditasi pa
         JOIN prodi p ON pa.id_prodi = p.id_prodi
         {$whereSql}
         ORDER BY pa.tanggal_mulai DESC, pa.id_periode DESC",
        $params,
        $page,
        10
    );
} else {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(ba.nama_bukti LIKE ? OR ka.nama_kriteria LIKE ? OR pa.nama_periode LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM bukti_akreditasi ba JOIN periode_akreditasi pa ON ba.id_periode = pa.id_periode JOIN kriteria_akreditasi ka ON ba.id_kriteria = ka.id_kriteria {$whereSql}",
        "SELECT ba.*, pa.nama_periode, ka.nama_kriteria
         FROM bukti_akreditasi ba
         JOIN periode_akreditasi pa ON ba.id_periode = pa.id_periode
         JOIN kriteria_akreditasi ka ON ba.id_kriteria = ka.id_kriteria
         {$whereSql}
         ORDER BY ba.id_bukti DESC",
        $params,
        $page,
        10
    );
}
$rows = $pagination['rows'];

$pageTitle = 'Akreditasi Program Studi';
$activePage = 'akreditasi';
$breadcrumbs = [
    ['label' => 'Mutu & Riset', 'url' => null],
    ['label' => 'Akreditasi', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Mutu &amp; Riset / Akreditasi</div>
    <h1 class="page-title">Penjaminan Mutu &amp; Akreditasi</h1>
    <p class="page-subtitle">Pengelolaan siklus periode akreditasi, pemetaan kriteria borang, dan portofolio bukti dukung.</p>
  </div>
  <div class="page-actions">
    <?php if ($tab === 'periode'): ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openPeriodeModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Periode
      </button>
    <?php else: ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openBuktiModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Bukti Dukung
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="siprodi-tabs">
  <a href="?tab=periode" class="siprodi-tab <?= $tab === 'periode' ? 'active' : '' ?>">Periode Akreditasi</a>
  <a href="?tab=bukti" class="siprodi-tab <?= $tab === 'bukti' ? 'active' : '' ?>">Portofolio Bukti Akreditasi</a>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari periode, prodi, atau bukti...">
      </div>
      <button type="submit" class="btn btn-siprodi-outline">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="?tab=<?= e($tab) ?>" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> entri</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="award" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Data</div>
      <div class="empty-state-desc">Tidak ditemukan data akreditasi sesuai pencarian Anda.</div>
    </div>
  <?php elseif ($tab === 'periode'): ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Periode &amp; Program Studi</th>
            <th>Tanggal Mulai</th>
            <th>Tanggal Selesai</th>
            <th>Bukti Dukung</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td>
                <div class="cell-primary"><?= e($r['nama_periode']) ?></div>
                <div class="cell-secondary"><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></div>
              </td>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_mulai']) ?></td>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_selesai']) ?></td>
              <td><span class="siprodi-badge badge-info tabular-nums"><?= (int) $r['total_bukti'] ?> dokumen</span></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openPeriodeModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Periode
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_periode" data-id="<?= (int) $r['id_periode'] ?>" data-label="<?= e($r['nama_periode']) ?>">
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
            <th>ID</th>
            <th>Nama Bukti Dukung</th>
            <th>Kriteria</th>
            <th>Periode</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums text-secondary">#<?= (int) $r['id_bukti'] ?></td>
              <td class="cell-primary"><?= e($r['nama_bukti']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($r['nama_kriteria']) ?></span></td>
              <td><?= e($r['nama_periode']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openBuktiModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Bukti
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_bukti" data-id="<?= (int) $r['id_bukti'] ?>" data-label="<?= e($r['nama_bukti']) ?>">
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

  <?= renderPagination($pagination, ['tab' => $tab, 'q' => $q]) ?>
</div>

<!-- Modal Periode -->
<div class="modal fade" id="periodeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="periodeModalTitle">Tambah Periode Akreditasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_periode">
        <input type="hidden" name="tab" value="periode">
        <input type="hidden" name="id" id="pa_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Program Studi</label>
              <select name="id_prodi" id="pa_prodi" class="form-select" required>
                <?php foreach ($prodiList as $pr): ?>
                  <option value="<?= (int) $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Nama Periode</label>
              <input type="text" name="nama_periode" id="pa_nama" class="form-control" placeholder="Akreditasi 2026-2031" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Mulai</label>
              <input type="date" name="tanggal_mulai" id="pa_mulai" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Selesai</label>
              <input type="date" name="tanggal_selesai" id="pa_selesai" class="form-control" value="<?= date('Y-m-d', strtotime('+5 years')) ?>">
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

<!-- Modal Bukti Akreditasi -->
<div class="modal fade" id="buktiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="buktiModalTitle">Tambah Bukti Akreditasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_bukti">
        <input type="hidden" name="tab" value="bukti">
        <input type="hidden" name="id" id="ba_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Periode Akreditasi</label>
              <select name="id_periode" id="ba_periode" class="form-select" required>
                <?php foreach ($periodeOptions as $po): ?>
                  <option value="<?= (int) $po['id_periode'] ?>"><?= e($po['nama_periode']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Kriteria</label>
              <select name="id_kriteria" id="ba_kriteria" class="form-select" required>
                <?php foreach ($kriteriaOptions as $ko): ?>
                  <option value="<?= (int) $ko['id_kriteria'] ?>"><?= e($ko['nama_kriteria']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Nama Bukti Dukung</label>
              <input type="text" name="nama_bukti" id="ba_nama" class="form-control" required>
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
const periodeModal = new bootstrap.Modal(document.getElementById('periodeModal'));
const buktiModal = new bootstrap.Modal(document.getElementById('buktiModal'));

function openPeriodeModal(mode, row = null) {
  document.getElementById('periodeModalTitle').textContent = mode === 'create' ? 'Tambah Periode Akreditasi' : 'Edit Periode Akreditasi';
  document.getElementById('pa_id').value = row ? row.id_periode : 0;
  if (row) {
    document.getElementById('pa_prodi').value = row.id_prodi;
    document.getElementById('pa_nama').value = row.nama_periode;
    document.getElementById('pa_mulai').value = row.tanggal_mulai || '';
    document.getElementById('pa_selesai').value = row.tanggal_selesai || '';
  } else {
    document.getElementById('pa_nama').value = '';
  }
  periodeModal.show();
}

function openBuktiModal(mode, row = null) {
  document.getElementById('buktiModalTitle').textContent = mode === 'create' ? 'Tambah Bukti Akreditasi' : 'Edit Bukti Akreditasi';
  document.getElementById('ba_id').value = row ? row.id_bukti : 0;
  if (row) {
    document.getElementById('ba_periode').value = row.id_periode;
    document.getElementById('ba_kriteria').value = row.id_kriteria;
    document.getElementById('ba_nama').value = row.nama_bukti;
  } else {
    document.getElementById('ba_nama').value = '';
  }
  buktiModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
