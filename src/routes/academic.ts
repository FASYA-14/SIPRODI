import { Router } from 'express';
import { store, nextId } from '../data/store.js';
import { currentUser, isEditorUser, requireAdmin, requireEditor, requireLogin, requireStaff } from '../middleware/auth.js';
import { appUrl, paginateArray, resolveMahasiswaInput, setFlash, todaySql, verifyCsrfMiddleware } from '../utils/helpers.js';

export const academicRouter = Router();

// ==================== MASTER DATA ====================
const masterTabConfig = {
  prodi: { label: 'Program Studi', pk: 'id_prodi', cols: ['nama_prodi', 'jenjang'] },
  topik: { label: 'Topik Skripsi', pk: 'id_topik', cols: ['nama_topik'] },
  validasi: { label: 'Jenis Validasi', pk: 'id_jenis', cols: ['nama_validasi'] },
  kompetisi: { label: 'Kategori Kompetisi', pk: 'id_kategori', cols: ['nama_kategori'] },
  barang: { label: 'Kategori Barang', pk: 'id_kategori', cols: ['nama_kategori'] },
  kriteria: { label: 'Kriteria Akreditasi', pk: 'id_kriteria', cols: ['nama_kriteria'] },
} as const;

type MasterTab = keyof typeof masterTabConfig;

