import { Router } from 'express';
import { store, nextId } from '../data/store.js';
import { currentUser, isEditorUser, requireAdmin, requireEditor, requireLogin, requireStaff } from '../middleware/auth.js';
import { paginateArray, resolveMahasiswaInput, setFlash, todaySql, verifyCsrfMiddleware } from '../utils/helpers.js';

export const sarprasRouter = Router();

// ==================== INVENTARIS & KERUSAKAN ====================
sarprasRouter.get(['/pages/inventaris', '/pages/inventaris.php'], requireLogin, (req, res) => {
  const rawTab = String(req.query.tab || 'barang');
  const tab = ['barang', 'kerusakan'].includes(rawTab) ? rawTab : 'barang';
  const q = String(req.query.q || '').trim();
  const filterKondisi = String(req.query.kondisi || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  const katList = [...store.kategori_barang].sort((a, b) => a.nama_kategori.localeCompare(b.nama_kategori));
  const barangOptions = [...store.inventaris].sort((a, b) => a.nama_barang.localeCompare(b.nama_barang));
  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));

  let rows: Array<Record<string, unknown>> = [];
  if (tab === 'barang') {
    let items = store.inventaris.map((i) => {
      const kb = store.kategori_barang.find((k) => k.id_kategori === i.id_kategori);
      const totalDipinjam = store.detail_peminjaman
        .filter((d) => d.id_barang === i.id_barang)
        .reduce((acc, d) => acc + d.jumlah_pinjam, 0);
      return {
        ...i,
        nama_kategori: kb?.nama_kategori || '-',
        total_dipinjam: totalDipinjam,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter((r) => r.nama_barang.toLowerCase().includes(ql) || r.kode_barang.toLowerCase().includes(ql));
    }
    if (filterKondisi !== '') items = items.filter((r) => r.kondisi === filterKondisi);
    items.sort((a, b) => b.id_barang - a.id_barang);
    rows = items;
  } else {
    let items = store.laporan_kerusakan.map((lk) => {
      const i = store.inventaris.find((b) => b.id_barang === lk.id_barang);
      const m = store.mahasiswa.find((x) => x.nim === lk.nim);
      const latestPb = [...store.perbaikan]
        .filter((p) => p.id_laporan === lk.id_laporan)
        .sort((a, b) => b.id_perbaikan - a.id_perbaikan)[0];
      return {
        ...lk,
        nama_barang: i?.nama_barang || '-',
        kode_barang: i?.kode_barang || '-',
        pelapor: lk.nama_pelapor || m?.nama || lk.nim,
        tindakan_terakhir: latestPb?.tindakan || null,
        tanggal_perbaikan: latestPb?.tanggal_perbaikan || null,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (r) =>
          r.nama_barang.toLowerCase().includes(ql) ||
          r.deskripsi.toLowerCase().includes(ql) ||
          r.pelapor.toLowerCase().includes(ql)
      );
    }
    items.sort((a, b) => b.tanggal_laporan.localeCompare(a.tanggal_laporan) || b.id_laporan - a.id_laporan);
    rows = items;
  }

  const pagination = paginateArray(rows, page, 10);

  res.render('pages/inventaris', {
    pageTitle: 'Inventaris & Pemeliharaan',
    activePage: 'inventaris',
    breadcrumbs: [
      { label: 'Sarana & Prasarana', url: null },
      { label: 'Inventaris', url: null },
    ],
    tab,
    q,
    filterKondisi,
    katList,
    barangOptions,
    mahasiswaList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

sarprasRouter.post(['/pages/inventaris', '/pages/inventaris.php'], requireLogin, verifyCsrfMiddleware, (req, res) => {
  const user = currentUser(req)!;
  const canEdit = isEditorUser(req);
  const action = String(req.body.action || '');
  let targetTab = String(req.body.tab || req.query.tab || 'barang');

  try {
    if (action === 'save_barang') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mengelola data barang inventaris.');
      const id = Number(req.body.id || 0);
      const idKat = Number(req.body.id_kategori || 0);
      const kode = String(req.body.kode_barang || '').trim();
      const nama = String(req.body.nama_barang || '').trim();
      const kondisi = String(req.body.kondisi || 'Baik') as 'Baik' | 'Perlu Perbaikan' | 'Rusak';
      if (!kode || !nama || idKat <= 0) throw new Error('Kode barang, nama barang, dan kategori wajib diisi.');
      if (id > 0) {
        const b = store.inventaris.find((x) => x.id_barang === id);
        if (b) {
          b.id_kategori = idKat;
          b.kode_barang = kode;
          b.nama_barang = nama;
          b.kondisi = kondisi;
        }
        setFlash(req, 'success', 'Data inventaris berhasil diperbarui.');
      } else {
        store.inventaris.push({ id_barang: nextId('inventaris'), id_kategori: idKat, kode_barang: kode, nama_barang: nama, kondisi });
        setFlash(req, 'success', 'Barang inventaris baru berhasil ditambahkan.');
      }
    } else if (action === 'delete_barang') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus data inventaris.');
      const id = Number(req.body.id || 0);
      const idx = store.inventaris.findIndex((x) => x.id_barang === id);
      if (idx >= 0) store.inventaris.splice(idx, 1);
      setFlash(req, 'success', 'Barang inventaris berhasil dihapus.');
    } else if (action === 'save_kerusakan') {
      const idBarang = Number(req.body.id_barang || 0);
      const resolved = resolveMahasiswaInput({
        nim: req.body.nim,
        nama: req.body.nama_pelapor,
        defaultNama: !canEdit ? user.nama_lengkap : undefined,
        defaultEmail: !canEdit ? user.email : null,
      });
      const deskripsi = String(req.body.deskripsi || '').trim();
      const tgl = String(req.body.tanggal_laporan || todaySql());
      if (idBarang <= 0 || !resolved.nama || !deskripsi) throw new Error('Barang, nama pelapor, dan deskripsi kerusakan wajib diisi.');
      store.laporan_kerusakan.push({
        id_laporan: nextId('laporan_kerusakan'),
        id_barang: idBarang,
        nim: resolved.nim || '-',
        nama_pelapor: resolved.nama,
        deskripsi,
        tanggal_laporan: tgl,
      });
      const b = store.inventaris.find((x) => x.id_barang === idBarang);
      if (b && b.kondisi === 'Baik') b.kondisi = 'Perlu Perbaikan';
      setFlash(req, 'success', 'Laporan kerusakan sarana berhasil dikirim.');
      targetTab = 'kerusakan';
    } else if (action === 'save_perbaikan') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mencatat tindakan perbaikan.');
      const idLaporan = Number(req.body.id_laporan || 0);
      const idBarang = Number(req.body.id_barang || 0);
      const tindakan = String(req.body.tindakan || '').trim();
      const tgl = String(req.body.tanggal_perbaikan || todaySql());
      const kondisiAkhir = String(req.body.kondisi_akhir || 'Baik') as 'Baik' | 'Perlu Perbaikan' | 'Rusak';
      if (idLaporan <= 0 || !tindakan) throw new Error('Tindakan perbaikan wajib diisi.');
      store.perbaikan.push({ id_perbaikan: nextId('perbaikan'), id_laporan: idLaporan, tindakan, tanggal_perbaikan: tgl });
      const b = store.inventaris.find((x) => x.id_barang === idBarang);
      if (b) b.kondisi = kondisiAkhir;
      setFlash(req, 'success', 'Tindakan perbaikan berhasil dicatat.');
      targetTab = 'kerusakan';
    } else if (action === 'delete_kerusakan') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus laporan kerusakan.');
      const idLap = Number(req.body.id || 0);
      for (let i = store.perbaikan.length - 1; i >= 0; i--) {
        if (store.perbaikan[i].id_laporan === idLap) store.perbaikan.splice(i, 1);
      }
      const idx = store.laporan_kerusakan.findIndex((l) => l.id_laporan === idLap);
      if (idx >= 0) store.laporan_kerusakan.splice(idx, 1);
      setFlash(req, 'success', 'Laporan kerusakan dihapus.');
      targetTab = 'kerusakan';
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }

  return req.session.save(() => res.redirect(`/pages/inventaris.php?tab=${encodeURIComponent(targetTab)}`));
});

// ==================== PEMINJAMAN SARANA ====================
sarprasRouter.get(['/pages/peminjaman', '/pages/peminjaman.php'], requireLogin, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterStatus = String(req.query.status || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));
  const barangList = [...store.inventaris].sort((a, b) => a.nama_barang.localeCompare(b.nama_barang));

  let items = store.peminjaman.map((p) => {
    const m = store.mahasiswa.find((x) => x.nim === p.nim);
    const daftarBarang = store.detail_peminjaman
      .filter((d) => d.id_peminjaman === p.id_peminjaman)
      .map((d) => {
        const b = store.inventaris.find((i) => i.id_barang === d.id_barang);
        return `${b?.nama_barang || 'Barang'} (${d.jumlah_pinjam})`;
      })
      .join(', ');
    const pg = store.pengembalian.find((k) => k.id_peminjaman === p.id_peminjaman);
    return {
      ...p,
      nama_mahasiswa: p.nama_peminjam || m?.nama || p.nim,
      daftar_barang: daftarBarang || null,
      tanggal_kembali: pg?.tanggal_kembali || null,
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter((r) => r.nama_mahasiswa.toLowerCase().includes(ql) || r.nim.toLowerCase().includes(ql));
  }
  if (filterStatus !== '') items = items.filter((r) => r.status_peminjaman === filterStatus);

  items.sort((a, b) => b.tanggal_pinjam.localeCompare(a.tanggal_pinjam) || b.id_peminjaman - a.id_peminjaman);
  const pagination = paginateArray(items, page, 10);

  res.render('pages/peminjaman', {
    pageTitle: 'Peminjaman Sarana',
    activePage: 'peminjaman',
    breadcrumbs: [
      { label: 'Sarana & Prasarana', url: null },
      { label: 'Peminjaman', url: null },
    ],
    q,
    filterStatus,
    mahasiswaList,
    barangList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

sarprasRouter.post(['/pages/peminjaman', '/pages/peminjaman.php'], requireLogin, verifyCsrfMiddleware, (req, res) => {
  const user = currentUser(req)!;
  const canEdit = isEditorUser(req);
  const action = String(req.body.action || '');
  try {
    if (action === 'create_peminjaman') {
      const resolved = resolveMahasiswaInput({
        nim: req.body.nim,
        nama: req.body.nama_peminjam,
        defaultNama: !canEdit ? user.nama_lengkap : undefined,
        defaultEmail: !canEdit ? user.email : null,
      });
      const tglPinjam = String(req.body.tanggal_pinjam || todaySql());
      const status = (canEdit ? String(req.body.status_peminjaman || 'Diajukan') : 'Diajukan') as
        | 'Diajukan'
        | 'Disetujui'
        | 'Ditolak'
        | 'Dikembalikan';
      const idBarang = Number(req.body.id_barang || 0);
      const jumlah = Math.max(1, Number(req.body.jumlah_pinjam || 1));
      if (!resolved.nama || idBarang <= 0) throw new Error('Nama peminjam dan barang wajib diisi.');
      const idPinjam = nextId('peminjaman');
      store.peminjaman.push({
        id_peminjaman: idPinjam,
        nim: resolved.nim || '-',
        nama_peminjam: resolved.nama,
        tanggal_pinjam: tglPinjam,
        status_peminjaman: status,
      });
      store.detail_peminjaman.push({ id_detail: nextId('detail_peminjaman'), id_peminjaman: idPinjam, id_barang: idBarang, jumlah_pinjam: jumlah });
      setFlash(req, 'success', 'Peminjaman sarana berhasil dicatat.');
    } else if (action === 'ubah_status') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat memproses status peminjaman.');
      const idPinjam = Number(req.body.id_peminjaman || 0);
      const statusBaru = String(req.body.status_peminjaman || 'Disetujui') as 'Diajukan' | 'Disetujui' | 'Ditolak' | 'Dikembalikan';
      const p = store.peminjaman.find((x) => x.id_peminjaman === idPinjam);
      if (p) p.status_peminjaman = statusBaru;
      setFlash(req, 'success', `Status peminjaman diperbarui menjadi ${statusBaru}.`);
    } else if (action === 'kembalikan') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mencatat pengembalian sarana.');
      const idPinjam = Number(req.body.id_peminjaman || 0);
      const tglKembali = String(req.body.tanggal_kembali || todaySql());
      store.pengembalian.push({ id_pengembalian: nextId('pengembalian'), id_peminjaman: idPinjam, tanggal_kembali: tglKembali });
      const p = store.peminjaman.find((x) => x.id_peminjaman === idPinjam);
      if (p) p.status_peminjaman = 'Dikembalikan';
      setFlash(req, 'success', 'Pengembalian sarana berhasil dicatat.');
    } else if (action === 'delete') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus data peminjaman.');
      const idPinjam = Number(req.body.id || 0);
      for (let i = store.pengembalian.length - 1; i >= 0; i--) {
        if (store.pengembalian[i].id_peminjaman === idPinjam) store.pengembalian.splice(i, 1);
      }
      for (let i = store.detail_peminjaman.length - 1; i >= 0; i--) {
        if (store.detail_peminjaman[i].id_peminjaman === idPinjam) store.detail_peminjaman.splice(i, 1);
      }
      const idx = store.peminjaman.findIndex((p) => p.id_peminjaman === idPinjam);
      if (idx >= 0) store.peminjaman.splice(idx, 1);
      setFlash(req, 'success', 'Data peminjaman dihapus.');
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/peminjaman.php'));
});

// ==================== AKREDITASI ====================
sarprasRouter.get(['/pages/akreditasi', '/pages/akreditasi.php'], requireAdmin, (req, res) => {
  const rawTab = String(req.query.tab || 'periode');
  const tab = ['periode', 'bukti'].includes(rawTab) ? rawTab : 'periode';
  const q = String(req.query.q || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));
  const periodeOptions = [...store.periode_akreditasi].sort((a, b) => b.id_periode - a.id_periode);
  const kriteriaOptions = [...store.kriteria_akreditasi].sort((a, b) => a.id_kriteria - b.id_kriteria);

  let rows: Array<Record<string, unknown>> = [];
  if (tab === 'periode') {
    let items = store.periode_akreditasi.map((pa) => {
      const p = store.prodi.find((pr) => pr.id_prodi === pa.id_prodi);
      const totalBukti = store.bukti_akreditasi.filter((b) => b.id_periode === pa.id_periode).length;
      return {
        ...pa,
        nama_prodi: p?.nama_prodi || '-',
        jenjang: p?.jenjang || '',
        total_bukti: totalBukti,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter((r) => r.nama_periode.toLowerCase().includes(ql) || r.nama_prodi.toLowerCase().includes(ql));
    }
    items.sort((a, b) => (b.tanggal_mulai || '').localeCompare(a.tanggal_mulai || '') || b.id_periode - a.id_periode);
    rows = items;
  } else {
    let items = store.bukti_akreditasi.map((ba) => {
      const pa = store.periode_akreditasi.find((p) => p.id_periode === ba.id_periode);
      const ka = store.kriteria_akreditasi.find((k) => k.id_kriteria === ba.id_kriteria);
      return {
        ...ba,
        nama_periode: pa?.nama_periode || '-',
        nama_kriteria: ka?.nama_kriteria || '-',
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (r) =>
          r.nama_bukti.toLowerCase().includes(ql) ||
          r.nama_kriteria.toLowerCase().includes(ql) ||
          r.nama_periode.toLowerCase().includes(ql)
      );
    }
    items.sort((a, b) => b.id_bukti - a.id_bukti);
    rows = items;
  }

  const pagination = paginateArray(rows, page, 10);
  const fiveYearsOut = new Date(Date.now() + 5 * 365 * 86400 * 1000).toISOString().slice(0, 10);

  res.render('pages/akreditasi', {
    pageTitle: 'Akreditasi Program Studi',
    activePage: 'akreditasi',
    breadcrumbs: [
      { label: 'Mutu & Riset', url: null },
      { label: 'Akreditasi', url: null },
    ],
    tab,
    q,
    prodiList,
    periodeOptions,
    kriteriaOptions,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
    fiveYearsOut,
  });
});

sarprasRouter.post(['/pages/akreditasi', '/pages/akreditasi.php'], requireAdmin, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  let targetTab = String(req.body.tab || req.query.tab || 'periode');

  try {
    if (action === 'save_periode') {
      const id = Number(req.body.id || 0);
      const idProdi = Number(req.body.id_prodi || 0);
      const nama = String(req.body.nama_periode || '').trim();
      const mulai = String(req.body.tanggal_mulai || todaySql()).trim() || null;
      const selesai = String(req.body.tanggal_selesai || '').trim() || null;
      if (!nama || idProdi <= 0) throw new Error('Prodi dan nama periode wajib diisi.');
      if (id > 0) {
        const pa = store.periode_akreditasi.find((p) => p.id_periode === id);
        if (pa) {
          pa.id_prodi = idProdi;
          pa.nama_periode = nama;
          pa.tanggal_mulai = mulai;
          pa.tanggal_selesai = selesai;
        }
        setFlash(req, 'success', 'Periode akreditasi diperbarui.');
      } else {
        store.periode_akreditasi.push({
          id_periode: nextId('periode_akreditasi'),
          id_prodi: idProdi,
          nama_periode: nama,
          tanggal_mulai: mulai,
          tanggal_selesai: selesai,
        });
        setFlash(req, 'success', 'Periode akreditasi baru ditambahkan.');
      }
    } else if (action === 'delete_periode') {
      const idP = Number(req.body.id || 0);
      for (let i = store.bukti_akreditasi.length - 1; i >= 0; i--) {
        if (store.bukti_akreditasi[i].id_periode === idP) store.bukti_akreditasi.splice(i, 1);
      }
      const idx = store.periode_akreditasi.findIndex((p) => p.id_periode === idP);
      if (idx >= 0) store.periode_akreditasi.splice(idx, 1);
      setFlash(req, 'success', 'Periode akreditasi dihapus.');
    } else if (action === 'save_bukti') {
      const id = Number(req.body.id || 0);
      const idPeriode = Number(req.body.id_periode || 0);
      const idKriteria = Number(req.body.id_kriteria || 0);
      const namaBukti = String(req.body.nama_bukti || '').trim();
      if (!namaBukti || idPeriode <= 0 || idKriteria <= 0) throw new Error('Periode, kriteria, dan nama bukti wajib diisi.');
      if (id > 0) {
        const ba = store.bukti_akreditasi.find((b) => b.id_bukti === id);
        if (ba) {
          ba.id_periode = idPeriode;
          ba.id_kriteria = idKriteria;
          ba.nama_bukti = namaBukti;
        }
        setFlash(req, 'success', 'Bukti akreditasi diperbarui.');
      } else {
        store.bukti_akreditasi.push({
          id_bukti: nextId('bukti_akreditasi'),
          id_periode: idPeriode,
          id_kriteria: idKriteria,
          nama_bukti: namaBukti,
        });
        setFlash(req, 'success', 'Bukti dukung akreditasi ditambahkan.');
      }
      targetTab = 'bukti';
    } else if (action === 'delete_bukti') {
      const id = Number(req.body.id || 0);
      const idx = store.bukti_akreditasi.findIndex((b) => b.id_bukti === id);
      if (idx >= 0) store.bukti_akreditasi.splice(idx, 1);
      setFlash(req, 'success', 'Bukti akreditasi dihapus.');
      targetTab = 'bukti';
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }

  return req.session.save(() => res.redirect(`/pages/akreditasi.php?tab=${encodeURIComponent(targetTab)}`));
});

// ==================== PENELITIAN & PUBLIKASI ====================
sarprasRouter.get(['/pages/penelitian', '/pages/penelitian.php'], requireStaff, (req, res) => {
  const rawTab = String(req.query.tab || 'penelitian');
  const tab = ['penelitian', 'publikasi'].includes(rawTab) ? rawTab : 'penelitian';
  const q = String(req.query.q || '').trim();
  const filterTahun = String(req.query.tahun || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  const dosenList = [...store.dosen].sort((a, b) => a.nama.localeCompare(b.nama));
  const penelitianOptions = [...store.penelitian_dosen].sort((a, b) => (b.tahun || 0) - (a.tahun || 0));
  const tahunList = Array.from(
    new Set(store.penelitian_dosen.map((p) => p.tahun).filter((t): t is number => t !== null))
  ).sort((a, b) => b - a);

  let rows: Array<Record<string, unknown>> = [];
  if (tab === 'penelitian') {
    let items = store.penelitian_dosen.map((pd) => {
      const d = store.dosen.find((x) => x.nidn === pd.nidn);
      const jmlPublikasi = store.publikasi.filter((pb) => pb.id_penelitian === pd.id_penelitian).length;
      return {
        ...pd,
        nama_dosen: d?.nama || pd.nidn,
        jml_publikasi: jmlPublikasi,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter((r) => r.judul_penelitian.toLowerCase().includes(ql) || r.nama_dosen.toLowerCase().includes(ql));
    }
    if (filterTahun !== '') items = items.filter((r) => String(r.tahun || '') === filterTahun);
    items.sort((a, b) => (b.tahun || 0) - (a.tahun || 0) || b.id_penelitian - a.id_penelitian);
    rows = items;
  } else {
    let items = store.publikasi.map((pb) => {
      const pd = store.penelitian_dosen.find((x) => x.id_penelitian === pb.id_penelitian);
      const d = pd ? store.dosen.find((x) => x.nidn === pd.nidn) : undefined;
      return {
        ...pb,
        judul_penelitian: pd?.judul_penelitian || '-',
        nama_dosen: d?.nama || '-',
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (r) =>
          r.nama_jurnal.toLowerCase().includes(ql) ||
          r.judul_penelitian.toLowerCase().includes(ql) ||
          r.nama_dosen.toLowerCase().includes(ql)
      );
    }
    if (filterTahun !== '') items = items.filter((r) => String(r.tahun || '') === filterTahun);
    items.sort((a, b) => (b.tahun || 0) - (a.tahun || 0) || b.id_publikasi - a.id_publikasi);
    rows = items;
  }

  const pagination = paginateArray(rows, page, 10);

  res.render('pages/penelitian', {
    pageTitle: 'Penelitian dan Publikasi',
    activePage: 'penelitian',
    breadcrumbs: [
      { label: 'Mutu & Riset', url: null },
      { label: 'Penelitian & Publikasi', url: null },
    ],
    tab,
    q,
    filterTahun,
    dosenList,
    penelitianOptions,
    tahunList,
    pagination,
    rows: pagination.rows,
  });
});

sarprasRouter.post(['/pages/penelitian', '/pages/penelitian.php'], requireEditor, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  let targetTab = String(req.body.tab || req.query.tab || 'penelitian');

  try {
    if (action === 'save_penelitian') {
      const id = Number(req.body.id || 0);
      const nidn = String(req.body.nidn || '').trim();
      const judul = String(req.body.judul_penelitian || '').trim();
      const tahun = Number(req.body.tahun || new Date().getFullYear());
      if (!nidn || !judul) throw new Error('Dosen dan judul penelitian wajib diisi.');
      if (id > 0) {
        const pd = store.penelitian_dosen.find((p) => p.id_penelitian === id);
        if (pd) {
          pd.nidn = nidn;
          pd.judul_penelitian = judul;
          pd.tahun = tahun;
        }
        setFlash(req, 'success', 'Data penelitian dosen diperbarui.');
      } else {
        store.penelitian_dosen.push({ id_penelitian: nextId('penelitian_dosen'), nidn, judul_penelitian: judul, tahun });
        setFlash(req, 'success', 'Penelitian dosen berhasil ditambahkan.');
      }
    } else if (action === 'delete_penelitian') {
      const idP = Number(req.body.id || 0);
      for (let i = store.publikasi.length - 1; i >= 0; i--) {
        if (store.publikasi[i].id_penelitian === idP) store.publikasi.splice(i, 1);
      }
      const idx = store.penelitian_dosen.findIndex((p) => p.id_penelitian === idP);
      if (idx >= 0) store.penelitian_dosen.splice(idx, 1);
      setFlash(req, 'success', 'Data penelitian dihapus.');
    } else if (action === 'save_publikasi') {
      const id = Number(req.body.id || 0);
      const idPen = Number(req.body.id_penelitian || 0);
      const jurnal = String(req.body.nama_jurnal || '').trim();
      const tahun = Number(req.body.tahun || new Date().getFullYear());
      if (idPen <= 0 || !jurnal) throw new Error('Penelitian induk dan nama jurnal wajib diisi.');
      if (id > 0) {
        const pb = store.publikasi.find((p) => p.id_publikasi === id);
        if (pb) {
          pb.id_penelitian = idPen;
          pb.nama_jurnal = jurnal;
          pb.tahun = tahun;
        }
        setFlash(req, 'success', 'Data publikasi diperbarui.');
      } else {
        store.publikasi.push({ id_publikasi: nextId('publikasi'), id_penelitian: idPen, nama_jurnal: jurnal, tahun });
        setFlash(req, 'success', 'Publikasi ilmiah ditambahkan.');
      }
      targetTab = 'publikasi';
    } else if (action === 'delete_publikasi') {
      const id = Number(req.body.id || 0);
      const idx = store.publikasi.findIndex((p) => p.id_publikasi === id);
      if (idx >= 0) store.publikasi.splice(idx, 1);
      setFlash(req, 'success', 'Publikasi ilmiah dihapus.');
      targetTab = 'publikasi';
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }

  return req.session.save(() => res.redirect(`/pages/penelitian.php?tab=${encodeURIComponent(targetTab)}`));
});

// ==================== DATA KELULUSAN ====================
sarprasRouter.get(['/pages/kelulusan', '/pages/kelulusan.php'], requireStaff, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterPeriode = Number(req.query.periode || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));
  const periodeList = [...store.periode_akreditasi].sort((a, b) => b.id_periode - a.id_periode);

  let items = store.data_kelulusan.map((dk) => {
    const m = store.mahasiswa.find((x) => x.nim === dk.nim);
    const p = m ? store.prodi.find((pr) => pr.id_prodi === m.id_prodi) : undefined;
    const pa = store.periode_akreditasi.find((x) => x.id_periode === dk.id_periode);
    return {
      ...dk,
      nama_mahasiswa: dk.nama_mahasiswa || m?.nama || dk.nim,
      angkatan: m?.angkatan || '-',
      nama_prodi: p?.nama_prodi || '-',
      nama_periode: pa?.nama_periode || '-',
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter((r) => r.nama_mahasiswa.toLowerCase().includes(ql) || r.nim.toLowerCase().includes(ql));
  }
  if (filterPeriode > 0) items = items.filter((r) => r.id_periode === filterPeriode);
  items.sort((a, b) => b.tanggal_lulus.localeCompare(a.tanggal_lulus));
  const pagination = paginateArray(items, page, 10);

  res.render('pages/kelulusan', {
    pageTitle: 'Data Kelulusan',
    activePage: 'kelulusan',
    breadcrumbs: [
      { label: 'Mutu & Riset', url: null },
      { label: 'Data Kelulusan', url: null },
    ],
    q,
    filterPeriode,
    mahasiswaList,
    periodeList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

sarprasRouter.post(['/pages/kelulusan', '/pages/kelulusan.php'], requireEditor, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  try {
    if (action === 'save') {
      const id = Number(req.body.id || 0);
      const resolved = resolveMahasiswaInput({
        nim: req.body.nim,
        nama: req.body.nama_mahasiswa,
      });
      const idPeriode = Number(req.body.id_periode || 0);
      const tgl = String(req.body.tanggal_lulus || todaySql());
      const lama = Number(req.body.lama_studi || 4.0);
      if (!resolved.nama || idPeriode <= 0) throw new Error('Nama lulusan dan periode akreditasi wajib diisi.');
      if (id > 0) {
        const dk = store.data_kelulusan.find((x) => x.id_kelulusan === id);
        if (dk) {
          dk.nim = resolved.nim || '-';
          dk.nama_mahasiswa = resolved.nama;
          dk.id_periode = idPeriode;
          dk.tanggal_lulus = tgl;
          dk.lama_studi = lama;
        }
        setFlash(req, 'success', 'Data kelulusan diperbarui.');
      } else {
        store.data_kelulusan.push({
          id_kelulusan: nextId('data_kelulusan'),
          nim: resolved.nim || '-',
          nama_mahasiswa: resolved.nama,
          id_periode: idPeriode,
          tanggal_lulus: tgl,
          lama_studi: lama,
        });
        setFlash(req, 'success', 'Data kelulusan berhasil dicatat.');
      }
    } else if (action === 'delete') {
      const id = Number(req.body.id || 0);
      const idx = store.data_kelulusan.findIndex((x) => x.id_kelulusan === id);
      if (idx >= 0) store.data_kelulusan.splice(idx, 1);
      setFlash(req, 'success', 'Data kelulusan dihapus.');
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/kelulusan.php'));
});

// ==================== KEGIATAN PROGRAM STUDI ====================
sarprasRouter.get(['/pages/kegiatan', '/pages/kegiatan.php'], requireLogin, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterProdi = Number(req.query.prodi || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));

  let items = store.kegiatan_prodi.map((kp) => {
    const p = store.prodi.find((pr) => pr.id_prodi === kp.id_prodi);
    return {
      ...kp,
      nama_prodi: p?.nama_prodi || '-',
      jenjang: p?.jenjang || '',
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter((r) => r.nama_kegiatan.toLowerCase().includes(ql) || (r.deskripsi || '').toLowerCase().includes(ql));
  }
  if (filterProdi > 0) items = items.filter((r) => r.id_prodi === filterProdi);
  items.sort((a, b) => (b.tanggal_kegiatan || '').localeCompare(a.tanggal_kegiatan || '') || b.id_kegiatan - a.id_kegiatan);
  const pagination = paginateArray(items, page, 10);

  res.render('pages/kegiatan', {
    pageTitle: 'Kegiatan Program Studi',
    activePage: 'kegiatan',
    breadcrumbs: [
      { label: 'Informasi', url: null },
      { label: 'Kegiatan Program Studi', url: null },
    ],
    q,
    filterProdi,
    prodiList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

sarprasRouter.post(['/pages/kegiatan', '/pages/kegiatan.php'], requireEditor, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  try {
    if (action === 'save') {
      const id = Number(req.body.id || 0);
      const idProdi = Number(req.body.id_prodi || 0);
      const nama = String(req.body.nama_kegiatan || '').trim();
      const tgl = String(req.body.tanggal_kegiatan || todaySql()).trim() || null;
      const deskripsi = String(req.body.deskripsi || '').trim() || null;
      if (!nama || idProdi <= 0) throw new Error('Program studi dan nama kegiatan wajib diisi.');
      if (id > 0) {
        const kp = store.kegiatan_prodi.find((x) => x.id_kegiatan === id);
        if (kp) {
          kp.id_prodi = idProdi;
          kp.nama_kegiatan = nama;
          kp.tanggal_kegiatan = tgl;
          kp.deskripsi = deskripsi;
        }
        setFlash(req, 'success', 'Agenda kegiatan diperbarui.');
      } else {
        store.kegiatan_prodi.push({
          id_kegiatan: nextId('kegiatan_prodi'),
          id_prodi: idProdi,
          nama_kegiatan: nama,
          tanggal_kegiatan: tgl,
          deskripsi,
        });
        setFlash(req, 'success', 'Kegiatan program studi ditambahkan.');
      }
    } else if (action === 'delete') {
      const id = Number(req.body.id || 0);
      const idx = store.kegiatan_prodi.findIndex((x) => x.id_kegiatan === id);
      if (idx >= 0) store.kegiatan_prodi.splice(idx, 1);
      setFlash(req, 'success', 'Kegiatan berhasil dihapus.');
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/kegiatan.php'));
});

// ==================== PENGUMUMAN ====================
sarprasRouter.get(['/pages/pengumuman', '/pages/pengumuman.php'], requireLogin, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterProdi = Number(req.query.prodi || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));

  let items = store.pengumuman.map((pg) => {
    const p = store.prodi.find((pr) => pr.id_prodi === pg.id_prodi);
    return {
      ...pg,
      nama_prodi: p?.nama_prodi || '-',
      jenjang: p?.jenjang || '',
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter((r) => r.judul.toLowerCase().includes(ql) || (r.isi || '').toLowerCase().includes(ql));
  }
  if (filterProdi > 0) items = items.filter((r) => r.id_prodi === filterProdi);
  items.sort((a, b) => (b.tanggal_publikasi || '').localeCompare(a.tanggal_publikasi || '') || b.id_pengumuman - a.id_pengumuman);
  const pagination = paginateArray(items, page, 10);

  res.render('pages/pengumuman', {
    pageTitle: 'Pengumuman',
    activePage: 'pengumuman',
    breadcrumbs: [
      { label: 'Informasi', url: null },
      { label: 'Pengumuman', url: null },
    ],
    q,
    filterProdi,
    prodiList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

sarprasRouter.post(['/pages/pengumuman', '/pages/pengumuman.php'], requireEditor, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  try {
    if (action === 'save') {
      const id = Number(req.body.id || 0);
      const idProdi = Number(req.body.id_prodi || 0);
      const judul = String(req.body.judul || '').trim();
      const isi = String(req.body.isi || '').trim() || null;
      const tgl = String(req.body.tanggal_publikasi || todaySql()).trim() || null;
      if (!judul || idProdi <= 0) throw new Error('Prodi dan judul pengumuman wajib diisi.');
      if (id > 0) {
        const pg = store.pengumuman.find((x) => x.id_pengumuman === id);
        if (pg) {
          pg.id_prodi = idProdi;
          pg.judul = judul;
          pg.isi = isi;
          pg.tanggal_publikasi = tgl;
        }
        setFlash(req, 'success', 'Pengumuman diperbarui.');
      } else {
        store.pengumuman.push({
          id_pengumuman: nextId('pengumuman'),
          id_prodi: idProdi,
          judul,
          isi,
          tanggal_publikasi: tgl,
        });
        setFlash(req, 'success', 'Pengumuman baru dipublikasikan.');
      }
    } else if (action === 'delete') {
      const id = Number(req.body.id || 0);
      const idx = store.pengumuman.findIndex((x) => x.id_pengumuman === id);
      if (idx >= 0) store.pengumuman.splice(idx, 1);
      setFlash(req, 'success', 'Pengumuman berhasil dihapus.');
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/pengumuman.php'));
});
