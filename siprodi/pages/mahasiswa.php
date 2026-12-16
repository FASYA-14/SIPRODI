<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireStaff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $idProdi = (int) ($_POST['id_prodi'] ?? 0);
            $nama = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $angkatan = (int) ($_POST['angkatan'] ?? date('Y'));

            if ($nim === '' || $nama === '' || $idProdi <= 0) {
                throw new RuntimeException('NIM, Program Studi, dan Nama wajib diisi.');
            }
            $st = $pdo->prepare("INSERT INTO mahasiswa (nim, id_prodi, nama, email, angkatan) VALUES (?, ?, ?, ?, ?)");
            $st->execute([$nim, $idProdi, $nama, $email !== '' ? $email : null, $angkatan]);
            setFlash('success', "Mahasiswa {$nama} ({$nim}) berhasil ditambahkan.");
        } elseif ($action === 'update') {
            $origNim = trim((string) ($_POST['orig_nim'] ?? ''));
            $idProdi = (int) ($_POST['id_prodi'] ?? 0);
            $nama = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $angkatan = (int) ($_POST['angkatan'] ?? date('Y'));

            $st = $pdo->prepare("UPDATE mahasiswa SET id_prodi = ?, nama = ?, email = ?, angkatan = ? WHERE nim = ?");
            $st->execute([$idProdi, $nama, $email !== '' ? $email : null, $angkatan, $origNim]);
            setFlash('success', "Data mahasiswa {$nama} berhasil diperbarui.");
        } elseif ($action === 'delete') {
            $nim = trim((string) ($_POST['id'] ?? ''));
            $pdo->prepare("DELETE FROM mahasiswa WHERE nim = ?")->execute([$nim]);
            setFlash('success', "Data mahasiswa {$nim} berhasil dihapus.");
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/mahasiswa.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterAngkatan = trim((string) ($_GET['angkatan'] ?? ''));
$filterProdi = (int) ($_GET['prodi'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$prodiList = $pdo->query("SELECT id_prodi, nama_prodi, jenjang FROM prodi ORDER BY nama_prodi ASC")->fetchAll();
$angkatanList = $pdo->query("SELECT DISTINCT angkatan FROM mahasiswa ORDER BY angkatan DESC")->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(m.nim LIKE ? OR m.nama LIKE ? OR m.email LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($filterAngkatan !== '') {
    $where[] = "m.angkatan = ?";
    $params[] = $filterAngkatan;
}
if ($filterProdi > 0) {
    $where[] = "m.id_prodi = ?";
    $params[] = $filterProdi;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM mahasiswa m {$whereSql}",
    "SELECT m.*, p.nama_prodi, p.jenjang,
            (SELECT s.judul FROM skripsi s WHERE s.nim = m.nim ORDER BY s.id_skripsi DESC LIMIT 1) AS judul_skripsi,
            (SELECT s.status FROM skripsi s WHERE s.nim = m.nim ORDER BY s.id_skripsi DESC LIMIT 1) AS status_skripsi,
            (SELECT dk.tanggal_lulus FROM data_kelulusan dk WHERE dk.nim = m.nim LIMIT 1) AS tanggal_lulus
     FROM mahasiswa m
     JOIN prodi p ON m.id_prodi = p.id_prodi
     {$whereSql}
     ORDER BY m.angkatan DESC, m.nama ASC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Data Mahasiswa';
$activePage = 'mahasiswa';
$breadcrumbs = [
    ['label' => 'Data Master', 'url' => appUrl('pages/master.php')],
    ['label' => 'Mahasiswa', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Data Master / Mahasiswa</div>
    <h1 class="page-title">Direktori Mahasiswa</h1>
    <p class="page-subtitle">Kelola data induk mahasiswa program studi, angkatan, serta keterhubungan tugas akhir dan kelulusan.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openMahasiswaModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i>
      Tambah Mahasiswa
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari NIM, nama, atau email...">
      </div>
      <select name="prodi" class="form-select" style="width:auto;min-width:190px;">
        <option value="0">Semua Program Studi</option>
        <?php foreach ($prodiList as $pr): ?>
          <option value="<?= (int) $pr['id_prodi'] ?>" <?= $filterProdi === (int) $pr['id_prodi'] ? 'selected' : '' ?>>
            <?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="angkatan" class="form-select" style="width:auto;min-width:140px;">
        <option value="">Semua Angkatan</option>
        <?php foreach ($angkatanList as $ang): ?>
          <option value="<?= e($ang) ?>" <?= $filterAngkatan === (string) $ang ? 'selected' : '' ?>><?= e($ang) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterAngkatan !== '' || $filterProdi > 0): ?>
        <a href="mahasiswa.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> mahasiswa</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="users" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Tidak Ada Data Mahasiswa</div>
      <div class="empty-state-desc">Tidak ditemukan mahasiswa yang cocok dengan filter yang dipilih.</div>
      <button type="button" class="btn btn-siprodi-primary" onclick="openMahasiswaModal('create')">Tambah Mahasiswa</button>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>NIM</th>
            <th>Mahasiswa</th>
            <th>Program Studi</th>
            <th>Angkatan</th>
            <th>Status Akademik</th>
            <th>Tugas Akhir</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $statusAkad = !empty($r['tanggal_lulus']) ? 'Selesai' : 'Berjalan';
            $statusLabel = !empty($r['tanggal_lulus']) ? 'Lulus' : 'Aktif';
            $r['status_label'] = $statusLabel;
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= e($r['nim']) ?></td>
              <td><?= userAvatar($r['nama'], $r['email'] ?: '-') ?></td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <td class="tabular-nums"><?= e($r['angkatan']) ?></td>
              <td>
                <span class="siprodi-badge <?= !empty($r['tanggal_lulus']) ? 'badge-info' : 'badge-success' ?>">
                  <span class="badge-dot"></span><?= e($statusLabel) ?>
                </span>
              </td>
              <td style="max-width:250px;">
                <?php if (!empty($r['judul_skripsi'])): ?>
                  <div class="text-truncate" style="font-size:12.5px;" title="<?= e($r['judul_skripsi']) ?>"><?= e($r['judul_skripsi']) ?></div>
                  <div class="mt-1"><?= statusBadge($r['status_skripsi']) ?></div>
                <?php else: ?>
                  <span class="text-secondary" style="font-size:12px;">Belum mengajukan</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='viewMahasiswa(<?= $jsonRow ?>)'>
                        <i data-lucide="eye" style="width:14px;height:14px;"></i> Detail Mahasiswa
                      </button>
                    </li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openMahasiswaModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Data
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= e($r['nim']) ?>" data-label="<?= e($r['nama'] . ' (' . $r['nim'] . ')') ?>">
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
    <?= renderPagination($pagination, ['q' => $q, 'angkatan' => $filterAngkatan, 'prodi' => $filterProdi]) ?>
  <?php endif; ?>
</div>

<!-- Modal Tambah/Edit Mahasiswa -->
<div class="modal fade" id="mahasiswaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="mhsModalTitle">Tambah Mahasiswa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" id="mhsAction" value="create">
        <input type="hidden" name="orig_nim" id="mhsOrigNim" value="">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">NIM</label>
              <input type="text" name="nim" id="m_nim" class="form-control" required>
            </div>
            <div class="col-md-7">
              <label class="form-label">Program Studi</label>
              <select name="id_prodi" id="m_id_prodi" class="form-select" required>
                <?php foreach ($prodiList as $pr): ?>
                  <option value="<?= (int) $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Nama Lengkap</label>
              <input type="text" name="nama" id="m_nama" class="form-control" required>
            </div>
            <div class="col-md-7">
              <label class="form-label">Email</label>
              <input type="email" name="email" id="m_email" class="form-control">
            </div>
            <div class="col-md-5">
              <label class="form-label">Angkatan</label>
              <input type="number" name="angkatan" id="m_angkatan" class="form-control" min="2015" max="2035" value="2025" required>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Data</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Detail Mahasiswa -->
<div class="modal fade" id="detailMhsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Mahasiswa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="detailMhsBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const mhsModal = new bootstrap.Modal(document.getElementById('mahasiswaModal'));
const detailMhsModal = new bootstrap.Modal(document.getElementById('detailMhsModal'));

function openMahasiswaModal(mode, row = null) {
  document.getElementById('mhsAction').value = mode;
  document.getElementById('mhsModalTitle').textContent = mode === 'create' ? 'Tambah Mahasiswa' : 'Edit Mahasiswa';
  document.getElementById('mhsOrigNim').value = row ? row.nim : '';

  const nimInput = document.getElementById('m_nim');
  nimInput.value = row ? row.nim : '';
  nimInput.readOnly = (mode === 'update');

  document.getElementById('m_id_prodi').value = row ? row.id_prodi : document.getElementById('m_id_prodi').options[0]?.value;
  document.getElementById('m_nama').value = row ? row.nama : '';
  document.getElementById('m_email').value = row && row.email ? row.email : '';
  document.getElementById('m_angkatan').value = row ? row.angkatan : '2025';
  mhsModal.show();
}

function viewMahasiswa(row) {
  document.getElementById('detailMhsBody').innerHTML = `
    <div class="d-flex flex-column gap-3">
      <div class="p-3 rounded-3 border bg-light">
        <div class="fw-bold" style="font-size:16px;">${escapeHtml(row.nama)}</div>
        <div class="text-secondary" style="font-size:13px;">NIM ${escapeHtml(row.nim)} · ${escapeHtml(row.jenjang + ' ' + row.nama_prodi)}</div>
      </div>
      <div class="row g-2" style="font-size:13.5px;">
        <div class="col-5 text-secondary">Email</div><div class="col-7 fw-medium">${escapeHtml(row.email || '-')}</div>
        <div class="col-5 text-secondary">Angkatan</div><div class="col-7 fw-medium">${escapeHtml(row.angkatan)}</div>
        <div class="col-5 text-secondary">Status Akademik</div><div class="col-7 fw-medium">${escapeHtml(row.status_label || 'Aktif')}</div>
        <div class="col-5 text-secondary">Judul Skripsi</div><div class="col-7 fw-medium">${escapeHtml(row.judul_skripsi || 'Belum ada pengajuan')}</div>
      </div>
    </div>
  `;
  detailMhsModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