academicRouter.get(['/pages/master', '/pages/master.php'], requireAdmin, (req, res) => {
  const rawTab = String(req.query.tab || 'prodi');
  const tab: MasterTab = rawTab in masterTabConfig ? (rawTab as MasterTab) : 'prodi';
  const cfg = masterTabConfig[tab];
  const q = String(req.query.q || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  let allRows: Array<Record<string, unknown>> = [];
  if (tab === 'prodi') allRows = store.prodi.map((x) => ({ ...x }));
  else if (tab === 'topik') allRows = store.topik_skripsi.map((x) => ({ ...x }));
  else if (tab === 'validasi') allRows = store.jenis_validasi.map((x) => ({ ...x }));
  else if (tab === 'kompetisi') allRows = store.kategori_kompetisi.map((x) => ({ ...x }));
  else if (tab === 'barang') allRows = store.kategori_barang.map((x) => ({ ...x }));
  else if (tab === 'kriteria') allRows = store.kriteria_akreditasi.map((x) => ({ ...x }));

  allRows.sort((a, b) => Number(a[cfg.pk]) - Number(b[cfg.pk]));

  if (q !== '') {
    const ql = q.toLowerCase();
    allRows = allRows.filter((r) => cfg.cols.some((c) => String(r[c] || '').toLowerCase().includes(ql)));
  }

  const pagination = paginateArray(allRows, page, 10);

  res.render('pages/master', {
    pageTitle: 'Data Master & Referensi',
    activePage: 'master',
    breadcrumbs: [
      { label: 'Data Master', url: null },
      { label: cfg.label, url: null },
    ],
    tab,
    tabConfig: masterTabConfig,
    cfg,
    q,
    pagination,
    rows: pagination.rows,
  });
});

academicRouter.post(['/pages/master', '/pages/master.php'], requireAdmin, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  const rawTab = String(req.body.tab || req.query.tab || 'prodi');
  const targetTab: MasterTab = rawTab in masterTabConfig ? (rawTab as MasterTab) : 'prodi';

  try {
    if (targetTab === 'prodi') {
      if (action === 'create' || action === 'update') {
        const nama = String(req.body.nama_prodi || '').trim();
        const jenjang = String(req.body.jenjang || 'S1').trim();
        if (!nama) throw new Error('Nama program studi wajib diisi.');
        if (action === 'create') {
          store.prodi.push({ id_prodi: nextId('prodi'), nama_prodi: nama, jenjang });
          setFlash(req, 'success', 'Program studi baru berhasil ditambahkan.');
        } else {
          const id = Number(req.body.id || 0);
          const item = store.prodi.find((p) => p.id_prodi === id);
          if (item) {
            item.nama_prodi = nama;
            item.jenjang = jenjang;
          }
          setFlash(req, 'success', 'Data program studi berhasil diperbarui.');
        }
      } else if (action === 'delete') {
        const id = Number(req.body.id || 0);
        const idx = store.prodi.findIndex((p) => p.id_prodi === id);
        if (idx >= 0) store.prodi.splice(idx, 1);
        setFlash(req, 'success', 'Program studi berhasil dihapus.');
      }
    } else if (targetTab === 'topik') {
      if (action === 'create' || action === 'update') {
        const nama = String(req.body.nama_topik || '').trim();
        if (!nama) throw new Error('Nama topik skripsi wajib diisi.');
        if (action === 'create') {
          store.topik_skripsi.push({ id_topik: nextId('topik_skripsi'), nama_topik: nama });
          setFlash(req, 'success', 'Topik skripsi berhasil ditambahkan.');
        } else {
          const id = Number(req.body.id || 0);
          const item = store.topik_skripsi.find((t) => t.id_topik === id);
          if (item) item.nama_topik = nama;
          setFlash(req, 'success', 'Topik skripsi berhasil diperbarui.');
        }
      } else if (action === 'delete') {
        const id = Number(req.body.id || 0);
        const idx = store.topik_skripsi.findIndex((t) => t.id_topik === id);
        if (idx >= 0) store.topik_skripsi.splice(idx, 1);
        setFlash(req, 'success', 'Topik skripsi berhasil dihapus.');
      }
    } else if (targetTab === 'validasi') {
      if (action === 'create' || action === 'update') {
        const nama = String(req.body.nama_validasi || '').trim();
        if (!nama) throw new Error('Nama jenis validasi wajib diisi.');
        if (action === 'create') {
          store.jenis_validasi.push({ id_jenis: nextId('jenis_validasi'), nama_validasi: nama });
          setFlash(req, 'success', 'Jenis validasi berhasil ditambahkan.');
        } else {
          const id = Number(req.body.id || 0);
          const item = store.jenis_validasi.find((j) => j.id_jenis === id);
          if (item) item.nama_validasi = nama;
          setFlash(req, 'success', 'Jenis validasi berhasil diperbarui.');
        }
      } else if (action === 'delete') {
        const id = Number(req.body.id || 0);
        const idx = store.jenis_validasi.findIndex((j) => j.id_jenis === id);
        if (idx >= 0) store.jenis_validasi.splice(idx, 1);
        setFlash(req, 'success', 'Jenis validasi berhasil dihapus.');
      }
    } else if (targetTab === 'kompetisi') {
      if (action === 'create' || action === 'update') {
        const nama = String(req.body.nama_kategori || '').trim();
        if (!nama) throw new Error('Nama kategori kompetisi wajib diisi.');
        if (action === 'create') {
          store.kategori_kompetisi.push({ id_kategori: nextId('kategori_kompetisi'), nama_kategori: nama });
          setFlash(req, 'success', 'Kategori kompetisi berhasil ditambahkan.');
        } else {
          const id = Number(req.body.id || 0);
          const item = store.kategori_kompetisi.find((k) => k.id_kategori === id);
          if (item) item.nama_kategori = nama;
          setFlash(req, 'success', 'Kategori kompetisi berhasil diperbarui.');
        }
      } else if (action === 'delete') {
        const id = Number(req.body.id || 0);
        const idx = store.kategori_kompetisi.findIndex((k) => k.id_kategori === id);
        if (idx >= 0) store.kategori_kompetisi.splice(idx, 1);
        setFlash(req, 'success', 'Kategori kompetisi berhasil dihapus.');
      }
    } else if (targetTab === 'barang') {
      if (action === 'create' || action === 'update') {
        const nama = String(req.body.nama_kategori || '').trim();
        if (!nama) throw new Error('Nama kategori barang wajib diisi.');
        if (action === 'create') {
          store.kategori_barang.push({ id_kategori: nextId('kategori_barang'), nama_kategori: nama });
          setFlash(req, 'success', 'Kategori barang berhasil ditambahkan.');
        } else {
          const id = Number(req.body.id || 0);
          const item = store.kategori_barang.find((k) => k.id_kategori === id);
          if (item) item.nama_kategori = nama;
          setFlash(req, 'success', 'Kategori barang berhasil diperbarui.');
        }
      } else if (action === 'delete') {
        const id = Number(req.body.id || 0);
        const idx = store.kategori_barang.findIndex((k) => k.id_kategori === id);
        if (idx >= 0) store.kategori_barang.splice(idx, 1);
        setFlash(req, 'success', 'Kategori barang berhasil dihapus.');
      }
    } else if (targetTab === 'kriteria') {
      if (action === 'create' || action === 'update') {
        const nama = String(req.body.nama_kriteria || '').trim();
        if (!nama) throw new Error('Nama kriteria wajib diisi.');
        if (action === 'create') {
          store.kriteria_akreditasi.push({ id_kriteria: nextId('kriteria_akreditasi'), nama_kriteria: nama });
          setFlash(req, 'success', 'Kriteria akreditasi berhasil ditambahkan.');
        } else {
          const id = Number(req.body.id || 0);
          const item = store.kriteria_akreditasi.find((k) => k.id_kriteria === id);
          if (item) item.nama_kriteria = nama;
          setFlash(req, 'success', 'Kriteria akreditasi berhasil diperbarui.');
        }
      } else if (action === 'delete') {
        const id = Number(req.body.id || 0);
        const idx = store.kriteria_akreditasi.findIndex((k) => k.id_kriteria === id);
        if (idx >= 0) store.kriteria_akreditasi.splice(idx, 1);
        setFlash(req, 'success', 'Kriteria akreditasi berhasil dihapus.');
      }
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }

  return req.session.save(() => res.redirect(`/pages/master.php?tab=${encodeURIComponent(targetTab)}`));
});

// ==================== MAHASISWA ====================
academicRouter.get(['/pages/mahasiswa', '/pages/mahasiswa.php'], requireStaff, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterAngkatan = String(req.query.angkatan || '').trim();
  const filterProdi = Number(req.query.prodi || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));
  const angkatanList = Array.from(new Set(store.mahasiswa.map((m) => m.angkatan))).sort((a, b) => b - a);

  let items = store.mahasiswa.map((m) => {
    const p = store.prodi.find((pr) => pr.id_prodi === m.id_prodi);
    const sk = [...store.skripsi]
      .filter((s) => s.nim === m.nim)
      .sort((a, b) => b.id_skripsi - a.id_skripsi)[0];
    const dk = store.data_kelulusan.find((d) => d.nim === m.nim);
    const statusLabel = dk?.tanggal_lulus ? 'Lulus' : 'Aktif';
    return {
      ...m,
      nama_prodi: p?.nama_prodi || '-',
      jenjang: p?.jenjang || '',
      judul_skripsi: sk?.judul || null,
      status_skripsi: sk?.status || null,
      tanggal_lulus: dk?.tanggal_lulus || null,
      status_label: statusLabel,
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter(
      (m) => m.nim.toLowerCase().includes(ql) || m.nama.toLowerCase().includes(ql) || (m.email || '').toLowerCase().includes(ql)
    );
  }
  if (filterAngkatan !== '') {
    items = items.filter((m) => String(m.angkatan) === filterAngkatan);
  }
  if (filterProdi > 0) {
    items = items.filter((m) => m.id_prodi === filterProdi);
  }

  items.sort((a, b) => b.angkatan - a.angkatan || a.nama.localeCompare(b.nama));
  const pagination = paginateArray(items, page, 10);

  res.render('pages/mahasiswa', {
    pageTitle: 'Data Mahasiswa',
    activePage: 'mahasiswa',
    breadcrumbs: [
      { label: 'Data Master', url: appUrl('pages/master.php') },
      { label: 'Mahasiswa', url: null },
    ],
    q,
    filterAngkatan,
    filterProdi,
    prodiList,
    angkatanList,
    pagination,
    rows: pagination.rows,
  });
});

academicRouter.post(['/pages/mahasiswa', '/pages/mahasiswa.php'], requireEditor, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  try {
    if (action === 'create') {
      const nim = String(req.body.nim || '').trim();
      const idProdi = Number(req.body.id_prodi || 0);
      const nama = String(req.body.nama || '').trim();
      const email = String(req.body.email || '').trim();
      const angkatan = Number(req.body.angkatan || new Date().getFullYear());
      if (!nim || !nama || idProdi <= 0) throw new Error('NIM, Program Studi, dan Nama wajib diisi.');
      if (store.mahasiswa.some((m) => m.nim === nim)) throw new Error(`NIM ${nim} sudah terdaftar.`);
      store.mahasiswa.push({ nim, id_prodi: idProdi, nama, email: email || null, angkatan });
      setFlash(req, 'success', `Mahasiswa ${nama} (${nim}) berhasil ditambahkan.`);
    } else if (action === 'update') {
      const origNim = String(req.body.orig_nim || '').trim();
      const idProdi = Number(req.body.id_prodi || 0);
      const nama = String(req.body.nama || '').trim();
      const email = String(req.body.email || '').trim();
      const angkatan = Number(req.body.angkatan || new Date().getFullYear());
      const item = store.mahasiswa.find((m) => m.nim === origNim);
      if (item) {
        item.id_prodi = idProdi;
        item.nama = nama;
        item.email = email || null;
        item.angkatan = angkatan;
      }
      setFlash(req, 'success', `Data mahasiswa ${nama} berhasil diperbarui.`);
    } else if (action === 'delete') {
      const nim = String(req.body.id || '').trim();
      const idx = store.mahasiswa.findIndex((m) => m.nim === nim);
      if (idx >= 0) store.mahasiswa.splice(idx, 1);
      setFlash(req, 'success', `Data mahasiswa ${nim} berhasil dihapus.`);
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/mahasiswa.php'));
});

// ==================== DOSEN ====================
academicRouter.get(['/pages/dosen', '/pages/dosen.php'], requireStaff, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterProdi = Number(req.query.prodi || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const prodiList = [...store.prodi].sort((a, b) => a.nama_prodi.localeCompare(b.nama_prodi));

  let items = store.dosen.map((d) => {
    const p = store.prodi.find((pr) => pr.id_prodi === d.id_prodi);
    return {
      ...d,
      nama_prodi: p?.nama_prodi || '-',
      jenjang: p?.jenjang || '',
      jml_bimbingan: store.dosen_pembimbing.filter((dp) => dp.nidn === d.nidn).length,
      jml_validator: store.penugasan_validator.filter((pv) => pv.nidn === d.nidn).length,
      jml_penelitian: store.penelitian_dosen.filter((pd) => pd.nidn === d.nidn).length,
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter(
      (d) => d.nidn.toLowerCase().includes(ql) || d.nama.toLowerCase().includes(ql) || (d.email || '').toLowerCase().includes(ql)
    );
  }
  if (filterProdi > 0) {
    items = items.filter((d) => d.id_prodi === filterProdi);
  }

  items.sort((a, b) => a.nama.localeCompare(b.nama));
  const pagination = paginateArray(items, page, 10);

  res.render('pages/dosen', {
    pageTitle: 'Data Dosen',
    activePage: 'dosen',
    breadcrumbs: [
      { label: 'Data Master', url: appUrl('pages/master.php') },
      { label: 'Dosen', url: null },
    ],
    q,
    filterProdi,
    prodiList,
    pagination,
    rows: pagination.rows,
  });
});

academicRouter.post(['/pages/dosen', '/pages/dosen.php'], requireEditor, verifyCsrfMiddleware, (req, res) => {
  const action = String(req.body.action || '');
  try {
    if (action === 'create') {
      const nidn = String(req.body.nidn || '').trim();
      const idProdi = Number(req.body.id_prodi || 0);
      const nama = String(req.body.nama || '').trim();
      const email = String(req.body.email || '').trim();
      if (!nidn || !nama || idProdi <= 0) throw new Error('NIDN, Prodi, dan Nama wajib diisi.');
      if (store.dosen.some((d) => d.nidn === nidn)) throw new Error(`NIDN ${nidn} sudah terdaftar.`);
      store.dosen.push({ nidn, id_prodi: idProdi, nama, email: email || null });
      setFlash(req, 'success', `Dosen ${nama} berhasil ditambahkan.`);
    } else if (action === 'update') {
      const origNidn = String(req.body.orig_nidn || '').trim();
      const idProdi = Number(req.body.id_prodi || 0);
      const nama = String(req.body.nama || '').trim();
      const email = String(req.body.email || '').trim();
      const item = store.dosen.find((d) => d.nidn === origNidn);
      if (item) {
        item.id_prodi = idProdi;
        item.nama = nama;
        item.email = email || null;
      }
      setFlash(req, 'success', `Data dosen ${nama} berhasil diperbarui.`);
    } else if (action === 'delete') {
      const nidn = String(req.body.id || '').trim();
      const idx = store.dosen.findIndex((d) => d.nidn === nidn);
      if (idx >= 0) store.dosen.splice(idx, 1);
      setFlash(req, 'success', `Data dosen ${nidn} berhasil dihapus.`);
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/dosen.php'));
});

// ==================== SKRIPSI ====================
academicRouter.get(['/pages/skripsi', '/pages/skripsi.php'], requireLogin, (req, res) => {
  const rawTab = String(req.query.tab || 'skripsi');
  const tab = ['skripsi', 'bimbingan', 'booking'].includes(rawTab) ? rawTab : 'skripsi';
  const q = String(req.query.q || '').trim();
  const filterStatus = String(req.query.status || '').trim();
  const page = Math.max(1, Number(req.query.page || 1));

  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));
  const dosenList = [...store.dosen].sort((a, b) => a.nama.localeCompare(b.nama));
  const topikList = [...store.topik_skripsi].sort((a, b) => a.nama_topik.localeCompare(b.nama_topik));
  const skripsiOptions = [...store.skripsi]
    .sort((a, b) => b.id_skripsi - a.id_skripsi)
    .map((s) => ({
      id_skripsi: s.id_skripsi,
      judul: s.judul,
      nama: s.nama_mahasiswa || store.mahasiswa.find((m) => m.nim === s.nim)?.nama || s.nim,
    }));

  let rows: Array<Record<string, unknown>> = [];
  if (tab === 'skripsi') {
    let items = store.skripsi.map((s) => {
      const m = store.mahasiswa.find((x) => x.nim === s.nim);
      const t = store.topik_skripsi.find((x) => x.id_topik === s.id_topik);
      const dps = store.dosen_pembimbing.filter((dp) => dp.id_skripsi === s.id_skripsi);
      const pembimbing = dps
        .map((dp) => {
          const d = store.dosen.find((x) => x.nidn === dp.nidn);
          return d ? `${d.nama} (${dp.jenis_pembimbing})` : dp.nidn;
        })
        .join(', ');
      const p1 = dps.find((dp) => dp.jenis_pembimbing === 'Pembimbing 1');
      const bimbList = store.bimbingan
        .filter((b) => b.id_skripsi === s.id_skripsi)
        .sort((a, b) => b.tanggal.localeCompare(a.tanggal) || b.id_bimbingan - a.id_bimbingan);
      return {
        ...s,
        nama_mahasiswa: s.nama_mahasiswa || m?.nama || s.nim,
        nama_topik: t?.nama_topik || '-',
        pembimbing: pembimbing || null,
        nidn_p1: p1?.nidn || '',
        progres_terakhir: bimbList[0]?.progres || null,
        jumlah_bimbingan: bimbList.length,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (r) =>
          r.judul.toLowerCase().includes(ql) ||
          r.nama_mahasiswa.toLowerCase().includes(ql) ||
          r.nim.toLowerCase().includes(ql)
      );
    }
    if (filterStatus !== '') {
      items = items.filter((r) => r.status === filterStatus);
    }
    items.sort((a, b) => b.id_skripsi - a.id_skripsi);
    rows = items;
  } else if (tab === 'bimbingan') {
    let items = store.bimbingan.map((b) => {
      const s = store.skripsi.find((x) => x.id_skripsi === b.id_skripsi);
      const m = s ? store.mahasiswa.find((x) => x.nim === s.nim) : undefined;
      const dp = s ? store.dosen_pembimbing.find((x) => x.id_skripsi === s.id_skripsi) : undefined;
      const d = dp ? store.dosen.find((x) => x.nidn === dp.nidn) : undefined;
      const rev = store.revisi_skripsi.find((r) => r.id_bimbingan === b.id_bimbingan);
      return {
        ...b,
        judul: s?.judul || '-',
        nama_mahasiswa: s?.nama_mahasiswa || m?.nama || '-',
        nim: m?.nim || s?.nim || '-',
        nama_dosen: d?.nama || null,
        id_revisi: rev?.id_revisi || null,
        deskripsi_revisi: rev?.deskripsi_revisi || null,
        status_revisi: rev?.status_revisi || null,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (r) =>
          r.nama_mahasiswa.toLowerCase().includes(ql) ||
          r.judul.toLowerCase().includes(ql) ||
          (r.catatan || '').toLowerCase().includes(ql) ||
          (r.progres || '').toLowerCase().includes(ql)
      );
    }
    items.sort((a, b) => b.tanggal.localeCompare(a.tanggal) || b.id_bimbingan - a.id_bimbingan);
    rows = items;
  } else {
    let items = store.booking_bimbingan.map((bb) => {
      const s = store.skripsi.find((x) => x.id_skripsi === bb.id_skripsi);
      const m = s ? store.mahasiswa.find((x) => x.nim === s.nim) : undefined;
      const d = store.dosen.find((x) => x.nidn === bb.nidn);
      return {
        ...bb,
        judul: s?.judul || '-',
        nama_mahasiswa: s?.nama_mahasiswa || m?.nama || '-',
        nim: m?.nim || s?.nim || '-',
        nama_dosen: d?.nama || '-',
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (r) =>
          r.nama_mahasiswa.toLowerCase().includes(ql) ||
          r.judul.toLowerCase().includes(ql) ||
          r.nama_dosen.toLowerCase().includes(ql)
      );
    }
    if (filterStatus !== '') {
      items = items.filter((r) => r.status_booking === filterStatus);
    }
    items.sort((a, b) => b.waktu_booking.localeCompare(a.waktu_booking));
    rows = items;
  }

  const pagination = paginateArray(rows, page, 10);
  const sixMonthsOut = new Date(Date.now() + 180 * 86400 * 1000).toISOString().slice(0, 10);

  res.render('pages/skripsi', {
    pageTitle: 'Bimbingan Skripsi',
    activePage: 'skripsi',
    breadcrumbs: [
      { label: 'Akademik', url: null },
      { label: 'Bimbingan Skripsi', url: null },
    ],
    tab,
    q,
    filterStatus,
    mahasiswaList,
    dosenList,
    topikList,
    skripsiOptions,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
    defaultTargetDate: sixMonthsOut,
  });
});

academicRouter.post(['/pages/skripsi', '/pages/skripsi.php'], requireLogin, verifyCsrfMiddleware, (req, res) => {
  const user = currentUser(req)!;
  const canEdit = isEditorUser(req);
  const action = String(req.body.action || '');
  let targetTab = String(req.body.tab || req.query.tab || 'skripsi');

  try {
    if (action === 'save_skripsi') {
      const id = Number(req.body.id || 0);
      if (id > 0 && !canEdit) {
        throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mengedit atau mengubah status skripsi.');
      }
      const resolved = resolveMahasiswaInput({
        nim: req.body.nim,
        nama: req.body.nama_mahasiswa,
        defaultNama: !canEdit ? user.nama_lengkap : undefined,
        defaultEmail: !canEdit ? user.email : null,
      });
      const idTopik = Number(req.body.id_topik || 0);
      const judul = String(req.body.judul || '').trim();
      const status = (canEdit ? String(req.body.status || 'Diajukan') : 'Diajukan') as
        | 'Diajukan'
        | 'Berjalan'
        | 'Revisi'
        | 'Selesai';
      const targetSelesai = String(req.body.target_selesai || '').trim() || null;
      const nidn1 = String(req.body.nidn_p1 || '').trim();
      if (!resolved.nama || idTopik <= 0 || !judul) throw new Error('Nama mahasiswa, topik, dan judul skripsi wajib diisi.');

      if (id > 0) {
        const sk = store.skripsi.find((s) => s.id_skripsi === id);
        if (sk) {
          sk.nim = resolved.nim || '-';
          sk.nama_mahasiswa = resolved.nama;
          sk.id_topik = idTopik;
          sk.judul = judul;
          sk.status = status;
          sk.target_selesai = targetSelesai;
        }
        if (nidn1 !== '') {
          for (let i = store.dosen_pembimbing.length - 1; i >= 0; i--) {
            if (store.dosen_pembimbing[i].id_skripsi === id && store.dosen_pembimbing[i].jenis_pembimbing === 'Pembimbing 1') {
              store.dosen_pembimbing.splice(i, 1);
            }
          }
          store.dosen_pembimbing.push({
            id_pembimbing: nextId('dosen_pembimbing'),
            id_skripsi: id,
            nidn: nidn1,
            jenis_pembimbing: 'Pembimbing 1',
          });
        }
        setFlash(req, 'success', 'Data skripsi berhasil diperbarui.');
      } else {
        const newId = nextId('skripsi');
        store.skripsi.push({
          id_skripsi: newId,
          nim: resolved.nim || '-',
          nama_mahasiswa: resolved.nama,
          id_topik: idTopik,
          judul,
          status,
          target_selesai: targetSelesai,
        });
        if (nidn1 !== '') {
          store.dosen_pembimbing.push({
            id_pembimbing: nextId('dosen_pembimbing'),
            id_skripsi: newId,
            nidn: nidn1,
            jenis_pembimbing: 'Pembimbing 1',
          });
        }
        setFlash(req, 'success', 'Pengajuan skripsi berhasil disimpan.');
      }
    } else if (action === 'delete_skripsi') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus data skripsi.');
      const id = Number(req.body.id || 0);
      const idx = store.skripsi.findIndex((s) => s.id_skripsi === id);
      if (idx >= 0) store.skripsi.splice(idx, 1);
      setFlash(req, 'success', 'Data skripsi berhasil dihapus.');
    } else if (action === 'save_bimbingan') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mencatat hasil bimbingan.');
      const idSkripsi = Number(req.body.id_skripsi || 0);
      const tanggal = String(req.body.tanggal || todaySql());
      const progres = String(req.body.progres || '').trim();
      const catatan = String(req.body.catatan || '').trim();
      const revisiDesc = String(req.body.deskripsi_revisi || '').trim();
      if (idSkripsi <= 0 || !progres || !catatan) throw new Error('Skripsi, tahap progres, dan catatan bimbingan wajib diisi.');
      const bimbId = nextId('bimbingan');
      store.bimbingan.push({ id_bimbingan: bimbId, id_skripsi: idSkripsi, tanggal, progres, catatan });
      if (revisiDesc !== '') {
        store.revisi_skripsi.push({
          id_revisi: nextId('revisi_skripsi'),
          id_bimbingan: bimbId,
          deskripsi_revisi: revisiDesc,
          status_revisi: 'Belum',
        });
      }
      setFlash(req, 'success', 'Catatan bimbingan berhasil ditambahkan.');
      targetTab = 'bimbingan';
    } else if (action === 'update_revisi') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mengubah status revisi.');
      const idRev = Number(req.body.id_revisi || 0);
      const stRev = String(req.body.status_revisi || 'Selesai') as 'Belum' | 'Proses' | 'Selesai';
      const rev = store.revisi_skripsi.find((r) => r.id_revisi === idRev);
      if (rev) rev.status_revisi = stRev;
      setFlash(req, 'success', 'Status revisi diperbarui.');
      targetTab = 'bimbingan';
    } else if (action === 'delete_bimbingan') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus catatan bimbingan.');
      const idB = Number(req.body.id || 0);
      for (let i = store.revisi_skripsi.length - 1; i >= 0; i--) {
        if (store.revisi_skripsi[i].id_bimbingan === idB) store.revisi_skripsi.splice(i, 1);
      }
      const idx = store.bimbingan.findIndex((b) => b.id_bimbingan === idB);
      if (idx >= 0) store.bimbingan.splice(idx, 1);
      setFlash(req, 'success', 'Catatan bimbingan berhasil dihapus.');
      targetTab = 'bimbingan';
    } else if (action === 'save_booking') {
      const idSkripsi = Number(req.body.id_skripsi || 0);
      const nidn = String(req.body.nidn || '').trim();
      let waktu = String(req.body.waktu_booking || '').replace('T', ' ').trim();
      if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(waktu)) {
        waktu += ':00';
      }
      if (idSkripsi <= 0 || !nidn || !waktu) throw new Error('Lengkapi seluruh kolom booking jadwal bimbingan.');
      const sk = store.skripsi.find((s) => s.id_skripsi === idSkripsi);
      if (!sk) throw new Error('Data skripsi tidak ditemukan.');
      if (!canEdit && user.nim && sk.nim !== '-' && sk.nim !== user.nim && (sk.nama_mahasiswa || '').toLowerCase() !== (user.nama_lengkap || '').toLowerCase()) {
        throw new Error('Mahasiswa hanya dapat mengajukan booking untuk skripsi miliknya sendiri.');
      }
      store.booking_bimbingan.push({
        id_booking: nextId('booking_bimbingan'),
        id_skripsi: idSkripsi,
        nidn,
        waktu_booking: waktu,
        status_booking: 'Menunggu',
      });
      setFlash(req, 'success', 'Permintaan booking jadwal bimbingan berhasil dikirim.');
      targetTab = 'booking';
    } else if (action === 'status_booking') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat memproses status booking.');
      const idBk = Number(req.body.id_booking || 0);
      const stBk = String(req.body.status_booking || 'Disetujui') as 'Menunggu' | 'Disetujui' | 'Ditolak' | 'Selesai';
      const bk = store.booking_bimbingan.find((b) => b.id_booking === idBk);
      if (bk) bk.status_booking = stBk;
      setFlash(req, 'success', `Status booking diubah menjadi ${stBk}.`);
      targetTab = 'booking';
    } else if (action === 'delete_booking') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus booking jadwal.');
      const idBk = Number(req.body.id || 0);
      const idx = store.booking_bimbingan.findIndex((b) => b.id_booking === idBk);
      if (idx >= 0) store.booking_bimbingan.splice(idx, 1);
      setFlash(req, 'success', 'Booking jadwal bimbingan dihapus.');
      targetTab = 'booking';
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }

  return req.session.save(() => res.redirect(`/pages/skripsi.php?tab=${encodeURIComponent(targetTab)}`));
});

// ==================== VALIDASI PENELITIAN ====================
academicRouter.get(['/pages/validasi', '/pages/validasi.php'], requireLogin, (req, res) => {
  const q = String(req.query.q || '').trim();
  const filterStatus = String(req.query.status || '').trim();
  const filterJenis = Number(req.query.jenis || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));
  const dosenList = [...store.dosen].sort((a, b) => a.nama.localeCompare(b.nama));
  const jenisList = [...store.jenis_validasi].sort((a, b) => a.nama_validasi.localeCompare(b.nama_validasi));

  let items = store.pengajuan_validasi.map((pv) => {
    const m = store.mahasiswa.find((x) => x.nim === pv.nim);
    const jv = store.jenis_validasi.find((x) => x.id_jenis === pv.id_jenis_validasi);
    const dok = [...store.dokumen_validasi]
      .filter((d) => d.id_pengajuan === pv.id_pengajuan)
      .sort((a, b) => b.id_dokumen - a.id_dokumen)[0];
    const penugasanList = store.penugasan_validator
      .filter((p) => p.id_pengajuan === pv.id_pengajuan)
      .sort((a, b) => b.id_penugasan - a.id_penugasan);
    const latestPenugasan = penugasanList[0];
    const validator = latestPenugasan ? store.dosen.find((d) => d.nidn === latestPenugasan.nidn) : undefined;
    const penugasanIds = new Set(penugasanList.map((p) => p.id_penugasan));
    const latestHasil = [...store.hasil_validasi]
      .filter((h) => penugasanIds.has(h.id_penugasan))
      .sort((a, b) => b.id_hasil - a.id_hasil)[0];

    return {
      ...pv,
      nama_mahasiswa: pv.nama_mahasiswa || m?.nama || pv.nim,
      nama_validasi: jv?.nama_validasi || '-',
      nama_file: dok?.nama_file || null,
      id_penugasan: latestPenugasan?.id_penugasan || null,
      validator_nama: validator?.nama || null,
      hasil_terakhir: latestHasil?.hasil || null,
      catatan_hasil: latestHasil?.catatan || null,
    };
  });

  if (q !== '') {
    const ql = q.toLowerCase();
    items = items.filter(
      (r) =>
        r.nama_mahasiswa.toLowerCase().includes(ql) ||
        r.nim.toLowerCase().includes(ql) ||
        r.nama_validasi.toLowerCase().includes(ql)
    );
  }
  if (filterStatus !== '') items = items.filter((r) => r.status === filterStatus);
  if (filterJenis > 0) items = items.filter((r) => r.id_jenis_validasi === filterJenis);

  items.sort((a, b) => b.tanggal_pengajuan.localeCompare(a.tanggal_pengajuan) || b.id_pengajuan - a.id_pengajuan);
  const pagination = paginateArray(items, page, 10);

  res.render('pages/validasi', {
    pageTitle: 'Validasi Penelitian',
    activePage: 'validasi',
    breadcrumbs: [
      { label: 'Akademik', url: null },
      { label: 'Validasi Penelitian', url: null },
    ],
    q,
    filterStatus,
    filterJenis,
    mahasiswaList,
    dosenList,
    jenisList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

academicRouter.post(['/pages/validasi', '/pages/validasi.php'], requireLogin, verifyCsrfMiddleware, (req, res) => {
  const user = currentUser(req)!;
  const canEdit = isEditorUser(req);
  const action = String(req.body.action || '');
  try {
    if (action === 'save_pengajuan') {
      const id = Number(req.body.id || 0);
      if (id > 0 && !canEdit) {
        throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mengedit atau memproses status validasi.');
      }
      const resolved = resolveMahasiswaInput({
        nim: req.body.nim,
        nama: req.body.nama_mahasiswa,
        defaultNama: !canEdit ? user.nama_lengkap : undefined,
        defaultEmail: !canEdit ? user.email : null,
      });
      const idJenis = Number(req.body.id_jenis_validasi || 0);
      const tanggal = String(req.body.tanggal_pengajuan || todaySql());
      const status = (canEdit ? String(req.body.status || 'Diajukan') : 'Diajukan') as
        | 'Diajukan'
        | 'Diproses'
        | 'Disetujui'
        | 'Ditolak';
      const namaFile = String(req.body.nama_file || '').trim();
      if (!resolved.nama || idJenis <= 0) throw new Error('Nama mahasiswa dan jenis validasi wajib diisi.');

      if (id > 0) {
        const pv = store.pengajuan_validasi.find((p) => p.id_pengajuan === id);
        if (pv) {
          pv.nim = resolved.nim || '-';
          pv.nama_mahasiswa = resolved.nama;
          pv.id_jenis_validasi = idJenis;
          pv.tanggal_pengajuan = tanggal;
          pv.status = status;
        }
        if (namaFile !== '') {
          store.dokumen_validasi.push({ id_dokumen: nextId('dokumen_validasi'), id_pengajuan: id, nama_file: namaFile });
        }
        setFlash(req, 'success', 'Pengajuan validasi berhasil diperbarui.');
      } else {
        const newId = nextId('pengajuan_validasi');
        store.pengajuan_validasi.push({
          id_pengajuan: newId,
          nim: resolved.nim || '-',
          nama_mahasiswa: resolved.nama,
          id_jenis_validasi: idJenis,
          tanggal_pengajuan: tanggal,
          status,
        });
        if (namaFile !== '') {
          store.dokumen_validasi.push({ id_dokumen: nextId('dokumen_validasi'), id_pengajuan: newId, nama_file: namaFile });
        }
        setFlash(req, 'success', 'Pengajuan validasi baru berhasil diajukan.');
      }
    } else if (action === 'assign_validator') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menugaskan validator.');
      const idPengajuan = Number(req.body.id_pengajuan || 0);
      const nidn = String(req.body.nidn || '').trim();
      if (idPengajuan <= 0 || !nidn) throw new Error('Pilih validator terlebih dahulu.');
      store.penugasan_validator.push({
        id_penugasan: nextId('penugasan_validator'),
        id_pengajuan: idPengajuan,
        nidn,
        tanggal_penugasan: todaySql(),
      });
      const pv = store.pengajuan_validasi.find((p) => p.id_pengajuan === idPengajuan);
      if (pv && pv.status === 'Diajukan') pv.status = 'Diproses';
      setFlash(req, 'success', 'Validator berhasil ditugaskan.');
    } else if (action === 'submit_hasil') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menginput hasil validasi.');
      const idPenugasan = Number(req.body.id_penugasan || 0);
      const idPengajuan = Number(req.body.id_pengajuan || 0);
      const hasil = String(req.body.hasil || 'Layak') as 'Layak' | 'Revisi' | 'Tidak Layak';
      const catatan = String(req.body.catatan || '').trim();
      if (idPenugasan <= 0 || !catatan) throw new Error('Penugasan dan catatan hasil validasi wajib diisi.');
      store.hasil_validasi.push({ id_hasil: nextId('hasil_validasi'), id_penugasan: idPenugasan, hasil, catatan });
      const pv = store.pengajuan_validasi.find((p) => p.id_pengajuan === idPengajuan);
      if (pv) {
        pv.status = hasil === 'Layak' ? 'Disetujui' : hasil === 'Revisi' ? 'Diproses' : 'Ditolak';
      }
      setFlash(req, 'success', 'Hasil validasi berhasil disimpan.');
    } else if (action === 'delete') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus pengajuan validasi.');
      const id = Number(req.body.id || 0);
      const penIds = new Set(store.penugasan_validator.filter((p) => p.id_pengajuan === id).map((p) => p.id_penugasan));
      for (let i = store.hasil_validasi.length - 1; i >= 0; i--) {
        if (penIds.has(store.hasil_validasi[i].id_penugasan)) store.hasil_validasi.splice(i, 1);
      }
      for (let i = store.penugasan_validator.length - 1; i >= 0; i--) {
        if (store.penugasan_validator[i].id_pengajuan === id) store.penugasan_validator.splice(i, 1);
      }
      for (let i = store.dokumen_validasi.length - 1; i >= 0; i--) {
        if (store.dokumen_validasi[i].id_pengajuan === id) store.dokumen_validasi.splice(i, 1);
      }
      const idx = store.pengajuan_validasi.findIndex((p) => p.id_pengajuan === id);
      if (idx >= 0) store.pengajuan_validasi.splice(idx, 1);
      setFlash(req, 'success', 'Pengajuan validasi berhasil dihapus.');
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }
  return req.session.save(() => res.redirect('/pages/validasi.php'));
});

// ==================== KOMPETISI MAHASISWA ====================
academicRouter.get(['/pages/kompetisi', '/pages/kompetisi.php'], requireLogin, (req, res) => {
  const rawTab = String(req.query.tab || 'kompetisi');
  const tab = ['kompetisi', 'tim'].includes(rawTab) ? rawTab : 'kompetisi';
  const q = String(req.query.q || '').trim();
  const filterKat = Number(req.query.kategori || 0);
  const page = Math.max(1, Number(req.query.page || 1));

  const katList = [...store.kategori_kompetisi].sort((a, b) => a.nama_kategori.localeCompare(b.nama_kategori));
  const kompetisiOptions = [...store.kompetisi].sort((a, b) => (b.tanggal_mulai || '').localeCompare(a.tanggal_mulai || ''));
  const mahasiswaList = [...store.mahasiswa].sort((a, b) => a.nama.localeCompare(b.nama));
  const dosenList = [...store.dosen].sort((a, b) => a.nama.localeCompare(b.nama));

  let rows: Array<Record<string, unknown>> = [];
  if (tab === 'kompetisi') {
    let items = store.kompetisi.map((k) => {
      const kat = store.kategori_kompetisi.find((c) => c.id_kategori === k.id_kategori);
      const jumlahTim = store.tim_kompetisi.filter((t) => t.id_kompetisi === k.id_kompetisi).length;
      return {
        ...k,
        nama_kategori: kat?.nama_kategori || '-',
        jumlah_tim: jumlahTim,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter(
        (k) => k.nama_lomba.toLowerCase().includes(ql) || (k.penyelenggara || '').toLowerCase().includes(ql)
      );
    }
    if (filterKat > 0) items = items.filter((k) => k.id_kategori === filterKat);
    items.sort((a, b) => (b.tanggal_mulai || '').localeCompare(a.tanggal_mulai || '') || b.id_kompetisi - a.id_kompetisi);
    rows = items;
  } else {
    let items = store.tim_kompetisi.map((tk) => {
      const k = store.kompetisi.find((c) => c.id_kompetisi === tk.id_kompetisi);
      const anggota = store.anggota_tim
        .filter((a) => a.id_tim === tk.id_tim)
        .map((a) => {
          const m = store.mahasiswa.find((x) => x.nim === a.nim);
          return `${a.nama_anggota || m?.nama || a.nim} (${a.posisi || 'Anggota'})`;
        })
        .join(', ');
      const pendamping = store.dosen_pendamping
        .filter((dp) => dp.id_tim === tk.id_tim)
        .map((dp) => store.dosen.find((d) => d.nidn === dp.nidn)?.nama || dp.nidn)
        .join(', ');
      const hasil = [...store.hasil_kompetisi]
        .filter((h) => h.id_tim === tk.id_tim)
        .sort((a, b) => b.id_hasil - a.id_hasil)[0];
      return {
        ...tk,
        nama_lomba: k?.nama_lomba || '-',
        anggota: anggota || null,
        pendamping: pendamping || null,
        peringkat: hasil?.peringkat || null,
        status_menang: hasil ? hasil.status_menang : 0,
      };
    });
    if (q !== '') {
      const ql = q.toLowerCase();
      items = items.filter((r) => r.nama_tim.toLowerCase().includes(ql) || r.nama_lomba.toLowerCase().includes(ql));
    }
    items.sort((a, b) => b.id_tim - a.id_tim);
    rows = items;
  }

  const pagination = paginateArray(rows, page, 10);

  res.render('pages/kompetisi', {
    pageTitle: 'Kompetisi Mahasiswa',
    activePage: 'kompetisi',
    breadcrumbs: [
      { label: 'Akademik', url: null },
      { label: 'Kompetisi Mahasiswa', url: null },
    ],
    tab,
    q,
    filterKat,
    katList,
    kompetisiOptions,
    mahasiswaList,
    dosenList,
    pagination,
    rows: pagination.rows,
    todayDate: todaySql(),
  });
});

academicRouter.post(['/pages/kompetisi', '/pages/kompetisi.php'], requireLogin, verifyCsrfMiddleware, (req, res) => {
  const user = currentUser(req)!;
  const canEdit = isEditorUser(req);
  const action = String(req.body.action || '');
  let targetTab = String(req.body.tab || req.query.tab || 'kompetisi');

  try {
    if (action === 'save_kompetisi') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat mengelola data kompetisi.');
      const id = Number(req.body.id || 0);
      const idKat = Number(req.body.id_kategori || 0);
      const nama = String(req.body.nama_lomba || '').trim();
      const penyelenggara = String(req.body.penyelenggara || '').trim() || null;
      const mulai = String(req.body.tanggal_mulai || todaySql()).trim() || null;
      if (!nama || idKat <= 0) throw new Error('Nama lomba dan kategori wajib diisi.');

      if (id > 0) {
        const k = store.kompetisi.find((x) => x.id_kompetisi === id);
        if (k) {
          k.id_kategori = idKat;
          k.nama_lomba = nama;
          k.penyelenggara = penyelenggara;
          k.tanggal_mulai = mulai;
        }
        setFlash(req, 'success', 'Data kompetisi berhasil diperbarui.');
      } else {
        store.kompetisi.push({
          id_kompetisi: nextId('kompetisi'),
          id_kategori: idKat,
          nama_lomba: nama,
          penyelenggara,
          tanggal_mulai: mulai,
        });
        setFlash(req, 'success', 'Kompetisi baru berhasil ditambahkan.');
      }
    } else if (action === 'delete_kompetisi') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus data kompetisi.');
      const id = Number(req.body.id || 0);
      const idx = store.kompetisi.findIndex((k) => k.id_kompetisi === id);
      if (idx >= 0) store.kompetisi.splice(idx, 1);
      setFlash(req, 'success', 'Data kompetisi berhasil dihapus.');
    } else if (action === 'save_tim') {
      const idKomp = Number(req.body.id_kompetisi || 0);
      const namaTim = String(req.body.nama_tim || '').trim();
      const resolved = resolveMahasiswaInput({
        nim: req.body.nim_ketua,
        nama: req.body.nama_ketua,
        defaultNama: !canEdit ? user.nama_lengkap : undefined,
        defaultEmail: !canEdit ? user.email : null,
      });
      const nidnPendamping = String(req.body.nidn_pendamping || '').trim();
      if (idKomp <= 0 || !namaTim || !resolved.nama) throw new Error('Kompetisi, nama tim, dan nama ketua tim wajib diisi.');
      const idTim = nextId('tim_kompetisi');
      store.tim_kompetisi.push({ id_tim: idTim, id_kompetisi: idKomp, nama_tim: namaTim });
      store.anggota_tim.push({
        id_anggota: nextId('anggota_tim'),
        id_tim: idTim,
        nim: resolved.nim || '-',
        nama_anggota: resolved.nama,
        posisi: 'Ketua',
      });
      if (nidnPendamping !== '') {
        store.dosen_pendamping.push({ id_pendamping: nextId('dosen_pendamping'), id_tim: idTim, nidn: nidnPendamping });
      }
      setFlash(req, 'success', `Tim ${namaTim} berhasil didaftarkan.`);
      targetTab = 'tim';
    } else if (action === 'save_hasil') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menginput capaian hasil kompetisi.');
      const idTim = Number(req.body.id_tim || 0);
      const peringkat = String(req.body.peringkat || '').trim();
      const statusMenang = Number(req.body.status_menang || 0);
      if (idTim <= 0 || !peringkat) throw new Error('Tim dan peringkat wajib diisi.');
      const existing = store.hasil_kompetisi.find((h) => h.id_tim === idTim);
      if (existing) {
        existing.peringkat = peringkat;
        existing.status_menang = statusMenang;
      } else {
        store.hasil_kompetisi.push({ id_hasil: nextId('hasil_kompetisi'), id_tim: idTim, peringkat, status_menang: statusMenang });
      }
      setFlash(req, 'success', 'Capaian hasil kompetisi berhasil disimpan.');
      targetTab = 'tim';
    } else if (action === 'delete_tim') {
      if (!canEdit) throw new Error('Akses ditolak. Hanya Administrator, Pengelola Prodi, atau Dosen yang dapat menghapus tim kompetisi.');
      const idTim = Number(req.body.id || 0);
      for (let i = store.hasil_kompetisi.length - 1; i >= 0; i--) {
        if (store.hasil_kompetisi[i].id_tim === idTim) store.hasil_kompetisi.splice(i, 1);
      }
      for (let i = store.dosen_pendamping.length - 1; i >= 0; i--) {
        if (store.dosen_pendamping[i].id_tim === idTim) store.dosen_pendamping.splice(i, 1);
      }
      for (let i = store.anggota_tim.length - 1; i >= 0; i--) {
        if (store.anggota_tim[i].id_tim === idTim) store.anggota_tim.splice(i, 1);
      }
      const idx = store.tim_kompetisi.findIndex((t) => t.id_tim === idTim);
      if (idx >= 0) store.tim_kompetisi.splice(idx, 1);
      setFlash(req, 'success', 'Tim kompetisi berhasil dihapus.');
      targetTab = 'tim';
    }
  } catch (err) {
    setFlash(req, 'danger', 'Operasi gagal: ' + (err instanceof Error ? err.message : String(err)));
  }

  return req.session.save(() => res.redirect(`/pages/kompetisi.php?tab=${encodeURIComponent(targetTab)}`));
});
