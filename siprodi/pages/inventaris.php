<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$tab = (string) ($_GET['tab'] ?? 'barang');
if (!in_array($tab, ['barang', 'kerusakan'], true)) {
    $tab = 'barang';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetTab = (string) ($_POST['tab'] ?? $tab);

    try {
        if ($action === 'save_barang') {
            $id = (int) ($_POST['id'] ?? 0);
            $idKat = (int) ($_POST['id_kategori'] ?? 0);
            $kode = trim((string) ($_POST['kode_barang'] ?? ''));
            $nama = trim((string) ($_POST['nama_barang'] ?? ''));
            $kondisi = (string) ($_POST['kondisi'] ?? 'Baik');

            if ($kode === '' || $nama === '' || $idKat <= 0) {
                throw new RuntimeException('Kode barang, nama barang, dan kategori wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE inventaris SET id_kategori=?, kode_barang=?, nama_barang=?, kondisi=? WHERE id_barang=?")
                    ->execute([$idKat, $kode, $nama, $kondisi, $id]);
                setFlash('success', 'Data inventaris berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO inventaris (id_kategori, kode_barang, nama_barang, kondisi) VALUES (?, ?, ?, ?)")
                    ->execute([$idKat, $kode, $nama, $kondisi]);
                setFlash('success', 'Barang inventaris baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_barang') {
            $pdo->prepare("DELETE FROM inventaris WHERE id_barang = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Barang inventaris berhasil dihapus.');
        } elseif ($action === 'save_kerusakan') {
            $idBarang = (int) ($_POST['id_barang'] ?? 0);
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
            $tgl = (string) ($_POST['tanggal_laporan'] ?? date('Y-m-d'));
            if ($idBarang <= 0 || $nim === '' || $deskripsi === '') {
                throw new RuntimeException('Barang, pelapor (mahasiswa), dan deskripsi kerusakan wajib diisi.');
            }
            $pdo->prepare("INSERT INTO laporan_kerusakan (id_barang, nim, deskripsi, tanggal_laporan) VALUES (?, ?, ?, ?)")
                ->execute([$idBarang, $nim, $deskripsi, $tgl]);
            $pdo->prepare("UPDATE inventaris SET kondisi = 'Perlu Perbaikan' WHERE id_barang = ? AND kondisi = 'Baik'")->execute([$idBarang]);
            setFlash('success', 'Laporan kerusakan sarana berhasil dikirim.');
            $targetTab = 'kerusakan';
        } elseif ($action === 'save_perbaikan') {
            $idLaporan = (int) ($_POST['id_laporan'] ?? 0);
            $idBarang = (int) ($_POST['id_barang'] ?? 0);
            $tindakan = trim((string) ($_POST['tindakan'] ?? ''));
            $tgl = (string) ($_POST['tanggal_perbaikan'] ?? date('Y-m-d'));
            $kondisiAkhir = (string) ($_POST['kondisi_akhir'] ?? 'Baik');

            if ($idLaporan <= 0 || $tindakan === '') {
                throw new RuntimeException('Tindakan perbaikan wajib diisi.');
            }
            $pdo->prepare("INSERT INTO perbaikan (id_laporan, tindakan, tanggal_perbaikan) VALUES (?, ?, ?)")
                ->execute([$idLaporan, $tindakan, $tgl]);
            $pdo->prepare("UPDATE inventaris SET kondisi = ? WHERE id_barang = ?")->execute([$kondisiAkhir, $idBarang]);

            setFlash('success', 'Tindakan perbaikan berhasil dicatat.');
            $targetTab = 'kerusakan';
        } elseif ($action === 'delete_kerusakan') {
            $idLap = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM perbaikan WHERE id_laporan = ?")->execute([$idLap]);
            $pdo->prepare("DELETE FROM laporan_kerusakan WHERE id_laporan = ?")->execute([$idLap]);
            $pdo->commit();
            setFlash('success', 'Laporan kerusakan dihapus.');
            $targetTab = 'kerusakan';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/inventaris.php?tab=' . urlencode($targetTab));
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterKondisi = trim((string) ($_GET['kondisi'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$katList = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori_barang ORDER BY nama_kategori ASC")->fetchAll();
$barangOptions = $pdo->query("SELECT id_barang, kode_barang, nama_barang FROM inventaris ORDER BY nama_barang ASC")->fetchAll();
$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();

if ($tab === 'barang') {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(i.nama_barang LIKE ? OR i.kode_barang LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%");
    }
    if ($filterKondisi !== '') {
        $where[] = "i.kondisi = ?";
        $params[] = $filterKondisi;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM inventaris i {$whereSql}",
        "SELECT i.*, kb.nama_kategori,
                COALESCE((SELECT SUM(dp.jumlah_pinjam) FROM detail_peminjaman dp WHERE dp.id_barang = i.id_barang), 0) AS total_dipinjam
         FROM inventaris i
         JOIN kategori_barang kb ON i.id_kategori = kb.id_kategori
         {$whereSql}
         ORDER BY i.id_barang DESC",
        $params,
        $page,
        10
    );
} else {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(i.nama_barang LIKE ? OR lk.deskripsi LIKE ? OR m.nama LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM laporan_kerusakan lk JOIN inventaris i ON lk.id_barang = i.id_barang JOIN mahasiswa m ON lk.nim = m.nim {$whereSql}",
        "SELECT lk.*, i.nama_barang, i.kode_barang, m.nama AS pelapor,
                (SELECT pb.tindakan FROM perbaikan pb WHERE pb.id_laporan = lk.id_laporan ORDER BY pb.id_perbaikan DESC LIMIT 1) AS tindakan_terakhir,
                (SELECT pb.tanggal_perbaikan FROM perbaikan pb WHERE pb.id_laporan = lk.id_laporan ORDER BY pb.id_perbaikan DESC LIMIT 1) AS tanggal_perbaikan
         FROM laporan_kerusakan lk
         JOIN inventaris i ON lk.id_barang = i.id_barang
         JOIN mahasiswa m ON lk.nim = m.nim
         {$whereSql}
         ORDER BY lk.tanggal_laporan DESC, lk.id_laporan DESC",
        $params,
        $page,
        10
    );
}
$rows = $pagination['rows'];

$pageTitle = 'Inventaris & Pemeliharaan';
$activePage = 'inventaris';
$breadcrumbs = [
    ['label' => 'Sarana & Prasarana', 'url' => null],
    ['label' => 'Inventaris', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Sarana &amp; Prasarana / Inventaris</div>
    <h1 class="page-title">Inventaris &amp; Laporan Kerusakan</h1>
    <p class="page-subtitle">Manajemen aset sarana laboratorium program studi, kondisi barang, pelaporan kerusakan, dan tindak lanjut perbaikan.</p>
  </div>
  <div class="page-actions">
    <?php if ($tab === 'barang'): ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openBarangModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Barang
      </button>
    <?php else: ?>
      <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#laporModal">
        <i data-lucide="alert-circle" style="width:16px;height:16px;"></i> Lapor Kerusakan
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="siprodi-tabs">
  <a href="?tab=barang" class="siprodi-tab <?= $tab === 'barang' ? 'active' : '' ?>">Daftar Inventaris</a>
  <a href="?tab=kerusakan" class="siprodi-tab <?= $tab === 'kerusakan' ? 'active' : '' ?>">Laporan Kerusakan &amp; Perbaikan</a>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari barang, kode, atau deskripsi...">
      </div>
      <?php if ($tab === 'barang'): ?>
        <select name="kondisi" class="form-select" style="width:auto;min-width:160px;">
          <option value="">Semua Kondisi</option>
          <?php foreach (['Baik','Perlu Perbaikan','Rusak'] as $opt): ?>
            <option value="<?= $opt ?>" <?= $filterKondisi === $opt ? 'selected' : '' ?>><?= $opt ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterKondisi !== ''): ?>
        <a href="?tab=<?= e($tab) ?>" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> item</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="boxes" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Tidak Ada Data</div>
      <div class="empty-state-desc">Belum ada data inventaris atau laporan kerusakan untuk filter ini.</div>
    </div>
  <?php elseif ($tab === 'barang'): ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Total Peminjaman</th>
            <th>Kondisi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= e($r['kode_barang']) ?></td>
              <td class="cell-primary"><?= e($r['nama_barang']) ?></td>
              <td><?= e($r['nama_kategori']) ?></td>
              <td class="tabular-nums"><?= (int) $r['total_dipinjam'] ?> unit tercatat</td>
              <td><?= statusBadge($r['kondisi']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openBarangModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Barang
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_barang" data-id="<?= (int) $r['id_barang'] ?>" data-label="<?= e($r['nama_barang']) ?>">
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
            <th>Tanggal</th>
            <th>Barang &amp; Pelapor</th>
            <th>Deskripsi Kerusakan</th>
            <th>Tindakan Perbaikan</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $statusLap = !empty($r['tindakan_terakhir']) ? 'Sudah Diperbaiki' : 'Menunggu Perbaikan';
          ?>
            <tr>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_laporan']) ?></td>
              <td>
                <div class="cell-primary"><?= e($r['nama_barang']) ?></div>
                <div class="cell-secondary"><?= e($r['kode_barang']) ?> · Oleh <?= e($r['pelapor']) ?></div>
              </td>
              <td style="max-width:260px;"><?= e($r['deskripsi']) ?></td>
              <td style="max-width:240px;">
                <?php if (!empty($r['tindakan_terakhir'])): ?>
                  <div style="font-size:13px;"><?= e($r['tindakan_terakhir']) ?></div>
                  <div class="cell-secondary tabular-nums"><?= formatTanggal($r['tanggal_perbaikan']) ?></div>
                <?php else: ?>
                  <span class="text-secondary" style="font-size:12px;">Belum ditangani</span>
                <?php endif; ?>
              </td>
              <td><?= statusBadge($statusLap) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-primary"
                              onclick='openPerbaikanModal(<?= (int) $r["id_laporan"] ?>, <?= (int) $r["id_barang"] ?>, <?= json_encode($r["nama_barang"]) ?>)'>
                        <i data-lucide="wrench" style="width:14px;height:14px;"></i> Catat Perbaikan
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_kerusakan" data-id="<?= (int) $r['id_laporan'] ?>" data-label="laporan kerusakan ini">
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

  <?= renderPagination($pagination, ['tab' => $tab, 'q' => $q, 'kondisi' => $filterKondisi]) ?>
</div>

<!-- Modal Tambah/Edit Barang -->
<div class="modal fade" id="barangModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="barangModalTitle">Tambah Barang Inventaris</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_barang">
        <input type="hidden" name="tab" value="barang">
        <input type="hidden" name="id" id="inv_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">Kode Barang</label>
              <input type="text" name="kode_barang" id="inv_kode" class="form-control" placeholder="INV-011" required>
            </div>
            <div class="col-md-7">
              <label class="form-label">Kategori</label>
              <select name="id_kategori" id="inv_kat" class="form-select" required>
                <?php foreach ($katList as $kt): ?>
                  <option value="<?= (int) $kt['id_kategori'] ?>"><?= e($kt['nama_kategori']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-7">
              <label class="form-label">Nama Barang</label>
              <input type="text" name="nama_barang" id="inv_nama" class="form-control" required>
            </div>
            <div class="col-md-5">
              <label class="form-label">Kondisi</label>
              <select name="kondisi" id="inv_kondisi" class="form-select">
                <?php foreach (['Baik','Perlu Perbaikan','Rusak'] as $k): ?>
                  <option value="<?= $k ?>"><?= $k ?></option>
                <?php endforeach; ?>
              </select>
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

<!-- Modal Lapor Kerusakan -->
<div class="modal fade" id="laporModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Laporkan Kerusakan Barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_kerusakan">
        <input type="hidden" name="tab" value="kerusakan">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Barang Inventaris</label>
            <select name="id_barang" class="form-select" required>
              <?php foreach ($barangOptions as $bo): ?>
                <option value="<?= (int) $bo['id_barang'] ?>"><?= e($bo['kode_barang'] . ' — ' . $bo['nama_barang']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-7">
              <label class="form-label">Pelapor (Mahasiswa)</label>
              <select name="nim" class="form-select" required>
                <?php foreach ($mahasiswaList as $m): ?>
                  <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label">Tanggal Laporan</label>
              <input type="date" name="tanggal_laporan" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
          </div>
          <div>
            <label class="form-label">Deskripsi Kerusakan</label>
            <textarea name="deskripsi" class="form-control" rows="3" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Kirim Laporan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Catat Perbaikan -->
<div class="modal fade" id="perbaikanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tindak Lanjut Perbaikan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_perbaikan">
        <input type="hidden" name="tab" value="kerusakan">
        <input type="hidden" name="id_laporan" id="pb_id_laporan" value="0">
        <input type="hidden" name="id_barang" id="pb_id_barang" value="0">
        <div class="modal-body">
          <div class="fw-semibold mb-3" id="pb_nama_barang"></div>
          <div class="mb-3">
            <label class="form-label">Tindakan Perbaikan</label>
            <input type="text" name="tindakan" class="form-control" required>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Tanggal Perbaikan</label>
              <input type="date" name="tanggal_perbaikan" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kondisi Barang Setelahnya</label>
              <select name="kondisi_akhir" class="form-select">
                <option value="Baik">Baik</option>
                <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                <option value="Rusak">Rusak</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Perbaikan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const barangModal = new bootstrap.Modal(document.getElementById('barangModal'));
const perbaikanModal = new bootstrap.Modal(document.getElementById('perbaikanModal'));

function openBarangModal(mode, row = null) {
  document.getElementById('barangModalTitle').textContent = mode === 'create' ? 'Tambah Barang Inventaris' : 'Edit Barang Inventaris';
  document.getElementById('inv_id').value = row ? row.id_barang : 0;
  if (row) {
    document.getElementById('inv_kode').value = row.kode_barang;
    document.getElementById('inv_kat').value = row.id_kategori;
    document.getElementById('inv_nama').value = row.nama_barang;
    document.getElementById('inv_kondisi').value = row.kondisi;
  } else {
    document.getElementById('inv_kode').value = '';
    document.getElementById('inv_nama').value = '';
    document.getElementById('inv_kondisi').value = 'Baik';
  }
  barangModal.show();
}

function openPerbaikanModal(idLaporan, idBarang, namaBarang) {
  document.getElementById('pb_id_laporan').value = idLaporan;
  document.getElementById('pb_id_barang').value = idBarang;
  document.getElementById('pb_nama_barang').textContent = namaBarang;
  perbaikanModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
