<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'create_peminjaman') {
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $tglPinjam = (string) ($_POST['tanggal_pinjam'] ?? date('Y-m-d'));
            $status = (string) ($_POST['status_peminjaman'] ?? 'Diajukan');
            $idBarang = (int) ($_POST['id_barang'] ?? 0);
            $jumlah = max(1, (int) ($_POST['jumlah_pinjam'] ?? 1));

            if ($nim === '' || $idBarang <= 0) {
                throw new RuntimeException('Mahasiswa dan barang wajib dipilih.');
            }

            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO peminjaman (nim, tanggal_pinjam, status_peminjaman) VALUES (?, ?, ?)")
                ->execute([$nim, $tglPinjam, $status]);
            $idPinjam = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO detail_peminjaman (id_peminjaman, id_barang, jumlah_pinjam) VALUES (?, ?, ?)")
                ->execute([$idPinjam, $idBarang, $jumlah]);
            $pdo->prepare("INSERT IGNORE INTO relasi_peminjaman_inventaris (id_peminjaman, id_barang, jumlah) VALUES (?, ?, ?)")
                ->execute([$idPinjam, $idBarang, $jumlah]);
            $pdo->commit();

            setFlash('success', 'Peminjaman sarana berhasil dicatat.');
        } elseif ($action === 'ubah_status') {
            $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);
            $statusBaru = (string) ($_POST['status_peminjaman'] ?? 'Disetujui');
            $pdo->prepare("UPDATE peminjaman SET status_peminjaman = ? WHERE id_peminjaman = ?")->execute([$statusBaru, $idPinjam]);
            setFlash('success', "Status peminjaman diperbarui menjadi {$statusBaru}.");
        } elseif ($action === 'kembalikan') {
            $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);
            $tglKembali = (string) ($_POST['tanggal_kembali'] ?? date('Y-m-d'));

            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO pengembalian (id_peminjaman, tanggal_kembali) VALUES (?, ?)")
                ->execute([$idPinjam, $tglKembali]);
            $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Dikembalikan' WHERE id_peminjaman = ?")
                ->execute([$idPinjam]);
            $pdo->commit();

            setFlash('success', 'Pengembalian sarana berhasil dicatat.');
        } elseif ($action === 'delete') {
            $idPinjam = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM pengembalian WHERE id_peminjaman = ?")->execute([$idPinjam]);
            $pdo->prepare("DELETE FROM detail_peminjaman WHERE id_peminjaman = ?")->execute([$idPinjam]);
            $pdo->prepare("DELETE FROM relasi_peminjaman_inventaris WHERE id_peminjaman = ?")->execute([$idPinjam]);
            $pdo->prepare("DELETE FROM peminjaman WHERE id_peminjaman = ?")->execute([$idPinjam]);
            $pdo->commit();
            setFlash('success', 'Data peminjaman dihapus.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/peminjaman.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();
$barangList = $pdo->query("SELECT id_barang, kode_barang, nama_barang, kondisi FROM inventaris ORDER BY nama_barang ASC")->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(m.nama LIKE ? OR m.nim LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%");
}
if ($filterStatus !== '') {
    $where[] = "p.status_peminjaman = ?";
    $params[] = $filterStatus;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM peminjaman p JOIN mahasiswa m ON p.nim = m.nim {$whereSql}",
    "SELECT p.*, m.nama AS nama_mahasiswa,
            (SELECT GROUP_CONCAT(CONCAT(i.nama_barang, ' (', dp.jumlah_pinjam, ')') SEPARATOR ', ')
             FROM detail_peminjaman dp JOIN inventaris i ON dp.id_barang = i.id_barang
             WHERE dp.id_peminjaman = p.id_peminjaman) AS daftar_barang,
            pg.tanggal_kembali
     FROM peminjaman p
     JOIN mahasiswa m ON p.nim = m.nim
     LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
     {$whereSql}
     ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Peminjaman Sarana';
$activePage = 'peminjaman';
$breadcrumbs = [
    ['label' => 'Sarana & Prasarana', 'url' => null],
    ['label' => 'Peminjaman', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Sarana &amp; Prasarana / Peminjaman</div>
    <h1 class="page-title">Peminjaman &amp; Pengembalian Sarana</h1>
    <p class="page-subtitle">Sirkulasi peminjaman alat laboratorium dan multimedia, persetujuan, serta pencatatan pengembalian.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#pinjamModal">
      <i data-lucide="plus" style="width:16px;height:16px;"></i> Ajukan Peminjaman
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama atau NIM peminjam...">
      </div>
      <select name="status" class="form-select" style="width:auto;min-width:150px;">
        <option value="">Semua Status</option>
        <?php foreach (['Diajukan','Disetujui','Ditolak','Dikembalikan'] as $st): ?>
          <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterStatus !== ''): ?>
        <a href="peminjaman.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> transaksi</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="arrow-left-right" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Transaksi Peminjaman</div>
      <div class="empty-state-desc">Tidak ditemukan transaksi peminjaman sesuai filter Anda.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tanggal Pinjam</th>
            <th>Peminjam</th>
            <th>Barang Dipinjam</th>
            <th>Tanggal Kembali</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= formatTanggal($r['tanggal_pinjam']) ?></td>
              <td><?= userAvatar($r['nama_mahasiswa'], 'NIM ' . $r['nim']) ?></td>
              <td style="max-width:260px;font-weight:500;"><?= e($r['daftar_barang'] ?: '-') ?></td>
              <td>
                <?php if (!empty($r['tanggal_kembali'])): ?>
                  <span class="tabular-nums"><?= formatTanggal($r['tanggal_kembali']) ?></span>
                <?php else: ?>
                  <span class="text-secondary" style="font-size:12px;">Belum kembali</span>
                <?php endif; ?>
              </td>
              <td><?= statusBadge($r['status_peminjaman']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <?php if ($r['status_peminjaman'] === 'Diajukan'): ?>
                      <li>
                        <form method="post">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="ubah_status">
                          <input type="hidden" name="id_peminjaman" value="<?= (int) $r['id_peminjaman'] ?>">
                          <input type="hidden" name="status_peminjaman" value="Disetujui">
                          <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-success">
                            <i data-lucide="check" style="width:14px;height:14px;"></i> Setujui Peminjaman
                          </button>
                        </form>
                      </li>
                      <li>
                        <form method="post">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="ubah_status">
                          <input type="hidden" name="id_peminjaman" value="<?= (int) $r['id_peminjaman'] ?>">
                          <input type="hidden" name="status_peminjaman" value="Ditolak">
                          <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-warning">
                            <i data-lucide="x" style="width:14px;height:14px;"></i> Tolak Peminjaman
                          </button>
                        </form>
                      </li>
                    <?php elseif ($r['status_peminjaman'] === 'Disetujui'): ?>
                      <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-primary"
                                onclick='openKembaliModal(<?= (int) $r["id_peminjaman"] ?>, <?= json_encode($r["nama_mahasiswa"] . " — " . ($r["daftar_barang"] ?: "")) ?>)'>
                          <i data-lucide="corner-down-left" style="width:14px;height:14px;"></i> Proses Pengembalian
                        </button>
                      </li>
                    <?php endif; ?>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= (int) $r['id_peminjaman'] ?>" data-label="peminjaman #<?= (int) $r['id_peminjaman'] ?>">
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
    <?= renderPagination($pagination, ['q' => $q, 'status' => $filterStatus]) ?>
  <?php endif; ?>
</div>

<!-- Modal Ajukan Peminjaman -->
<div class="modal fade" id="pinjamModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Ajukan Peminjaman Sarana</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create_peminjaman">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Mahasiswa Peminjam</label>
            <select name="nim" class="form-select" required>
              <?php foreach ($mahasiswaList as $m): ?>
                <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-label">Barang Inventaris</label>
              <select name="id_barang" class="form-select" required>
                <?php foreach ($barangList as $b): ?>
                  <option value="<?= (int) $b['id_barang'] ?>"><?= e($b['kode_barang'] . ' — ' . $b['nama_barang'] . ' (' . $b['kondisi'] . ')') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Jumlah</label>
              <input type="number" name="jumlah_pinjam" class="form-control" min="1" value="1" required>
            </div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Tanggal Pinjam</label>
              <input type="date" name="tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status Awal</label>
              <select name="status_peminjaman" class="form-select">
                <option value="Diajukan">Diajukan</option>
                <option value="Disetujui">Disetujui</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Catat Peminjaman</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Pengembalian -->
<div class="modal fade" id="kembaliModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Pengembalian Sarana</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="kembalikan">
        <input type="hidden" name="id_peminjaman" id="km_id" value="0">
        <div class="modal-body">
          <div class="text-secondary mb-3" style="font-size:12.5px;" id="km_info"></div>
          <div>
            <label class="form-label">Tanggal Kembali</label>
            <input type="date" name="tanggal_kembali" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Konfirmasi Kembali</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const kembaliModal = new bootstrap.Modal(document.getElementById('kembaliModal'));
function openKembaliModal(id, info) {
  document.getElementById('km_id').value = id;
  document.getElementById('km_info').textContent = info;
  kembaliModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
