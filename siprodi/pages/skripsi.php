<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$tab = (string) ($_GET['tab'] ?? 'skripsi');
if (!in_array($tab, ['skripsi', 'bimbingan', 'booking'], true)) {
    $tab = 'skripsi';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetTab = (string) ($_POST['tab'] ?? $tab);

    try {
        if ($action === 'save_skripsi') {
            $id = (int) ($_POST['id'] ?? 0);
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $idTopik = (int) ($_POST['id_topik'] ?? 0);
            $judul = trim((string) ($_POST['judul'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'Diajukan');
            $targetSelesai = trim((string) ($_POST['target_selesai'] ?? '')) ?: null;
            $nidn1 = trim((string) ($_POST['nidn_p1'] ?? ''));

            if ($nim === '' || $idTopik <= 0 || $judul === '') {
                throw new RuntimeException('Mahasiswa, topik, dan judul skripsi wajib diisi.');
            }

            if ($id > 0) {
                $pdo->prepare("UPDATE skripsi SET nim = ?, id_topik = ?, judul = ?, status = ?, target_selesai = ? WHERE id_skripsi = ?")
                    ->execute([$nim, $idTopik, $judul, $status, $targetSelesai, $id]);
                if ($nidn1 !== '') {
                    $pdo->prepare("DELETE FROM dosen_pembimbing WHERE id_skripsi = ? AND jenis_pembimbing = 'Pembimbing 1'")->execute([$id]);
                    $pdo->prepare("INSERT INTO dosen_pembimbing (id_skripsi, nidn, jenis_pembimbing) VALUES (?, ?, 'Pembimbing 1')")->execute([$id, $nidn1]);
                }
                setFlash('success', 'Data skripsi berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO skripsi (nim, id_topik, judul, status, target_selesai) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$nim, $idTopik, $judul, $status, $targetSelesai]);
                $newId = (int) $pdo->lastInsertId();
                if ($nidn1 !== '') {
                    $pdo->prepare("INSERT INTO dosen_pembimbing (id_skripsi, nidn, jenis_pembimbing) VALUES (?, ?, 'Pembimbing 1')")->execute([$newId, $nidn1]);
                }
                setFlash('success', 'Pengajuan skripsi berhasil disimpan.');
            }
        } elseif ($action === 'delete_skripsi') {
            $pdo->prepare("DELETE FROM skripsi WHERE id_skripsi = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Data skripsi berhasil dihapus.');
        } elseif ($action === 'save_bimbingan') {
            $idSkripsi = (int) ($_POST['id_skripsi'] ?? 0);
            $tanggal = (string) ($_POST['tanggal'] ?? date('Y-m-d'));
            $progres = trim((string) ($_POST['progres'] ?? ''));
            $catatan = trim((string) ($_POST['catatan'] ?? ''));
            $revisiDesc = trim((string) ($_POST['deskripsi_revisi'] ?? ''));

            if ($idSkripsi <= 0 || $progres === '' || $catatan === '') {
                throw new RuntimeException('Skripsi, tahap progres, dan catatan bimbingan wajib diisi.');
            }
            $pdo->prepare("INSERT INTO bimbingan (id_skripsi, tanggal, progres, catatan) VALUES (?, ?, ?, ?)")
                ->execute([$idSkripsi, $tanggal, $progres, $catatan]);
            $bimbId = (int) $pdo->lastInsertId();

            if ($revisiDesc !== '') {
                $pdo->prepare("INSERT INTO revisi_skripsi (id_bimbingan, deskripsi_revisi, status_revisi) VALUES (?, ?, 'Belum')")
                    ->execute([$bimbId, $revisiDesc]);
            }
            setFlash('success', 'Catatan bimbingan berhasil ditambahkan.');
            $targetTab = 'bimbingan';
        } elseif ($action === 'update_revisi') {
            $idRev = (int) ($_POST['id_revisi'] ?? 0);
            $stRev = (string) ($_POST['status_revisi'] ?? 'Selesai');
            $pdo->prepare("UPDATE revisi_skripsi SET status_revisi = ? WHERE id_revisi = ?")->execute([$stRev, $idRev]);
            setFlash('success', 'Status revisi diperbarui.');
            $targetTab = 'bimbingan';
        } elseif ($action === 'delete_bimbingan') {
            $idB = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM revisi_skripsi WHERE id_bimbingan = ?")->execute([$idB]);
            $pdo->prepare("DELETE FROM bimbingan WHERE id_bimbingan = ?")->execute([$idB]);
            setFlash('success', 'Catatan bimbingan berhasil dihapus.');
            $targetTab = 'bimbingan';
        } elseif ($action === 'save_booking') {
            $idSkripsi = (int) ($_POST['id_skripsi'] ?? 0);
            $nidn = trim((string) ($_POST['nidn'] ?? ''));
            $waktu = str_replace('T', ' ', (string) ($_POST['waktu_booking'] ?? ''));
            if ($idSkripsi <= 0 || $nidn === '' || $waktu === '') {
                throw new RuntimeException('Lengkapi seluruh kolom booking jadwal bimbingan.');
            }
            $pdo->prepare("INSERT INTO booking_bimbingan (id_skripsi, nidn, waktu_booking, status_booking) VALUES (?, ?, ?, 'Menunggu')")
                ->execute([$idSkripsi, $nidn, $waktu]);
            setFlash('success', 'Permintaan booking jadwal bimbingan berhasil dikirim.');
            $targetTab = 'booking';
        } elseif ($action === 'status_booking') {
            $idBk = (int) ($_POST['id_booking'] ?? 0);
            $stBk = (string) ($_POST['status_booking'] ?? 'Disetujui');
            $pdo->prepare("UPDATE booking_bimbingan SET status_booking = ? WHERE id_booking = ?")->execute([$stBk, $idBk]);
            setFlash('success', "Status booking diubah menjadi {$stBk}.");
            $targetTab = 'booking';
        } elseif ($action === 'delete_booking') {
            $pdo->prepare("DELETE FROM booking_bimbingan WHERE id_booking = ?")->execute([(int) ($_POST['id'] ?? 0)]);
            setFlash('success', 'Booking jadwal bimbingan dihapus.');
            $targetTab = 'booking';
        }
    } catch (Throwable $ex) {
        setFlash('danger', 'Operasi gagal: ' . $ex->getMessage());
    }

    redirect('pages/skripsi.php?tab=' . urlencode($targetTab));
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$mahasiswaList = $pdo->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC")->fetchAll();
$dosenList = $pdo->query("SELECT nidn, nama FROM dosen ORDER BY nama ASC")->fetchAll();
$topikList = $pdo->query("SELECT id_topik, nama_topik FROM topik_skripsi ORDER BY nama_topik ASC")->fetchAll();
$skripsiOptions = $pdo->query("SELECT s.id_skripsi, s.judul, m.nama FROM skripsi s JOIN mahasiswa m ON s.nim = m.nim ORDER BY s.id_skripsi DESC")->fetchAll();

if ($tab === 'skripsi') {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(s.judul LIKE ? OR m.nama LIKE ? OR m.nim LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    if ($filterStatus !== '') {
        $where[] = "s.status = ?";
        $params[] = $filterStatus;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM skripsi s JOIN mahasiswa m ON s.nim = m.nim {$whereSql}",
        "SELECT s.*, m.nama AS nama_mahasiswa, t.nama_topik,
                (SELECT GROUP_CONCAT(CONCAT(d.nama, ' (', dp.jenis_pembimbing, ')') SEPARATOR ', ')
                 FROM dosen_pembimbing dp JOIN dosen d ON dp.nidn = d.nidn
                 WHERE dp.id_skripsi = s.id_skripsi) AS pembimbing,
                (SELECT dp.nidn FROM dosen_pembimbing dp WHERE dp.id_skripsi = s.id_skripsi AND dp.jenis_pembimbing = 'Pembimbing 1' LIMIT 1) AS nidn_p1,
                (SELECT b.progres FROM bimbingan b WHERE b.id_skripsi = s.id_skripsi ORDER BY b.tanggal DESC, b.id_bimbingan DESC LIMIT 1) AS progres_terakhir,
                (SELECT COUNT(*) FROM bimbingan b WHERE b.id_skripsi = s.id_skripsi) AS jumlah_bimbingan
         FROM skripsi s
         JOIN mahasiswa m ON s.nim = m.nim
         JOIN topik_skripsi t ON s.id_topik = t.id_topik
         {$whereSql}
         ORDER BY s.id_skripsi DESC",
        $params,
        $page,
        10
    );
} elseif ($tab === 'bimbingan') {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(m.nama LIKE ? OR s.judul LIKE ? OR b.catatan LIKE ? OR b.progres LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM bimbingan b JOIN skripsi s ON b.id_skripsi = s.id_skripsi JOIN mahasiswa m ON s.nim = m.nim {$whereSql}",
        "SELECT b.*, s.judul, m.nama AS nama_mahasiswa, m.nim,
                (SELECT d.nama FROM dosen_pembimbing dp JOIN dosen d ON dp.nidn = d.nidn WHERE dp.id_skripsi = s.id_skripsi LIMIT 1) AS nama_dosen,
                r.id_revisi, r.deskripsi_revisi, r.status_revisi
         FROM bimbingan b
         JOIN skripsi s ON b.id_skripsi = s.id_skripsi
         JOIN mahasiswa m ON s.nim = m.nim
         LEFT JOIN revisi_skripsi r ON b.id_bimbingan = r.id_bimbingan
         {$whereSql}
         ORDER BY b.tanggal DESC, b.id_bimbingan DESC",
        $params,
        $page,
        10
    );
} else {
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(m.nama LIKE ? OR s.judul LIKE ? OR d.nama LIKE ?)";
        array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    if ($filterStatus !== '') {
        $where[] = "bb.status_booking = ?";
        $params[] = $filterStatus;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $pagination = paginateQuery(
        $pdo,
        "SELECT COUNT(*) FROM booking_bimbingan bb JOIN skripsi s ON bb.id_skripsi = s.id_skripsi JOIN mahasiswa m ON s.nim = m.nim JOIN dosen d ON bb.nidn = d.nidn {$whereSql}",
        "SELECT bb.*, s.judul, m.nama AS nama_mahasiswa, m.nim, d.nama AS nama_dosen
         FROM booking_bimbingan bb
         JOIN skripsi s ON bb.id_skripsi = s.id_skripsi
         JOIN mahasiswa m ON s.nim = m.nim
         JOIN dosen d ON bb.nidn = d.nidn
         {$whereSql}
         ORDER BY bb.waktu_booking DESC",
        $params,
        $page,
        10
    );
}
$rows = $pagination['rows'];

$pageTitle = 'Bimbingan Skripsi';
$activePage = 'skripsi';
$breadcrumbs = [
    ['label' => 'Akademik', 'url' => null],
    ['label' => 'Bimbingan Skripsi', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Akademik / Bimbingan Skripsi</div>
    <h1 class="page-title">Monitoring &amp; Bimbingan Skripsi</h1>
    <p class="page-subtitle">Pengelolaan judul skripsi, penugasan dosen pembimbing, catatan progres bimbingan, revisi, dan booking jadwal.</p>
  </div>
  <div class="page-actions">
    <?php if ($tab === 'skripsi'): ?>
      <button type="button" class="btn btn-siprodi-primary" onclick="openSkripsiModal('create')">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Tambah Skripsi
      </button>
    <?php elseif ($tab === 'bimbingan'): ?>
      <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#bimbinganModal">
        <i data-lucide="plus" style="width:16px;height:16px;"></i> Catat Bimbingan
      </button>
    <?php else: ?>
      <button type="button" class="btn btn-siprodi-primary" data-bs-toggle="modal" data-bs-target="#bookingModal">
        <i data-lucide="calendar-plus" style="width:16px;height:16px;"></i> Booking Jadwal
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="siprodi-tabs">
  <a href="?tab=skripsi" class="siprodi-tab <?= $tab === 'skripsi' ? 'active' : '' ?>">Daftar Skripsi</a>
  <a href="?tab=bimbingan" class="siprodi-tab <?= $tab === 'bimbingan' ? 'active' : '' ?>">Riwayat Bimbingan &amp; Revisi</a>
  <a href="?tab=booking" class="siprodi-tab <?= $tab === 'booking' ? 'active' : '' ?>">Booking Jadwal Bimbingan</a>
</div>

<div class="enterprise-card">
  <form method="get" class="module-toolbar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="toolbar-filters">
      <div class="toolbar-search">
        <i data-lucide="search" class="toolbar-search-icon" style="width:15px;height:15px;"></i>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari mahasiswa, judul, atau catatan...">
      </div>
      <?php if ($tab === 'skripsi'): ?>
        <select name="status" class="form-select" style="width:auto;min-width:150px;">
          <option value="">Semua Status</option>
          <?php foreach (['Diajukan','Berjalan','Revisi','Selesai'] as $st): ?>
            <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($tab === 'booking'): ?>
        <select name="status" class="form-select" style="width:auto;min-width:150px;">
          <option value="">Semua Status</option>
          <?php foreach (['Menunggu','Disetujui','Ditolak','Selesai'] as $st): ?>
            <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <button type="submit" class="btn btn-siprodi-outline">Filter</button>
      <?php if ($q !== '' || $filterStatus !== ''): ?>
        <a href="?tab=<?= e($tab) ?>" class="btn btn-siprodi-outline">Reset</a>
      <?php endif; ?>
    </div>
    <div class="text-secondary" style="font-size:12.5px;"><strong class="tabular-nums"><?= $pagination['total'] ?></strong> entri</div>
  </form>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="book-open-check" style="width:22px;height:22px;"></i></div>
      <div class="empty-state-title">Belum Ada Data</div>
      <div class="empty-state-desc">Tidak ditemukan catatan pada tab ini untuk filter yang dipilih.</div>
    </div>
  <?php elseif ($tab === 'skripsi'): ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Mahasiswa</th>
            <th>Judul &amp; Topik</th>
            <th>Pembimbing</th>
            <th>Progres</th>
            <th>Status</th>
            <th>Target Selesai</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
            $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
            <tr>
              <td><?= userAvatar($r['nama_mahasiswa'], 'NIM ' . $r['nim']) ?></td>
              <td style="max-width:310px;">
                <div class="fw-medium" style="line-height:1.4;"><?= e($r['judul']) ?></div>
                <div class="cell-secondary"><?= e($r['nama_topik']) ?></div>
              </td>
              <td style="max-width:210px;">
                <div style="font-size:12.5px;"><?= e($r['pembimbing'] ?: 'Belum ditetapkan') ?></div>
              </td>
              <td>
                <div class="fw-semibold" style="font-size:12.5px;"><?= e($r['progres_terakhir'] ?: '-') ?></div>
                <div class="cell-secondary"><?= (int) $r['jumlah_bimbingan'] ?>x bimbingan</div>
              </td>
              <td><?= statusBadge($r['status']) ?></td>
              <td class="tabular-nums"><?= formatTanggal($r['target_selesai']) ?></td>
              <td class="text-end">
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-menu-trigger" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Menu Aksi">
                    <i data-lucide="more-vertical" style="width:15px;height:15px;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick='openSkripsiModal("update", <?= $jsonRow ?>)'>
                        <i data-lucide="pencil" style="width:14px;height:14px;"></i> Edit Skripsi
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger"
                              data-confirm-delete data-action="delete_skripsi" data-id="<?= (int) $r['id_skripsi'] ?>" data-label="<?= e($r['judul']) ?>">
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
  <?php elseif ($tab === 'bimbingan'): ?>
    <div class="table-responsive-siprodi">
      <table class="siprodi-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Mahasiswa &amp; Skripsi</th>
            <th>Pembimbing</th>
            <th>Tahap Progres</th>
            <th>Catatan &amp; Revisi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="tabular-nums"><?= formatTanggal($r['tanggal']) ?></td>
              <td><?= userAvatar($r['nama_mahasiswa'], mb_strimwidth($r['judul'], 0, 42, '...')) ?></td>
              <td><?= e($r['nama_dosen'] ?: '-') ?></td>
              <td><span class="siprodi-badge badge-info"><?= e($r['progres'] ?: '-') ?></span></td>
              <td style="max-width:300px;">
                <div style="font-size:13px;"><?= e($r['catatan']) ?></div>
                <?php if (!empty($r['deskripsi_revisi'])): ?>
                  <div class="mt-1 p-2 rounded border bg-light d-flex align-items-center justify-content-between gap-2" style="font-size:12px;">
                    <span><strong>Revisi:</strong> <?= e($r['deskripsi_revisi']) ?></span>
                    <?= statusBadge($r['status_revisi']) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="row-actions">
                  <?php if (!empty($r['id_revisi']) && $r['status_revisi'] !== 'Selesai'): ?>
                    <form method="post" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update_revisi">
                      <input type="hidden" name="id_revisi" value="<?= (int) $r['id_revisi'] ?>">
                      <input type="hidden" name="status_revisi" value="Selesai">
                      <button type="submit" class="btn-icon-action text-success" title="Tandai Revisi Selesai">
                        <i data-lucide="check-circle-2" style="width:15px;height:15px;"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                  <button type="button" class="btn-icon-action danger" title="Hapus"
                          data-confirm-delete data-action="delete_bimbingan" data-id="<?= (int) $r['id_bimbingan'] ?>" data-label="catatan bimbingan ini">
                    <i data-lucide="trash-2" style="width:15px;height:15px;"></i>
                  </button>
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
            <th>Waktu Jadwal</th>
            <th>Mahasiswa</th>
            <th>Judul Skripsi</th>
            <th>Dosen Pembimbing</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="tabular-nums fw-semibold"><?= formatTanggal($r['waktu_booking'], true) ?></td>
              <td><?= userAvatar($r['nama_mahasiswa'], 'NIM ' . $r['nim']) ?></td>
              <td style="max-width:260px;"><?= e($r['judul']) ?></td>
              <td><?= e($r['nama_dosen']) ?></td>
              <td><?= statusBadge($r['status_booking']) ?></td>
              <td class="text-end">
                <div class="row-actions">
                  <?php if ($r['status_booking'] === 'Menunggu'): ?>
                    <form method="post" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="status_booking">
                      <input type="hidden" name="id_booking" value="<?= (int) $r['id_booking'] ?>">
                      <input type="hidden" name="status_booking" value="Disetujui">
                      <button type="submit" class="btn-icon-action text-success" title="Setujui">
                        <i data-lucide="check" style="width:15px;height:15px;"></i>
                      </button>
                    </form>
                    <form method="post" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="status_booking">
                      <input type="hidden" name="id_booking" value="<?= (int) $r['id_booking'] ?>">
                      <input type="hidden" name="status_booking" value="Ditolak">
                      <button type="submit" class="btn-icon-action text-danger" title="Tolak">
                        <i data-lucide="x" style="width:15px;height:15px;"></i>
                      </button>
                    </form>
                  <?php elseif ($r['status_booking'] === 'Disetujui'): ?>
                    <form method="post" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="status_booking">
                      <input type="hidden" name="id_booking" value="<?= (int) $r['id_booking'] ?>">
                      <input type="hidden" name="status_booking" value="Selesai">
                      <button type="submit" class="btn-icon-action text-primary" title="Tandai Selesai">
                        <i data-lucide="check-check" style="width:15px;height:15px;"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                  <button type="button" class="btn-icon-action danger" title="Hapus"
                          data-confirm-delete data-action="delete_booking" data-id="<?= (int) $r['id_booking'] ?>" data-label="booking bimbingan ini">
                    <i data-lucide="trash-2" style="width:15px;height:15px;"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?= renderPagination($pagination, ['tab' => $tab, 'q' => $q, 'status' => $filterStatus]) ?>
</div>

<!-- Modal Tambah/Edit Skripsi -->
<div class="modal fade" id="skripsiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="skripsiModalTitle">Tambah Pengajuan Skripsi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_skripsi">
        <input type="hidden" name="tab" value="skripsi">
        <input type="hidden" name="id" id="sk_id" value="0">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Mahasiswa</label>
              <select name="nim" id="sk_nim" class="form-select" required>
                <?php foreach ($mahasiswaList as $m): ?>
                  <option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' — ' . $m['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Topik Skripsi</label>
              <select name="id_topik" id="sk_topik" class="form-select" required>
                <?php foreach ($topikList as $t): ?>
                  <option value="<?= (int) $t['id_topik'] ?>"><?= e($t['nama_topik']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Judul Skripsi</label>
              <textarea name="judul" id="sk_judul" class="form-control" rows="2" required></textarea>
            </div>
            <div class="col-md-5">
              <label class="form-label">Dosen Pembimbing Utama</label>
              <select name="nidn_p1" id="sk_p1" class="form-select">
                <option value="">-- Pilih Pembimbing --</option>
                <?php foreach ($dosenList as $d): ?>
                  <option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" id="sk_status" class="form-select">
                <?php foreach (['Diajukan','Berjalan','Revisi','Selesai'] as $st): ?>
                  <option value="<?= $st ?>"><?= $st ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Target Selesai</label>
              <input type="date" name="target_selesai" id="sk_target" class="form-control" value="<?= date('Y-m-d', strtotime('+6 months')) ?>">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Skripsi</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Catat Bimbingan -->
<div class="modal fade" id="bimbinganModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Catat Sesi Bimbingan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_bimbingan">
        <input type="hidden" name="tab" value="bimbingan">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Mahasiswa &amp; Skripsi</label>
            <select name="id_skripsi" class="form-select" required>
              <?php foreach ($skripsiOptions as $so): ?>
                <option value="<?= (int) $so['id_skripsi'] ?>"><?= e($so['nama'] . ' — ' . mb_strimwidth($so['judul'], 0, 50, '...')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Tanggal</label>
              <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tahap Progres</label>
              <input type="text" name="progres" class="form-control" placeholder="Contoh: Bab I / Proposal / Pengujian" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Catatan Bimbingan</label>
            <textarea name="catatan" class="form-control" rows="3" required></textarea>
          </div>
          <div>
            <label class="form-label">Butir Revisi (Opsional)</label>
            <textarea name="deskripsi_revisi" class="form-control" rows="2" placeholder="Isi jika ada revisi khusus..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Simpan Catatan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Booking Jadwal -->
<div class="modal fade" id="bookingModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Booking Jadwal Bimbingan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_booking">
        <input type="hidden" name="tab" value="booking">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Skripsi Mahasiswa</label>
            <select name="id_skripsi" class="form-select" required>
              <?php foreach ($skripsiOptions as $so): ?>
                <option value="<?= (int) $so['id_skripsi'] ?>"><?= e($so['nama'] . ' — ' . mb_strimwidth($so['judul'], 0, 50, '...')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Dosen Pembimbing</label>
            <select name="nidn" class="form-select" required>
              <?php foreach ($dosenList as $d): ?>
                <option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Tanggal &amp; Jam Bimbingan</label>
            <input type="datetime-local" name="waktu_booking" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-primary">Ajukan Jadwal</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
const skripsiModal = new bootstrap.Modal(document.getElementById('skripsiModal'));
function openSkripsiModal(mode, row = null) {
  document.getElementById('skripsiModalTitle').textContent = mode === 'create' ? 'Tambah Pengajuan Skripsi' : 'Edit Data Skripsi';
  document.getElementById('sk_id').value = row ? row.id_skripsi : 0;
  if (row) {
    document.getElementById('sk_nim').value = row.nim;
    document.getElementById('sk_topik').value = row.id_topik;
    document.getElementById('sk_judul').value = row.judul;
    document.getElementById('sk_p1').value = row.nidn_p1 || '';
    document.getElementById('sk_status').value = row.status;
    document.getElementById('sk_target').value = row.target_selesai || '';
  } else {
    document.getElementById('sk_judul').value = '';
    document.getElementById('sk_status').value = 'Diajukan';
  }
  skripsiModal.show();
}
</script>
HTML;

require_once __DIR__ . '/../includes/footer.php';
?>
