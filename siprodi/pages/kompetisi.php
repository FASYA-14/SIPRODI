<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$tab = (string) ($_GET['tab'] ?? 'kompetisi');
if (!in_array($tab, ['kompetisi', 'tim'], true)) {
    $tab = 'kompetisi';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetTab = (string) ($_POST['tab'] ?? $tab);

    try {
        if ($action === 'save_kompetisi') {
            $id = (int) ($_POST['id'] ?? 0);
            $idKat = (int) ($_POST['id_kategori'] ?? 0);
            $nama = trim((string) ($_POST['nama_lomba'] ?? ''));
            $penyelenggara = trim((string) ($_POST['penyelenggara'] ?? ''));
            $mulai = (string) ($_POST['tanggal_mulai'] ?? date('Y-m-d'));

            if ($nama === '' || $idKat <= 0) {
                throw new RuntimeException('Nama lomba dan kategori wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE kompetisi SET id_kategori=?, nama_lomba=?, penyelenggara=?, tanggal_mulai=? WHERE id_kompetisi=?")
                    ->execute([$idKat, $nama, $penyelenggara ?: null, $mulai ?: null, $id]);
                setFlash('success', 'Data kompetisi berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO kompetisi (id_kategori, nama_lomba, penyelenggara, tanggal_mulai) VALUES (?, ?, ?, ?)")
                    ->execute([$idKat, $nama, $penyelenggara ?: null, $mulai ?: null]);
                setFlash('success', 'Kompetisi baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_kompetisi') {
            $pdo->prepare("DELETE FROM kompetisi WHERE id_kompetisi = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Data kompetisi berhasil dihapus.');
        } elseif ($action === 'save_tim') {
            $idKomp = (int) ($_POST['id_kompetisi'] ?? 0);
            $namaTim = trim((string) ($_POST['nama_tim'] ?? ''));
            $nimKetua = trim((string) ($_POST['nim_ketua'] ?? ''));
            $nidnPendamping = trim((string) ($_POST['nidn_pendamping'] ?? ''));
            if ($idKomp <= 0 || $namaTim === '' || $nimKetua === '') {
                throw new RuntimeException('Kompetisi, nama tim, dan ketua tim wajib diisi.');
            }
            $pdo->prepare("INSERT INTO tim_kompetisi (id_kompetisi, nama_tim) VALUES (?, ?)")->execute([$idKomp, $namaTim]);
            $idTim = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO anggota_tim (id_tim, nim, posisi) VALUES (?, ?, 'Ketua')")->execute([$idTim, $nimKetua]);
            $pdo->prepare("INSERT IGNORE INTO relasi_mahasiswa_tim (nim, id_tim, posisi) VALUES (?, ?, 'Ketua')")->execute([$nimKetua, $idTim]);
            if ($nidnPendamping !== '') {
                $pdo->prepare("INSERT INTO dosen_pendamping (id_tim, nidn) VALUES (?, ?)")->execute([$idTim, $nidnPendamping]);
                $pdo->prepare("INSERT IGNORE INTO relasi_tim_dosen (id_tim, nidn) VALUES (?, ?)")->execute([$idTim, $nidnPendamping]);
            }
            setFlash('success', "Tim {$namaTim} berhasil didaftarkan.");
            $targetTab = 'tim';
        } elseif ($action === 'save_hasil') {
            $idTim = (int) ($_POST['id_tim'] ?? 0);
            $peringkat = trim((string) ($_POST['peringkat'] ?? ''));
            $statusMenang = (int) ($_POST['status_menang'] ?? 0);

            if ($idTim <= 0 || $peringkat === '') {
                throw new RuntimeException('Tim dan peringkat wajib diisi.');
            }
            $existing = $pdo->prepare("SELECT id_hasil FROM hasil_kompetisi WHERE id_tim = ? LIMIT 1");
            $existing->execute([$idTim]);
            $idHasil = $existing->fetchColumn();
            if ($idHasil) {
                $pdo->prepare("UPDATE hasil_kompetisi SET peringkat = ?, status_menang = ? WHERE id_hasil = ?")
                    ->execute([$peringkat, $statusMenang, $idHasil]);
            } else {
                $pdo->prepare("INSERT INTO hasil_kompetisi (id_tim, peringkat, status_menang) VALUES (?, ?, ?)")
                    ->execute([$idTim, $peringkat, $statusMenang]);
            }
            setFlash('success', 'Capaian hasil kompetisi berhasil disimpan.');
            $targetTab = 'tim';
        } elseif ($action === 'delete_tim') {
            $idTim = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM hasil_kompetisi WHERE id_tim = ?")->execute([$idTim]);
            $pdo->prepare("DELETE FROM dosen_pendamping WHERE id_tim = ?")->execute([$idTim]);
            $pdo->prepare("DELETE FROM anggota_tim WHERE id_tim = ?")->execute([$idTim]);
            $pdo->prepare("DELETE FROM relasi_mahasiswa_tim WHERE id_tim = ?")->execute([$idTim]);
            $pdo->prepare("DELETE FROM relasi_tim_dosen WHERE id_tim = ?")->execute([$idTim]);
            $pdo->prepare("DELETE FROM tim_kompetisi WHERE id_tim = ?")->execute([$idTim]);
            $pdo->commit();
            setFlash('success', 'Tim kompetisi berhasil dihapus.');
            $targetTab = 'tim';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/kompetisi.php?tab=' . urlencode($targetTab));
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterKat = (int) ($_GET['kategori'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$katList = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori_kompetisi ORDER BY nama_kategori ASC")->fetchAll();
$kompetisiOptions = $pdo->query("SELECT id_kompetisi, nama_lomba FROM kompetisi ORDER BY tanggal_mulai DESC")->fetchAll();
$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();
$dosenList = $pdo->query("SELECT nidn, nama FROM dosen ORDER BY nama ASC")->fetchAll();

if ($tab === 'kompetisi') {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(k.nama_lomba LIKE ? OR k.penyelenggara LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%");
    }
    if ($filterKat > 0) {
        $where[] = "k.id_kategori = ?";
        $params[] = $filterKat;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM kompetisi k {$whereSql}",
        "SELECT k.*, kk.nama_kategori,
                (SELECT COUNT(*) FROM tim_kompetisi tk WHERE tk.id_kompetisi = k.id_kompetisi) AS jumlah_tim
         FROM kompetisi k
         JOIN kategori_kompetisi kk ON k.id_kategori = kk.id_kategori
         {$whereSql}
         ORDER BY k.tanggal_mulai DESC, k.id_kompetisi DESC",
        $params,
        $page,
        10
    );
} else {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(tk.nama_tim LIKE ? OR k.nama_lomba LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%");
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM tim_kompetisi tk JOIN kompetisi k ON tk.id_kompetisi = k.id_kompetisi {$whereSql}",
        "SELECT tk.*, k.nama_lomba,
                (SELECT GROUP_CONCAT(CONCAT(m.nama, ' (', at2.posisi, ')') SEPARATOR ', ')
                 FROM anggota_tim at2 JOIN mahasiswa m ON at2.nim = m.nim WHERE at2.id_tim = tk.id_tim) AS anggota,
                (SELECT GROUP_CONCAT(d.nama SEPARATOR ', ')
                 FROM dosen_pendamping dp JOIN dosen d ON dp.nidn = d.nidn WHERE dp.id_tim = tk.id_tim) AS pendamping,
                (SELECT hk.peringkat FROM hasil_kompetisi hk WHERE hk.id_tim = tk.id_tim ORDER BY hk.id_hasil DESC LIMIT 1) AS peringkat,
                (SELECT hk.status_menang FROM hasil_kompetisi hk WHERE hk.id_tim = tk.id_tim ORDER BY hk.id_hasil DESC LIMIT 1) AS status_menang
         FROM tim_kompetisi tk
         JOIN kompetisi k ON tk.id_kompetisi = k.id_kompetisi
         {$whereSql}
         ORDER BY tk.id_tim DESC",
        $params,
        $page,
        10
    );
}
$rows = $pagination['rows'];

$pageTitle = 'Kompetisi Mahasiswa';
$activePage = 'kompetisi';
$breadcrumbs = [
    ['label' => 'Akademik', 'url' => null],
    ['label' => 'Kompetisi Mahasiswa', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Kemahasiswaan / Kompetisi &amp; Prestasi</div>
    <h1 class="page-title">Kompetisi &amp; Prestasi Mahasiswa</h1>
    <p class="page-subtitle">Daftar ajang lomba akademik, pendaftaran tim delegasi, dosen pendamping, dan pencatatan prestasi.</p>
  </div>
  <div class="page-actions">
    <?php if ($tab === 'kompetisi'): ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openKompetisiModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Kompetisi
      </button>
    <?php else: ?>
      <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#timModal">
        <i data-lucide="users" style="width:16px;height:16px;"></i> Daftarkan Tim
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="siprodi-tabs">
  <a href="?tab=kompetisi" class="siprodi-tab <?= $tab === 'kompetisi' ? 'active' : '' ?>">Daftar Kompetisi</a>
  <a href="?tab=tim" class="siprodi-tab <?= $tab === 'tim' ? 'active' : '' ?>">Tim Delegasi &amp; Prestasi</a>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari lomba, penyelenggara, atau tim...">
      </div>
      <?php if ($tab === 'kompetisi'): ?>
        <select name="kategori" class="form-select" style="width:auto;min-width:170px;">
          <option value="0">Semua Kategori</option>
          <?php foreach ($katList as $kt): ?>
            <option value="<?= (int) $kt['id_kategori'] ?>" <?= $filterKat === (int) $kt['id_kategori'] ? 'selected' : '' ?>><?= e($kt['nama_kategori']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <button type="submit" class="btn btn-siprodi-outline">Terapkan</button>
      <?php if ($q !== '' || $filterKat > 0): ?>
        <a href="?tab=<?= e($tab) ?>" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> data</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="trophy" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Tidak Ada Data</div>
      <div class="empty-state-desc">Belum ada kompetisi atau tim yang sesuai dengan filter Anda.</div>
    </div>
  <?php elseif ($tab === 'kompetisi'): ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Nama Lomba &amp; Penyelenggara</th>
            <th>Kategori</th>
            <th>Tanggal Mulai</th>
            <th>Tim Terdaftar</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td>
                <div class="cell-primary"><?= e($r['nama_lomba']) ?></div>
                <div class="cell-secondary"><?= e($r['penyelenggara'] ?: '-') ?></div>
              </td>
              <td><span class="badge bg-light text-dark border"><?= e($r['nama_kategori']) ?></span></td>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal_mulai']) ?></td>
              <td class="tabular-nums fw-semibold"><?= (int) $r['jumlah_tim'] ?> tim</td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openKompetisiModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Kompetisi
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_kompetisi" data-id="<?= (int) $r['id_kompetisi'] ?>" data-label="<?= e($r['nama_lomba']) ?>">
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
            <th>Nama Tim &amp; Lomba</th>
            <th>Anggota Tim</th>
            <th>Dosen Pendamping</th>
            <th>Capaian / Peringkat</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>
                <div class="cell-primary"><?= e($r['nama_tim']) ?></div>
                <div class="cell-secondary"><?= e($r['nama_lomba']) ?></div>
              </td>
              <td style="max-width:260px;font-size:12.5px;"><?= e($r['anggota'] ?: '-') ?></td>
              <td style="font-size:12.5px;"><?= e($r['pendamping'] ?: '-') ?></td>
              <td>
                <?php if (!empty($r['peringkat'])): ?>
                  <?= statusBadge((int) $r['status_menang'] === 1 ? 'Menang' : 'Peserta') ?>
                  <strong class="ms-1"><?= e($r['peringkat']) ?></strong>
                <?php else: ?>
                  <span class="text-secondary" style="font-size:12px;">Belum ada hasil</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-success"
                              onclick='openHasilModal(<?= (int) $r["id_tim"] ?>, <?= json_encode($r["nama_tim"]) ?>, <?= json_encode($r["peringkat"] ?? "") ?>, <?= (int) ($r["status_menang"] ?? 0) ?>)'>
                        <i data-lucide="award" style="width:14px;height:14px;"></i> Catat Prestasi
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_tim" data-id="<?= (int) $r['id_tim'] ?>" data-label="<?= e($r['nama_tim']) ?>">
                        <i data-lucide="trash-2" style="width:14px;height:14px;"></i> Hapus Tim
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

  <?= renderPagination($pagination, ['tab' => $tab, 'q' => $q, 'kategori' => $filterKat]) ?>
</div>

<!-- Modal Tambah/Edit Kompetisi -->
<div class="modal fade" id="kompetisiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="kompModalTitle">Tambah Kompetisi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_kompetisi">
        <input type="hidden" name="tab" value="kompetisi">
        <input type="hidden" name="id" id="k_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Nama Kompetisi</label>
              <input type="text" name="nama_lomba" id="k_nama" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kategori</label>
              <select name="id_kategori" id="k_kat" class="form-select" required>
                <?php foreach ($katList as $kt): ?>
                  <option value="<?= (int) $kt['id_kategori'] ?>"><?= e($kt['nama_kategori']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Mulai</label>
              <input type="date" name="tanggal_mulai" id="k_mulai" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Penyelenggara</label>
              <input type="text" name="penyelenggara" id="k_penyelenggara" class="form-control">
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

<!-- Modal Daftar Tim -->
<div class="modal fade" id="timModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Daftarkan Tim Kompetisi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_tim">
        <input type="hidden" name="tab" value="tim">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Kompetisi</label>
            <select name="id_kompetisi" class="form-select" required>
              <?php foreach ($kompetisiOptions as $ko): ?>
                <option value="<?= (int) $ko['id_kompetisi'] ?>"><?= e($ko['nama_lomba']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Nama Tim</label>
            <input type="text" name="nama_tim" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Ketua Tim (Mahasiswa)</label>
            <select name="nim_ketua" class="form-select" required>
              <?php foreach ($mahasiswaList as $m): ?>
                <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Dosen Pendamping</label>
            <select name="nidn_pendamping" class="form-select">
              <option value="">-- Opsional --</option>
              <?php foreach ($dosenList as $d): ?>
                <option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Daftarkan Tim</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Catat Hasil Kompetisi -->
<div class="modal fade" id="hasilKompModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Catat Prestasi Tim</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_hasil">
        <input type="hidden" name="tab" value="tim">
        <input type="hidden" name="id_tim" id="hk_id_tim" value="0">
        <div class="modal-body">
          <div class="fw-semibold mb-3" id="hk_nama_tim"></div>
          <div class="mb-3">
            <label class="form-label">Status Menang</label>
            <select name="status_menang" id="hk_status" class="form-select">
              <option value="1">Menang / Meraih Peringkat</option>
              <option value="0">Peserta / Finalis</option>
            </select>
          </div>
          <div>
            <label class="form-label">Peringkat</label>
            <input type="text" name="peringkat" id="hk_peringkat" class="form-control" placeholder="Contoh: Juara 1" required>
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
const kompetisiModal = new bootstrap.Modal(document.getElementById('kompetisiModal'));
const hasilKompModal = new bootstrap.Modal(document.getElementById('hasilKompModal'));

function openKompetisiModal(mode, row = null) {
  document.getElementById('kompModalTitle').textContent = mode === 'create' ? 'Tambah Kompetisi' : 'Edit Kompetisi';
  document.getElementById('k_id').value = row ? row.id_kompetisi : 0;
  if (row) {
    document.getElementById('k_nama').value = row.nama_lomba;
    document.getElementById('k_kat').value = row.id_kategori;
    document.getElementById('k_penyelenggara').value = row.penyelenggara || '';
    document.getElementById('k_mulai').value = row.tanggal_mulai || '';
  } else {
    document.getElementById('k_nama').value = '';
    document.getElementById('k_penyelenggara').value = '';
  }
  kompetisiModal.show();
}

function openHasilModal(idTim, namaTim, peringkat, statusMenang) {
  document.getElementById('hk_id_tim').value = idTim;
  document.getElementById('hk_nama_tim').textContent = namaTim;
  document.getElementById('hk_peringkat').value = peringkat || '';
  document.getElementById('hk_status').value = String(statusMenang || 0);
  hasilKompModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
