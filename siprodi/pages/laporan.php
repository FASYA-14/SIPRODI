<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireStaff();

// Laporan 1: Jumlah Mahasiswa, Dosen, Skripsi & Lama Studi per Program Studi (JOIN + COUNT + AVG)
$laporanProdi = $pdo->query("
    SELECT p.id_prodi, p.nama_prodi, p.jenjang,
           COUNT(DISTINCT m.nim) AS total_mahasiswa,
           COUNT(DISTINCT d.nidn) AS total_dosen,
           COUNT(DISTINCT s.id_skripsi) AS total_skripsi,
           ROUND(AVG(dk.lama_studi), 2) AS rata_lama_studi
    FROM prodi p
    LEFT JOIN mahasiswa m ON p.id_prodi = m.id_prodi
    LEFT JOIN dosen d ON p.id_prodi = d.id_prodi
    LEFT JOIN skripsi s ON m.nim = s.nim
    LEFT JOIN data_kelulusan dk ON m.nim = dk.nim
    GROUP BY p.id_prodi, p.nama_prodi, p.jenjang
    ORDER BY total_mahasiswa DESC
")->fetchAll();

// Laporan 2: Rekap Bimbingan per Skripsi (JOIN + COUNT)
$laporanSkripsi = $pdo->query("
    SELECT s.id_skripsi, s.judul, m.nama AS mahasiswa, s.status,
           COUNT(b.id_bimbingan) AS jumlah_bimbingan
    FROM skripsi s
    JOIN mahasiswa m ON s.nim = m.nim
    LEFT JOIN bimbingan b ON s.id_skripsi = b.id_skripsi
    GROUP BY s.id_skripsi, s.judul, m.nama, s.status
    ORDER BY jumlah_bimbingan DESC, s.id_skripsi ASC
    LIMIT 12
")->fetchAll();

// Laporan 3: Beban Bimbingan, Validasi & Penelitian Dosen (JOIN + COUNT)
$laporanDosen = $pdo->query("
    SELECT d.nidn, d.nama, p.nama_prodi,
           COUNT(DISTINCT dp.id_skripsi) AS jumlah_bimbingan_skripsi,
           COUNT(DISTINCT pv.id_penugasan) AS jumlah_tugas_validator,
           COUNT(DISTINCT pd.id_penelitian) AS jumlah_penelitian
    FROM dosen d
    JOIN prodi p ON d.id_prodi = p.id_prodi
    LEFT JOIN dosen_pembimbing dp ON d.nidn = dp.nidn
    LEFT JOIN penugasan_validator pv ON d.nidn = pv.nidn
    LEFT JOIN penelitian_dosen pd ON d.nidn = pd.nidn
    GROUP BY d.nidn, d.nama, p.nama_prodi
    ORDER BY jumlah_bimbingan_skripsi DESC, d.nama ASC
")->fetchAll();

// Laporan 4: Rekap Peminjaman Barang (JOIN + SUM + COUNT)
$laporanInventaris = $pdo->query("
    SELECT i.kode_barang, i.nama_barang, kb.nama_kategori, i.kondisi,
           COALESCE(SUM(d.jumlah_pinjam), 0) AS total_dipinjam,
           COUNT(DISTINCT lk.id_laporan) AS total_kerusakan
    FROM inventaris i
    JOIN kategori_barang kb ON i.id_kategori = kb.id_kategori
    LEFT JOIN detail_peminjaman d ON i.id_barang = d.id_barang
    LEFT JOIN laporan_kerusakan lk ON i.id_barang = lk.id_barang
    GROUP BY i.id_barang, i.kode_barang, i.nama_barang, kb.nama_kategori, i.kondisi
    ORDER BY total_dipinjam DESC, i.nama_barang ASC
")->fetchAll();

// Export CSV handler
if (isset($_GET['export'])) {
    $type = (string) $_GET['export'];
    $datasets = [
        'prodi' => ['laporan_akademik_prodi.csv', $laporanProdi],
        'skripsi' => ['laporan_rekap_bimbingan_skripsi.csv', $laporanSkripsi],
        'dosen' => ['laporan_kinerja_dosen.csv', $laporanDosen],
        'inventaris' => ['laporan_peminjaman_inventaris.csv', $laporanInventaris],
    ];
    if (isset($datasets[$type])) {
        [$filename, $data] = $datasets[$type];
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        if (!empty($data)) {
            fputcsv($out, array_keys($data[0]));
            foreach ($data as $row) {
                fputcsv($out, $row);
            }
        }
        fclose($out);
        exit;
    }
}

$pageTitle = 'Laporan Terintegrasi';
$activePage = 'laporan';
$breadcrumbs = [
    ['label' => 'Tata Kelola', 'url' => null],
    ['label' => 'Laporan', 'url' => null],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <div class="page-breadcrumb-inline">Tata Kelola / Laporan Analitik</div>
    <h1 class="page-title">Laporan Akademik &amp; Operasional</h1>
    <p class="page-subtitle">Agregasi lintas entitas berbasis JOIN dan fungsi agregat SQL (COUNT, SUM, AVG) dengan ekspor CSV &amp; cetak.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-siprodi-outline" onclick="window.print()">
      <i data-lucide="printer" style="width:16px;height:16px;"></i> Cetak Laporan
    </button>
  </div>
</div>

<!-- Laporan 1: Akademik Prodi -->
<div class="enterprise-card mb-4">
  <div class="enterprise-card-header">
    <div>
      <h2 class="enterprise-card-title">1. Rekapitulasi Akademik per Program Studi</h2>
      <p class="enterprise-card-subtitle">Agregasi jumlah mahasiswa, dosen, skripsi, dan rata-rata masa studi lulusan</p>
    </div>
    <a href="?export=prodi" class="btn btn-siprodi-outline btn-sm">
      <i data-lucide="download" style="width:14px;height:14px;"></i> Ekspor CSV
    </a>
  </div>
  <div class="table-responsive-siprodi">
    <table class="siprodi-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Program Studi</th>
          <th class="text-end">Mahasiswa</th>
          <th class="text-end">Dosen</th>
          <th class="text-end">Skripsi</th>
          <th class="text-end">Rata-rata Lama Studi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($laporanProdi as $r): ?>
          <tr>
            <td class="tabular-nums text-secondary">#<?= (int) $r['id_prodi'] ?></td>
            <td class="cell-primary"><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
            <td class="text-end tabular-nums fw-semibold"><?= (int) $r['total_mahasiswa'] ?></td>
            <td class="text-end tabular-nums"><?= (int) $r['total_dosen'] ?></td>
            <td class="text-end tabular-nums"><?= (int) $r['total_skripsi'] ?></td>
            <td class="text-end tabular-nums"><?= $r['rata_lama_studi'] ? number_format((float) $r['rata_lama_studi'], 2) . ' th' : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Laporan 2: Kinerja Dosen -->
<div class="enterprise-card mb-4">
  <div class="enterprise-card-header">
    <div>
      <h2 class="enterprise-card-title">2. Beban Bimbingan, Validasi &amp; Penelitian Dosen</h2>
      <p class="enterprise-card-subtitle">Ringkasan kontribusi pembimbingan skripsi, penugasan validator, dan penelitian dosen</p>
    </div>
    <a href="?export=dosen" class="btn btn-siprodi-outline btn-sm">
      <i data-lucide="download" style="width:14px;height:14px;"></i> Ekspor CSV
    </a>
  </div>
  <div class="table-responsive-siprodi">
    <table class="siprodi-table">
      <thead>
        <tr>
          <th>NIDN</th>
          <th>Nama Dosen</th>
          <th>Program Studi</th>
          <th class="text-end">Bimbingan Skripsi</th>
          <th class="text-end">Validator</th>
          <th class="text-end">Penelitian</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($laporanDosen as $r): ?>
          <tr>
            <td class="tabular-nums"><?= e($r['nidn']) ?></td>
            <td class="cell-primary"><?= e($r['nama']) ?></td>
            <td><?= e($r['nama_prodi']) ?></td>
            <td class="text-end tabular-nums fw-semibold"><?= (int) $r['jumlah_bimbingan_skripsi'] ?></td>
            <td class="text-end tabular-nums"><?= (int) $r['jumlah_tugas_validator'] ?></td>
            <td class="text-end tabular-nums"><?= (int) $r['jumlah_penelitian'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Laporan 3 & 4 -->
<div class="row g-4">
  <div class="col-lg-6">
    <div class="enterprise-card h-100">
      <div class="enterprise-card-header">
        <div>
          <h2 class="enterprise-card-title">3. Rekap Bimbingan per Skripsi</h2>
          <p class="enterprise-card-subtitle">Frekuensi sesi bimbingan mahasiswa</p>
        </div>
        <a href="?export=skripsi" class="btn btn-siprodi-outline btn-sm">CSV</a>
      </div>
      <div class="table-responsive-siprodi">
        <table class="siprodi-table">
          <thead>
            <tr>
              <th>Mahasiswa &amp; Judul</th>
              <th>Status</th>
              <th class="text-end">Bimbingan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($laporanSkripsi as $r): ?>
              <tr>
                <td style="max-width:260px;">
                  <div class="cell-primary"><?= e($r['mahasiswa']) ?></div>
                  <div class="cell-secondary text-truncate" title="<?= e($r['judul']) ?>"><?= e($r['judul']) ?></div>
                </td>
                <td><?= statusBadge($r['status']) ?></td>
                <td class="text-end tabular-nums fw-semibold"><?= (int) $r['jumlah_bimbingan'] ?>x</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="enterprise-card h-100">
      <div class="enterprise-card-header">
        <div>
          <h2 class="enterprise-card-title">4. Rekap Peminjaman &amp; Kondisi Barang</h2>
          <p class="enterprise-card-subtitle">Total unit dipinjam dan riwayat kerusakan</p>
        </div>
        <a href="?export=inventaris" class="btn btn-siprodi-outline btn-sm">CSV</a>
      </div>
      <div class="table-responsive-siprodi">
        <table class="siprodi-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th>Kondisi</th>
              <th class="text-end">Dipinjam</th>
              <th class="text-end">Kerusakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($laporanInventaris as $r): ?>
              <tr>
                <td>
                  <div class="cell-primary"><?= e($r['nama_barang']) ?></div>
                  <div class="cell-secondary"><?= e($r['kode_barang']) ?> · <?= e($r['nama_kategori']) ?></div>
                </td>
                <td><?= statusBadge($r['kondisi']) ?></td>
                <td class="text-end tabular-nums fw-semibold"><?= (int) $r['total_dipinjam'] ?></td>
                <td class="text-end tabular-nums text-danger"><?= (int) $r['total_kerusakan'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
