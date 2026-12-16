<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save_pengajuan') {
            $id = (int) ($_POST['id'] ?? 0);
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $idJenis = (int) ($_POST['id_jenis_validasi'] ?? 0);
            $tanggal = (string) ($_POST['tanggal_pengajuan'] ?? date('Y-m-d'));
            $status = (string) ($_POST['status'] ?? 'Diajukan');
            $namaFile = trim((string) ($_POST['nama_file'] ?? ''));

            if ($nim === '' || $idJenis <= 0) {
                throw new RuntimeException('Mahasiswa dan jenis validasi wajib diisi.');
            }

            if ($id > 0) {
                $pdo->prepare("UPDATE pengajuan_validasi SET nim = ?, id_jenis_validasi = ?, tanggal_pengajuan = ?, status = ? WHERE id_pengajuan = ?")
                    ->execute([$nim, $idJenis, $tanggal, $status, $id]);
                if ($namaFile !== '') {
                    $pdo->prepare("INSERT INTO dokumen_validasi (id_pengajuan, nama_file) VALUES (?, ?)")->execute([$id, $namaFile]);
                }
                setFlash('success', 'Pengajuan validasi berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO pengajuan_validasi (nim, id_jenis_validasi, tanggal_pengajuan, status) VALUES (?, ?, ?, ?)")
                    ->execute([$nim, $idJenis, $tanggal, $status]);
                $newId = (int) $pdo->lastInsertId();
                if ($namaFile !== '') {
                    $pdo->prepare("INSERT INTO dokumen_validasi (id_pengajuan, nama_file) VALUES (?, ?)")
                        ->execute([$newId, $namaFile]);
                }
                setFlash('success', 'Pengajuan validasi baru berhasil diajukan.');
            }
        } elseif ($action === 'assign_validator') {
            $idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
            $nidn = trim((string) ($_POST['nidn'] ?? ''));
            if ($idPengajuan <= 0 || $nidn === '') {
                throw new RuntimeException('Pilih validator terlebih dahulu.');
            }
            $pdo->prepare("INSERT INTO penugasan_validator (id_pengajuan, nidn, tanggal_penugasan) VALUES (?, ?, CURDATE())")
                ->execute([$idPengajuan, $nidn]);
            $pdo->prepare("INSERT IGNORE INTO relasi_pengajuan_dosen (id_pengajuan, nidn) VALUES (?, ?)")
                ->execute([$idPengajuan, $nidn]);
            $pdo->prepare("UPDATE pengajuan_validasi SET status = 'Diproses' WHERE id_pengajuan = ? AND status = 'Diajukan'")
                ->execute([$idPengajuan]);
            setFlash('success', 'Validator berhasil ditugaskan.');
        } elseif ($action === 'submit_hasil') {
            $idPenugasan = (int) ($_POST['id_penugasan'] ?? 0);
            $idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
            $hasil = (string) ($_POST['hasil'] ?? 'Layak');
            $catatan = trim((string) ($_POST['catatan'] ?? ''));

            if ($idPenugasan <= 0 || $catatan === '') {
                throw new RuntimeException('Penugasan dan catatan hasil validasi wajib diisi.');
            }
            $pdo->prepare("INSERT INTO hasil_validasi (id_penugasan, hasil, catatan) VALUES (?, ?, ?)")
                ->execute([$idPenugasan, $hasil, $catatan]);

            $newStatus = $hasil === 'Layak' ? 'Disetujui' : ($hasil === 'Revisi' ? 'Diproses' : 'Ditolak');
            $pdo->prepare("UPDATE pengajuan_validasi SET status = ? WHERE id_pengajuan = ?")
                ->execute([$newStatus, $idPengajuan]);
            setFlash('success', 'Hasil validasi berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE hv FROM hasil_validasi hv JOIN penugasan_validator pv ON hv.id_penugasan = pv.id_penugasan WHERE pv.id_pengajuan = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM penugasan_validator WHERE id_pengajuan = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM dokumen_validasi WHERE id_pengajuan = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM relasi_pengajuan_dosen WHERE id_pengajuan = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM pengajuan_validasi WHERE id_pengajuan = ?")->execute([$id]);
            $pdo->commit();
            setFlash('success', 'Pengajuan validasi berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/validasi.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterJenis = (int) ($_GET['jenis'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();
$dosenList = $pdo->query("SELECT nidn, nama FROM dosen ORDER BY nama ASC")->fetchAll();
$jenisList = $pdo->query("SELECT id_jenis, nama_validasi FROM jenis_validasi ORDER BY nama_validasi ASC")->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(m.nama LIKE ? OR m.nim LIKE ? OR jv.nama_validasi LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($filterStatus !== '') {
    $where[] = "pv.status = ?";
    $params[] = $filterStatus;
}
if ($filterJenis > 0) {
    $where[] = "pv.id_jenis_validasi = ?";
    $params[] = $filterJenis;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM pengajuan_validasi pv JOIN mahasiswa m ON pv.nim = m.nim JOIN jenis_validasi jv ON pv.id_jenis_validasi = jv.id_jenis {$whereSql}",
    "SELECT pv.*, m.nama AS nama_mahasiswa, jv.nama_validasi,
            (SELECT dv.nama_file FROM dokumen_validasi dv WHERE dv.id_pengajuan = pv.id_pengajuan ORDER BY dv.id_dokumen DESC LIMIT 1) AS nama_file,
            (SELECT pn.id_penugasan FROM penugasan_validator pn WHERE pn.id_pengajuan = pv.id_pengajuan ORDER BY pn.id_penugasan DESC LIMIT 1) AS id_penugasan,
            (SELECT d.nama FROM penugasan_validator pn JOIN dosen d ON pn.nidn = d.nidn WHERE pn.id_pengajuan = pv.id_pengajuan ORDER BY pn.id_penugasan DESC LIMIT 1) AS validator_nama,
            (SELECT hv.hasil FROM penugasan_validator pn JOIN hasil_validasi hv ON pn.id_penugasan = hv.id_penugasan WHERE pn.id_pengajuan = pv.id_pengajuan ORDER BY hv.id_hasil DESC LIMIT 1) AS hasil_terakhir,
            (SELECT hv.catatan FROM penugasan_validator pn JOIN hasil_validasi hv ON pn.id_penugasan = hv.id_penugasan WHERE pn.id_pengajuan = pv.id_pengajuan ORDER BY hv.id_hasil DESC LIMIT 1) AS catatan_hasil
     FROM pengajuan_validasi pv
     JOIN mahasiswa m ON pv.nim = m.nim
     JOIN jenis_validasi jv ON pv.id_jenis_validasi = jv.id_jenis
     {$whereSql}
     ORDER BY pv.tanggal_pengajuan DESC, pv.id_pengajuan DESC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Validasi Penelitian';
$activePage = 'validasi';
$breadcrumbs = [
    ['label' => 'Akademik', 'url' => null],
    ['label' => 'Validasi Penelitian', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Akademik / Validasi Penelitian</div>
    <h1 class="page-title">Validasi Media &amp; Soal Penelitian</h1>
    <p class="page-subtitle">Pengajuan validasi instrumen, lampiran dokumen, penugasan dosen validator, serta catatan hasil kelayakan.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openValidasiModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i> Ajukan Validasi
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari mahasiswa atau jenis validasi...">
      </div>
      <select name="jenis" class="form-select" style="width:auto;min-width:190px;">
        <option value="0">Semua Jenis Validasi</option>
        <?php foreach ($jenisList as $jn): ?>
          <option value="<?= (int) $jn['id_jenis'] ?>" <?= $filterJenis === (int) $jn['id_jenis'] ? 'selected' : '' ?>><?= e($jn['nama_validasi']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-select" style="width:auto;min-width:140px;">
        <option value="">Semua Status</option>
        <?php foreach (['Diajukan','Diproses','Disetujui','Ditolak'] as $st): ?>
          <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterStatus !== '' || $filterJenis > 0): ?>
        <a href="validasi.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> pengajuan</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="shield-check" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Pengajuan Validasi</div>
      <div class="empty-state-desc">Tidak ditemukan pengajuan validasi instrumen untuk filter yang aktif.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Mahasiswa</th>
            <th>Jenis Validasi &amp; Berkas</th>
            <th>Validator</th>
            <th>Hasil &amp; Catatan</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_pengajuan']) ?></td>
              <td><?= userAvatar($r['nama_mahasiswa'], 'NIM ' . $r['nim']) ?></td>
              <td>
                <div class="fw-medium"><?= e($r['nama_validasi']) ?></div>
                <div class="cell-secondary"><?= !empty($r['nama_file']) ? e($r['nama_file']) : 'Belum ada berkas' ?></div>
              </td>
              <td><?= e($r['validator_nama'] ?: 'Belum ditugaskan') ?></td>
              <td style="max-width:240px;">
                <?php if (!empty($r['hasil_terakhir'])): ?>
                  <div class="mb-1"><?= statusBadge($r['hasil_terakhir']) ?></div>
                  <div class="cell-secondary text-truncate" title="<?= e($r['catatan_hasil']) ?>"><?= e($r['catatan_hasil']) ?></div>
                <?php else: ?>
                  <span class="text-secondary" style="font-size:12px;">Belum dinilai</span>
                <?php endif; ?>
              </td>
              <td><?= statusBadge($r['status']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openAssignModal(<?= (int) $r["id_pengajuan"] ?>, <?= json_encode($r["nama_mahasiswa"] . " — " . $r["nama_validasi"]) ?>)'>
                        <i data-lucide="user-plus" style="width:14px;height:14px;"></i> Tugaskan Validator
                      </button>
                    </li>
                    <?php if (!empty($r['id_penugasan'])): ?>
                      <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-success" onclick='openHasilModal(<?= (int) $r["id_penugasan"] ?>, <?= (int) $r["id_pengajuan"] ?>, <?= json_encode($r["nama_mahasiswa"] . " — " . $r["nama_validasi"]) ?>)'>
                          <i data-lucide="clipboard-check" style="width:14px;height:14px;"></i> Input Hasil Validasi
                        </button>
                      </li>
                    <?php endif; ?>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openValidasiModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Pengajuan
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= (int) $r['id_pengajuan'] ?>" data-label="pengajuan #<?= (int) $r['id_pengajuan'] ?>">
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
    <?= renderPagination($pagination, ['q' => $q, 'status' => $filterStatus, 'jenis' => $filterJenis]) ?>
  <?php endif; ?>
</div>

<!-- Modal Ajukan / Edit Validasi -->
<div class="modal fade" id="validasiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="validasiModalTitle">Ajukan Validasi Penelitian</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_pengajuan">
        <input type="hidden" name="id" id="v_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Mahasiswa</label>
              <select name="nim" id="v_nim" class="form-select" required>
                <?php foreach ($mahasiswaList as $m): ?>
                  <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jenis Validasi</label>
              <select name="id_jenis_validasi" id="v_jenis" class="form-select" required>
                <?php foreach ($jenisList as $jn): ?>
                  <option value="<?= (int) $jn['id_jenis'] ?>"><?= e($jn['nama_validasi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Pengajuan</label>
              <input type="date" name="tanggal_pengajuan" id="v_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" id="v_status" class="form-select">
                <?php foreach (['Diajukan','Diproses','Disetujui','Ditolak'] as $st): ?>
                  <option value="<?= $st ?>"><?= $st ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Nama Berkas Dokumen (Opsional)</label>
              <input type="text" name="nama_file" id="v_nama_file" class="form-control" placeholder="Contoh: instrumen_penelitian.pdf">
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

<!-- Modal Tugaskan Validator -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tugaskan Validator</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="assign_validator">
        <input type="hidden" name="id_pengajuan" id="a_id_pengajuan" value="0">
        <div class="modal-body">
          <div class="text-secondary mb-2" style="font-size:12.5px;" id="a_judul"></div>
          <label class="form-label">Dosen Validator</label>
          <select name="nidn" class="form-select" required>
            <?php foreach ($dosenList as $d): ?>
              <option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Tugaskan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Input Hasil Validasi -->
<div class="modal fade" id="hasilModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Input Hasil Validasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="submit_hasil">
        <input type="hidden" name="id_penugasan" id="h_id_penugasan" value="0">
        <input type="hidden" name="id_pengajuan" id="h_id_pengajuan" value="0">
        <div class="modal-body">
          <div class="text-secondary mb-3" style="font-size:12.5px;" id="h_judul"></div>
          <div class="mb-3">
            <label class="form-label">Keputusan Kelayakan</label>
            <select name="hasil" class="form-select" required>
              <option value="Layak">Layak</option>
              <option value="Revisi">Revisi</option>
              <option value="Tidak Layak">Tidak Layak</option>
            </select>
          </div>
          <div>
            <label class="form-label">Catatan Validator</label>
            <textarea name="catatan" class="form-control" rows="3" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Hasil</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const validasiModal = new bootstrap.Modal(document.getElementById('validasiModal'));
const assignModal = new bootstrap.Modal(document.getElementById('assignModal'));
const hasilModal = new bootstrap.Modal(document.getElementById('hasilModal'));

function openValidasiModal(mode, row = null) {
  document.getElementById('validasiModalTitle').textContent = mode === 'create' ? 'Ajukan Validasi Penelitian' : 'Edit Pengajuan Validasi';
  document.getElementById('v_id').value = row ? row.id_pengajuan : 0;
  if (row) {
    document.getElementById('v_nim').value = row.nim;
    document.getElementById('v_jenis').value = row.id_jenis_validasi;
    document.getElementById('v_tanggal').value = row.tanggal_pengajuan;
    document.getElementById('v_status').value = row.status;
    document.getElementById('v_nama_file').value = '';
  } else {
    document.getElementById('v_status').value = 'Diajukan';
    document.getElementById('v_nama_file').value = '';
  }
  validasiModal.show();
}

function openAssignModal(idPengajuan, judul) {
  document.getElementById('a_id_pengajuan').value = idPengajuan;
  document.getElementById('a_judul').textContent = judul;
  assignModal.show();
}

function openHasilModal(idPenugasan, idPengajuan, judul) {
  document.getElementById('h_id_penugasan').value = idPenugasan;
  document.getElementById('h_id_pengajuan').value = idPengajuan;
  document.getElementById('h_judul').textContent = judul;
  hasilModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
