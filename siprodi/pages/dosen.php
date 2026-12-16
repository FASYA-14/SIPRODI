<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireStaff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $nidn = trim((string) ($_POST['nidn'] ?? ''));
            $idProdi = (int) ($_POST['id_prodi'] ?? 0);
            $nama = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));

            if ($nidn === '' || $nama === '' || $idProdi <= 0) {
                throw new RuntimeException('NIDN, Prodi, dan Nama wajib diisi.');
            }
            $st = $pdo->prepare("INSERT INTO dosen (nidn, id_prodi, nama, email) VALUES (?, ?, ?, ?)");
            $st->execute([$nidn, $idProdi, $nama, $email !== '' ? $email : null]);
            setFlash('success', "Dosen {$nama} berhasil ditambahkan.");
        } elseif ($action === 'update') {
            $origNidn = trim((string) ($_POST['orig_nidn'] ?? ''));
            $idProdi = (int) ($_POST['id_prodi'] ?? 0);
            $nama = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));

            $st = $pdo->prepare("UPDATE dosen SET id_prodi = ?, nama = ?, email = ? WHERE nidn = ?");
            $st->execute([$idProdi, $nama, $email !== '' ? $email : null, $origNidn]);
            setFlash('success', "Data dosen {$nama} berhasil diperbarui.");
        } elseif ($action === 'delete') {
            $nidn = trim((string) ($_POST['id'] ?? ''));
            $pdo->prepare("DELETE FROM dosen WHERE nidn = ?")->execute([$nidn]);
            setFlash('success', "Data dosen {$nidn} berhasil dihapus.");
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/dosen.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterProdi = (int) ($_GET['prodi'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$prodiList = $pdo->query("SELECT id_prodi, nama_prodi, jenjang FROM prodi ORDER BY nama_prodi ASC")->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(d.nidn LIKE ? OR d.nama LIKE ? OR d.email LIKE ?)";
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($filterProdi > 0) {
    $where[] = "d.id_prodi = ?";
    $params[] = $filterProdi;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pagination = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM dosen d {$whereSql}",
    "SELECT d.*, p.nama_prodi, p.jenjang,
            (SELECT COUNT(*) FROM dosen_pembimbing dp WHERE dp.nidn = d.nidn) AS jml_bimbingan,
            (SELECT COUNT(*) FROM penugasan_validator pv WHERE pv.nidn = d.nidn) AS jml_validator,
            (SELECT COUNT(*) FROM penelitian_dosen pd WHERE pd.nidn = d.nidn) AS jml_penelitian
     FROM dosen d
     JOIN prodi p ON d.id_prodi = p.id_prodi
     {$whereSql}
     ORDER BY d.nama ASC",
    $params,
    $page,
    10
);
$rows = $pagination['rows'];

$pageTitle = 'Data Dosen';
$activePage = 'dosen';
$breadcrumbs = [
    ['label' => 'Data Master', 'url' => appUrl('pages/master.php')],
    ['label' => 'Dosen', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Data Master / Dosen</div>
    <h1 class="page-title">Direktori Dosen</h1>
    <p class="page-subtitle">Daftar dosen program studi, beban bimbingan skripsi, penugasan validator, dan portofolio penelitian.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-primary" onclick="openDosenModal('create')">
      <i data-lucide="plus" style="width:16px;height:16px;"></i>
      Tambah Dosen
    </button>
  </div>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari NIDN, nama, atau email...">
      </div>
      <select name="prodi" class="form-select" style="width:auto;min-width:190px;">
        <option value="0">Semua Program Studi</option>
        <?php foreach ($prodiList as $pr): ?>
          <option value="<?= (int) $pr['id_prodi'] ?>" <?= $filterProdi === (int) $pr['id_prodi'] ? 'selected' : '' ?>>
            <?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterProdi > 0): ?>
        <a href="dosen.php" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> dosen</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="user-check" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Data Dosen</div>
      <div class="empty-state-desc">Tidak ada dosen yang cocok dengan kriteria pencarian Anda.</div>
      <button type="button" class="btn btn-siprodi-primary" onclick="openDosenModal('create')">Tambah Dosen</button>
    </div>
  <?php else: ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>NIDN</th>
            <th>Nama Dosen</th>
            <th>Program Studi</th>
            <th>Beban Bimbingan &amp; Riset</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= e($r['nidn']) ?></td>
              <td><?= userAvatar($r['nama'], $r['email'] ?: '-') ?></td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <td>
                <span class="siprodi-badge badge-info tabular-nums"><?= (int) $r['jml_bimbingan'] ?> Skripsi</span>
                <span class="siprodi-badge badge-warning tabular-nums ms-1"><?= (int) $r['jml_validator'] ?> Validasi</span>
                <span class="siprodi-badge badge-neutral tabular-nums ms-1"><?= (int) $r['jml_penelitian'] ?> Riset</span>
              </td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='viewDosen(<?= $jsonRow ?>)'>
                        <i data-lucide="eye" style="width:14px;height:14px;"></i> Profil Dosen
                      </button>
                    </li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openDosenModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Data
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete" data-id="<?= e($r['nidn']) ?>" data-label="<?= e($r['nama']) ?>">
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

<!-- Modal Tambah/Edit Dosen -->
<div class="modal fade" id="dosenModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="dosenModalTitle">Tambah Dosen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" id="dosenAction" value="create">
        <input type="hidden" name="orig_nidn" id="dosenOrigNidn" value="">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">NIDN</label>
              <input type="text" name="nidn" id="d_nidn" class="form-control" required>
            </div>
            <div class="col-md-7">
              <label class="form-label">Program Studi</label>
              <select name="id_prodi" id="d_id_prodi" class="form-select" required>
                <?php foreach ($prodiList as $pr): ?>
                  <option value="<?= (int) $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Nama Lengkap &amp; Gelar</label>
              <input type="text" name="nama" id="d_nama" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" name="email" id="d_email" class="form-control">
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

<!-- Modal Detail Dosen -->
<div class="modal fade" id="detailDosenModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Profil Dosen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="detailDosenBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const dosenModal = new bootstrap.Modal(document.getElementById('dosenModal'));
const detailDosenModal = new bootstrap.Modal(document.getElementById('detailDosenModal'));

function openDosenModal(mode, row = null) {
  document.getElementById('dosenAction').value = mode;
  document.getElementById('dosenModalTitle').textContent = mode === 'create' ? 'Tambah Dosen' : 'Edit Dosen';
  document.getElementById('dosenOrigNidn').value = row ? row.nidn : '';

  const nidnInput = document.getElementById('d_nidn');
  nidnInput.value = row ? row.nidn : '';
  nidnInput.readOnly = (mode === 'update');

  document.getElementById('d_id_prodi').value = row ? row.id_prodi : document.getElementById('d_id_prodi').options[0]?.value;
  document.getElementById('d_nama').value = row ? row.nama : '';
  document.getElementById('d_email').value = row && row.email ? row.email : '';
  dosenModal.show();
}

function viewDosen(row) {
  document.getElementById('detailDosenBody').innerHTML = `
    <div class="d-flex flex-column gap-3">
      <div class="p-3 rounded-3 border bg-light">
        <div class="fw-bold" style="font-size:16px;">${escapeHtml(row.nama)}</div>
        <div class="text-secondary" style="font-size:13px;">NIDN ${escapeHtml(row.nidn)}</div>
      </div>
      <div class="row g-2" style="font-size:13.5px;">
        <div class="col-5 text-secondary">Program Studi</div><div class="col-7 fw-medium">${escapeHtml(row.jenjang + ' ' + row.nama_prodi)}</div>
        <div class="col-5 text-secondary">Email</div><div class="col-7 fw-medium">${escapeHtml(row.email || '-')}</div>
        <div class="col-5 text-secondary">Skripsi Dibimbing</div><div class="col-7 fw-medium">${escapeHtml(row.jml_bimbingan)} mahasiswa</div>
        <div class="col-5 text-secondary">Penugasan Validator</div><div class="col-7 fw-medium">${escapeHtml(row.jml_validator)} pengajuan</div>
        <div class="col-5 text-secondary">Penelitian Tercatat</div><div class="col-7 fw-medium">${escapeHtml(row.jml_penelitian)} judul</div>
      </div>
    </div>
  `;
  detailDosenModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
