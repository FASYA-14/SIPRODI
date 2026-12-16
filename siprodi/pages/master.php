<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$tab = (string) ($_GET['tab'] ?? 'prodi');
$allowedTabs = ['prodi', 'topik', 'validasi', 'kompetisi', 'barang', 'kriteria'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'prodi';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetTab = (string) ($_POST['tab'] ?? $tab);

    try {
        if ($targetTab === 'prodi') {
            if ($action === 'create' || $action === 'update') {
                $nama = trim((string) ($_POST['nama_prodi'] ?? ''));
                $jenjang = trim((string) ($_POST['jenjang'] ?? 'S1'));
                if ($nama === '') {
                    throw new RuntimeException('Nama program studi wajib diisi.');
                }
                if ($action === 'create') {
                    $pdo->prepare("INSERT INTO prodi (nama_prodi, jenjang) VALUES (?, ?)")->execute([$nama, $jenjang]);
                    setFlash('success', 'Program studi baru berhasil ditambahkan.');
                } else {
                    $id = (int) ($_POST['id'] ?? 0);
                    $pdo->prepare("UPDATE prodi SET nama_prodi = ?, jenjang = ? WHERE id_prodi = ?")->execute([$nama, $jenjang, $id]);
                    setFlash('success', 'Data program studi berhasil diperbarui.');
                }
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM prodi WHERE id_prodi = ?")->execute([(int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Program studi berhasil dihapus.');
            }
        } elseif ($targetTab === 'topik') {
            if ($action === 'create' || $action === 'update') {
                $nama = trim((string) ($_POST['nama_topik'] ?? ''));
                if ($nama === '') {
                    throw new RuntimeException('Nama topik skripsi wajib diisi.');
                }
                if ($action === 'create') {
                    $pdo->prepare("INSERT INTO topik_skripsi (nama_topik) VALUES (?)")->execute([$nama]);
                    setFlash('success', 'Topik skripsi berhasil ditambahkan.');
                } else {
                    $pdo->prepare("UPDATE topik_skripsi SET nama_topik = ? WHERE id_topik = ?")->execute([$nama, (int) ($_POST['id'] ?? 0)]);
                    setFlash('success', 'Topik skripsi berhasil diperbarui.');
                }
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM topik_skripsi WHERE id_topik = ?")->execute([(int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Topik skripsi berhasil dihapus.');
            }
        } elseif ($targetTab === 'validasi') {
            if ($action === 'create' || $action === 'update') {
                $nama = trim((string) ($_POST['nama_validasi'] ?? ''));
                if ($nama === '') {
                    throw new RuntimeException('Nama jenis validasi wajib diisi.');
                }
                if ($action === 'create') {
                    $pdo->prepare("INSERT INTO jenis_validasi (nama_validasi) VALUES (?)")->execute([$nama]);
                    setFlash('success', 'Jenis validasi berhasil ditambahkan.');
                } else {
                    $pdo->prepare("UPDATE jenis_validasi SET nama_validasi = ? WHERE id_jenis = ?")->execute([$nama, (int) ($_POST['id'] ?? 0)]);
                    setFlash('success', 'Jenis validasi berhasil diperbarui.');
                }
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM jenis_validasi WHERE id_jenis = ?")->execute([(int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Jenis validasi berhasil dihapus.');
            }
        } elseif ($targetTab === 'kompetisi') {
            if ($action === 'create' || $action === 'update') {
                $nama = trim((string) ($_POST['nama_kategori'] ?? ''));
                if ($nama === '') {
                    throw new RuntimeException('Nama kategori kompetisi wajib diisi.');
                }
                if ($action === 'create') {
                    $pdo->prepare("INSERT INTO kategori_kompetisi (nama_kategori) VALUES (?)")->execute([$nama]);
                    setFlash('success', 'Kategori kompetisi berhasil ditambahkan.');
                } else {
                    $pdo->prepare("UPDATE kategori_kompetisi SET nama_kategori = ? WHERE id_kategori = ?")->execute([$nama, (int) ($_POST['id'] ?? 0)]);
                    setFlash('success', 'Kategori kompetisi berhasil diperbarui.');
                }
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM kategori_kompetisi WHERE id_kategori = ?")->execute([(int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Kategori kompetisi berhasil dihapus.');
            }
        } elseif ($targetTab === 'barang') {
            if ($action === 'create' || $action === 'update') {
                $nama = trim((string) ($_POST['nama_kategori'] ?? ''));
                if ($nama === '') {
                    throw new RuntimeException('Nama kategori barang wajib diisi.');
                }
                if ($action === 'create') {
                    $pdo->prepare("INSERT INTO kategori_barang (nama_kategori) VALUES (?)")->execute([$nama]);
                    setFlash('success', 'Kategori barang berhasil ditambahkan.');
                } else {
                    $pdo->prepare("UPDATE kategori_barang SET nama_kategori = ? WHERE id_kategori = ?")->execute([$nama, (int) ($_POST['id'] ?? 0)]);
                    setFlash('success', 'Kategori barang berhasil diperbarui.');
                }
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM kategori_barang WHERE id_kategori = ?")->execute([(int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Kategori barang berhasil dihapus.');
            }
        } elseif ($targetTab === 'kriteria') {
            if ($action === 'create' || $action === 'update') {
                $nama = trim((string) ($_POST['nama_kriteria'] ?? ''));
                if ($nama === '') {
                    throw new RuntimeException('Nama kriteria wajib diisi.');
                }
                if ($action === 'create') {
                    $pdo->prepare("INSERT INTO kriteria_akreditasi (nama_kriteria) VALUES (?)")->execute([$nama]);
                    setFlash('success', 'Kriteria akreditasi berhasil ditambahkan.');
                } else {
                    $pdo->prepare("UPDATE kriteria_akreditasi SET nama_kriteria = ? WHERE id_kriteria = ?")->execute([$nama, (int) ($_POST['id'] ?? 0)]);
                    setFlash('success', 'Kriteria akreditasi berhasil diperbarui.');
                }
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM kriteria_akreditasi WHERE id_kriteria = ?")->execute([(int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Kriteria akreditasi berhasil dihapus.');
            }
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/master.php?tab=' . urlencode($targetTab));
}

$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$tabConfig = [
    'prodi' => ['label' => 'Program Studi', 'table' => 'prodi', 'pk' => 'id_prodi', 'cols' => ['nama_prodi', 'jenjang']],
    'topik' => ['label' => 'Topik Skripsi', 'table' => 'topik_skripsi', 'pk' => 'id_topik', 'cols' => ['nama_topik']],
    'validasi' => ['label' => 'Jenis Validasi', 'table' => 'jenis_validasi', 'pk' => 'id_jenis', 'cols' => ['nama_validasi']],
    'kompetisi' => ['label' => 'Kategori Kompetisi', 'table' => 'kategori_kompetisi', 'pk' => 'id_kategori', 'cols' => ['nama_kategori']],
    'barang' => ['label' => 'Kategori Barang', 'table' => 'kategori_barang', 'pk' => 'id_kategori', 'cols' => ['nama_kategori']],
    'kriteria' => ['label' => 'Kriteria Akreditasi', 'table' => 'kriteria_akreditasi', 'pk' => 'id_kriteria', 'cols' => ['nama_kriteria']],
];

$cfg = $tabConfig[$tab];
$where = '';
$params = [];
if ($q !== '') {
    $likes = array_map(static fn($c) => "$c LIKE ?", $cfg['cols']);
    $where = 'WHERE (' . implode(' OR ', $likes) . ')';
    $params = array_fill(0, count($cfg['cols']), '%' . $q . '%');
}

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM {$cfg['table']} {$where}",
    "SELECT * FROM {$cfg['table']} {$where} ORDER BY {$cfg['pk']} ASC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Data Master & Referensi';
$activePage = 'master';
$breadcrumbs = [
    ['label' => 'Data Master', 'url' => null],
    ['label' => $cfg['label'], 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Data Master / <?= e($cfg['label']) ?></div>
    <h1 class="page-title">Data Master &amp; Referensi</h1>
    <p class="page-subtitle">Pengelolaan entitas referensi program studi, topik skripsi, jenis validasi, kategori, dan kriteria akreditasi.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openMasterModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i>
      Tambah <?= e($cfg['label']) ?>
    </button>
  </div>
</div>

<div class="siprodi-tabs">
  <?php foreach ($tabConfig as $key => $info): ?>
    <a href="?tab=<?= e($key) ?>" class="siprodi-tab <?= $tab === $key ? 'active' : '' ?>">
      <?= e($info['label']) ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari <?= e(strtolower($cfg['label'])) ?>...">
      </div>
      <button type="submit" class="btn btn-siprodi-outline">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="?tab=<?= e($tab) ?>" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;">Total: <strong class="tabular-nums"><?= $pagination['total'] ?></strong> data</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="database" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Data <?= e($cfg['label']) ?> Kosong</div>
      <div class="empty-state-desc">Belum ada data yang sesuai dengan pencarian Anda.</div>
      <button type="button" class="btn btn-siprodi-primary" onclick="openMasterModal('create')">Tambah Data</button>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th style="width:70px;">ID</th>
            <?php if ($tab === 'prodi'): ?>
              <th>Nama Program Studi</th>
              <th>Jenjang</th>
            <?php elseif ($tab === 'topik'): ?>
              <th>Nama Topik Skripsi</th>
            <?php elseif ($tab === 'validasi'): ?>
              <th>Nama Jenis Validasi</th>
            <?php elseif ($tab === 'kompetisi' || $tab === 'barang'): ?>
              <th>Nama Kategori</th>
            <?php elseif ($tab === 'kriteria'): ?>
              <th>Nama Kriteria Akreditasi</th>
            <?php endif; ?>
            <th class="text-end" style="width:110px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $pkVal = (int) $r[$cfg['pk']];
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums text-secondary">#<?= $pkVal ?></td>
              <?php if ($tab === 'prodi'): ?>
                <td class="cell-primary"><?= e($r['nama_prodi']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($r['jenjang']) ?></span></td>
              <?php elseif ($tab === 'topik'): ?>
                <td class="cell-primary"><?= e($r['nama_topik']) ?></td>
              <?php elseif ($tab === 'validasi'): ?>
                <td class="cell-primary"><?= e($r['nama_validasi']) ?></td>
              <?php elseif ($tab === 'kompetisi' || $tab === 'barang'): ?>
                <td class="cell-primary"><?= e($r['nama_kategori']) ?></td>
              <?php elseif ($tab === 'kriteria'): ?>
                <td class="cell-primary"><?= e($r['nama_kriteria']) ?></td>
              <?php endif; ?>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openMasterModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= $pkVal ?>" data-label="<?= e($r[$cfg['cols'][0]] ?? 'item ini') ?>">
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
    <?= renderPagination($pagination, ['tab' => $tab, 'q' => $q]) ?>
  <?php endif; ?>
</div>

<!-- Modal Tambah/Edit Master -->
<div class="modal fade" id="masterModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="masterModalTitle">Tambah <?= e($cfg['label']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input type="hidden" name="action" id="masterAction" value="create">
        <input type="hidden" name="id" id="masterId" value="">
        <div class="modal-body">
          <?php if ($tab === 'prodi'): ?>
            <div class="row g-3">
              <div class="col-md-8">
                <label class="form-label">Nama Program Studi</label>
                <input type="text" name="nama_prodi" id="f_nama_prodi" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Jenjang</label>
                <select name="jenjang" id="f_jenjang" class="form-select">
                  <?php foreach (['D3','D4','S1','S2','S3'] as $j): ?>
                    <option value="<?= $j ?>"><?= $j ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          <?php elseif ($tab === 'topik'): ?>
            <div>
              <label class="form-label">Nama Topik Skripsi</label>
              <input type="text" name="nama_topik" id="f_nama_topik" class="form-control" required>
            </div>
          <?php elseif ($tab === 'validasi'): ?>
            <div>
              <label class="form-label">Nama Jenis Validasi</label>
              <input type="text" name="nama_validasi" id="f_nama_validasi" class="form-control" required>
            </div>
          <?php elseif ($tab === 'kompetisi' || $tab === 'barang'): ?>
            <div>
              <label class="form-label">Nama Kategori</label>
              <input type="text" name="nama_kategori" id="f_nama_kategori" class="form-control" required>
            </div>
          <?php elseif ($tab === 'kriteria'): ?>
            <div>
              <label class="form-label">Nama Kriteria Akreditasi</label>
              <input type="text" name="nama_kriteria" id="f_nama_kriteria" class="form-control" required>
            </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Data</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$pkField = $cfg['pk'];
$tabLabel = $cfg['label'];
$extraScripts = <<<HTML
<script>
const masterModal = new bootstrap.Modal(document.getElementById('masterModal'));
function openMasterModal(mode, row = null) {
  document.getElementById('masterAction').value = mode;
  document.getElementById('masterModalTitle').textContent = (mode === 'create' ? 'Tambah ' : 'Edit ') + '{$tabLabel}';
  document.getElementById('masterId').value = row ? row['{$pkField}'] : '';

  const fields = ['nama_prodi','jenjang','nama_topik','nama_validasi','nama_kategori','nama_kriteria'];
  fields.forEach((f) => {
    const el = document.getElementById('f_' + f);
    if (el) {
      el.value = row && row[f] !== undefined && row[f] !== null ? row[f] : (f === 'jenjang' ? 'S1' : '');
    }
  });
  masterModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
