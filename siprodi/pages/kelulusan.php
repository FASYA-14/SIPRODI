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
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $idPeriode = (int) ($_POST['id_periode'] ?? 0);
            $tgl = (string) ($_POST['tanggal_lulus'] ?? date('Y-m-d'));
            $lama = (float) ($_POST['lama_studi'] ?? 4.0);

            if ($nim === '' || $idPeriode <= 0) {
                throw new RuntimeException('Mahasiswa dan periode akreditasi wajib dipilih.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE data_kelulusan SET nim=?, id_periode=?, tanggal_lulus=?, lama_studi=? WHERE id_kelulusan=?")
                    ->execute([$nim, $idPeriode, $tgl, $lama, $id]);
                setFlash('success', 'Data kelulusan diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO data_kelulusan (nim, id_periode, tanggal_lulus, lama_studi) VALUES (?, ?, ?, ?)")
                    ->execute([$nim, $idPeriode, $tgl, $lama]);
                setFlash('success', 'Data kelulusan berhasil dicatat.');
            }
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM data_kelulusan WHERE id_kelulusan = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Data kelulusan dihapus.');
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect('pages/kelulusan.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterPeriode = (int) ($_GET['periode'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();
$periodeList = $pdo->query("SELECT id_periode, nama_periode FROM periode_akreditasi ORDER BY id_periode DESC")->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(m.nama LIKE ? OR dk.nim LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%");
}
if ($filterPeriode > 0) {
    $where[] = "dk.id_periode = ?";
    $params[] = $filterPeriode;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM data_kelulusan dk JOIN mahasiswa m ON dk.nim = m.nim {$whereSql}",
    "SELECT dk.*, m.nama AS nama_mahasiswa, m.angkatan, p.nama_prodi, pa.nama_periode
     FROM data_kelulusan dk
     JOIN mahasiswa m ON dk.nim = m.nim
     JOIN prodi p ON m.id_prodi = p.id_prodi
     JOIN periode_akreditasi pa ON dk.id_periode = pa.id_periode
     {$whereSql}
     ORDER BY dk.tanggal_lulus DESC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Data Kelulusan';
$activePage = 'kelulusan';
$breadcrumbs = [
    ['label' => 'Mutu & Riset', 'url' => null],
    ['label' => 'Data Kelulusan', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Mutu &amp; Riset / Data Kelulusan</div>
    <h1 class="page-title">Rekap Data Kelulusan</h1>
    <p class="page-subtitle">Pendataan lulusan program studi, periode akreditasi terkait, dan masa studi mahasiswa.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openKelulusanModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Data Kelulusan
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari NIM atau nama lulusan...">
      </div>
      <select name="periode" class="form-select" style="width:auto;min-width:190px;">
        <option value="0">Semua Periode</option>
        <?php foreach ($periodeList as $pr): ?>
          <option value="<?= (int) $pr['id_periode'] ?>" <?= $filterPeriode === (int) $pr['id_periode'] ? 'selected' : '' ?>><?= e($pr['nama_periode']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterPeriode > 0): ?>
        <a href="kelulusan.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> lulusan</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="graduation-cap" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Data Kelulusan</div>
      <div class="empty-state-desc">Belum ditemukan data kelulusan yang cocok dengan filter Anda.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>NIM</th>
            <th>Nama Lulusan</th>
            <th>Program Studi</th>
            <th>Periode Akreditasi</th>
            <th>Tanggal Lulus</th>
            <th>Lama Studi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= e($r['nim']) ?></td>
              <td><?= userAvatar($r['nama_mahasiswa'], 'Angkatan ' . $r['angkatan']) ?></td>
              <td><?= e($r['nama_prodi']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($r['nama_periode']) ?></span></td>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_lulus']) ?></td>
              <td class="tabular-nums fw-semibold"><?= number_format((float) $r['lama_studi'], 1) ?> th</td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openKelulusanModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Data
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= (int) $r['id_kelulusan'] ?>" data-label="<?= e($r['nama_mahasiswa']) ?>">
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
    <?= renderPagination($pagination, ['q' => $q, 'periode' => $filterPeriode]) ?>
  <?php endif; ?>
</div>

<div class="modal fade" id="kelulusanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="kelModalTitle">Tambah Data Kelulusan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="kl_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Mahasiswa</label>
              <select name="nim" id="kl_nim" class="form-select" required>
                <?php foreach ($mahasiswaList as $m): ?>
                  <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Periode Akreditasi Terkait</label>
              <select name="id_periode" id="kl_periode" class="form-select" required>
                <?php foreach ($periodeList as $p): ?>
                  <option value="<?= (int) $p['id_periode'] ?>"><?= e($p['nama_periode']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Lulus</label>
              <input type="date" name="tanggal_lulus" id="kl_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Lama Studi (Tahun)</label>
              <input type="number" step="0.1" name="lama_studi" id="kl_lama" class="form-control" value="4.0" required>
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
const kelModal = new bootstrap.Modal(document.getElementById('kelulusanModal'));
function openKelulusanModal(mode, row = null) {
  document.getElementById('kelModalTitle').textContent = mode === 'create' ? 'Tambah Data Kelulusan' : 'Edit Data Kelulusan';
  document.getElementById('kl_id').value = row ? row.id_kelulusan : 0;
  if (row) {
    document.getElementById('kl_nim').value = row.nim;
    document.getElementById('kl_periode').value = row.id_periode;
    document.getElementById('kl_tgl').value = row.tanggal_lulus;
    document.getElementById('kl_lama').value = row.lama_studi;
  }
  kelModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
