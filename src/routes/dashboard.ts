import { Router } from 'express';
import { store } from '../data/store.js';
import { currentUser, isAdminUser, isEditorUser, requireLogin } from '../middleware/auth.js';
import { formatTanggal } from '../utils/helpers.js';

export const dashboardRouter = Router();

dashboardRouter.get(['/', '/index.php'], requireLogin, (req, res) => {
  const user = currentUser(req)!;
  const uid = user.id_pengguna;
  const isAdmin = isAdminUser(req);
  const isEditor = isEditorUser(req);

  const pageTitle = isAdmin
    ? 'Dashboard Administrator'
    : isEditor
      ? 'Dashboard Dosen & Akademik'
      : 'Portal Akademik';
  const activePage = 'dashboard';
  const breadcrumbs = [{ label: pageTitle, url: null }];

  const pengumumanList = [...store.pengumuman]
    .sort((a, b) => (b.tanggal_publikasi || '').localeCompare(a.tanggal_publikasi || '') || b.id_pengumuman - a.id_pengumuman)
    .slice(0, 4)
    .map((pg) => {
      const pr = store.prodi.find((p) => p.id_prodi === pg.id_prodi);
      return { ...pg, nama_prodi: pr?.nama_prodi || '-' };
    });

  const jadwalBimbingan = store.booking_bimbingan
    .filter((bb) => bb.status_booking === 'Menunggu' || bb.status_booking === 'Disetujui')
    .sort((a, b) => a.waktu_booking.localeCompare(b.waktu_booking))
    .slice(0, 4)
    .map((bb) => {
      const sk = store.skripsi.find((s) => s.id_skripsi === bb.id_skripsi);
      const m = sk ? store.mahasiswa.find((x) => x.nim === sk.nim) : undefined;
      const d = store.dosen.find((x) => x.nidn === bb.nidn);
      return {
        id_booking: bb.id_booking,
        waktu_booking: bb.waktu_booking,
        status_booking: bb.status_booking,
        judul: sk?.judul || '-',
        nama_mahasiswa: sk?.nama_mahasiswa || m?.nama || '-',
        nim: m?.nim || sk?.nim || '-',
        nama_dosen: d?.nama || '-',
      };
    });

  if (isEditor) {
    const totalMahasiswa = store.mahasiswa.length;
    const totalDosen = store.dosen.length;
    const skripsiAktif = store.skripsi.filter((s) => s.status !== 'Selesai').length;
    const pengajuanMenunggu = store.permintaan_layanan.filter(
      (p) => p.status === 'Menunggu Persetujuan' || p.status === 'Memerlukan Perbaikan'
    ).length;
    const kompetisiTotal = store.kompetisi.length;

    const statusOrder: Array<'Diajukan' | 'Berjalan' | 'Revisi' | 'Selesai'> = ['Diajukan', 'Berjalan', 'Revisi', 'Selesai'];
    const skripsiStatusData = statusOrder.map((st) => store.skripsi.filter((s) => s.status === st).length);
    const totalSkripsi = skripsiStatusData.reduce((a, b) => a + b, 0);

    // Activity chart grouping by date
    const dateSet = new Set<string>();
    store.bimbingan.forEach((b) => dateSet.add(b.tanggal.slice(0, 10)));
    store.pengajuan_validasi.forEach((v) => dateSet.add(v.tanggal_pengajuan.slice(0, 10)));
    store.peminjaman.forEach((p) => dateSet.add(p.tanggal_pinjam.slice(0, 10)));

    const sortedDates = Array.from(dateSet).sort().slice(-8);
    const actLabels = sortedDates.map((d) => formatTanggal(d));
    const actBimbingan = sortedDates.map((d) => store.bimbingan.filter((b) => b.tanggal.slice(0, 10) === d).length);
    const actValidasi = sortedDates.map((d) => store.pengajuan_validasi.filter((v) => v.tanggal_pengajuan.slice(0, 10) === d).length);
    const actPinjam = sortedDates.map((d) => store.peminjaman.filter((p) => p.tanggal_pinjam.slice(0, 10) === d).length);

    const totalTimKompetisi = store.tim_kompetisi.length;
    const totalPesertaTim = new Set(store.anggota_tim.map((a) => a.nim)).size;
    const totalMenang = store.hasil_kompetisi.filter((h) => h.status_menang === 1).length;

    const kompetisiByKategori = store.kategori_kompetisi
      .map((kk) => {
        const compIds = new Set(store.kompetisi.filter((k) => k.id_kategori === kk.id_kategori).map((k) => k.id_kompetisi));
        const teams = store.tim_kompetisi.filter((tk) => compIds.has(tk.id_kompetisi));
        const teamIds = new Set(teams.map((t) => t.id_tim));
        const jmlJuara = store.hasil_kompetisi.filter((h) => teamIds.has(h.id_tim) && h.status_menang === 1).length;
        return {
          nama_kategori: kk.nama_kategori,
          jml_tim: teams.length,
          jml_juara: jmlJuara,
        };
      })
      .sort((a, b) => b.jml_tim - a.jml_tim || a.nama_kategori.localeCompare(b.nama_kategori));

    const prestasiTerbaru = [...store.hasil_kompetisi]
      .sort((a, b) => b.status_menang - a.status_menang || b.id_hasil - a.id_hasil)
      .slice(0, 4)
      .map((hk) => {
        const tk = store.tim_kompetisi.find((t) => t.id_tim === hk.id_tim);
        const k = tk ? store.kompetisi.find((c) => c.id_kompetisi === tk.id_kompetisi) : undefined;
        return {
          nama_tim: tk?.nama_tim || '-',
          nama_lomba: k?.nama_lomba || '-',
          peringkat: hk.peringkat || '-',
          status_menang: hk.status_menang,
        };
      });

    const statusPriority: Record<string, number> = {
      'Menunggu Persetujuan': 1,
      'Memerlukan Perbaikan': 2,
      'Sedang Ditinjau': 3,
      Disetujui: 4,
      Selesai: 5,
      Ditolak: 6,
    };

    const antreanPengajuan = [...store.permintaan_layanan]
      .sort(
        (a, b) =>
          (statusPriority[a.status] || 99) - (statusPriority[b.status] || 99) ||
          b.created_at.localeCompare(a.created_at)
      )
      .slice(0, 5);

    const logTerbaru = [...store.log_aktivitas]
      .sort((a, b) => b.id_log - a.id_log)
      .slice(0, 6);

    const chartPayload = {
      actLabels,
      actBimbingan,
      actValidasi,
      actPinjam,
      skripsiLabels: statusOrder,
      skripsiData: skripsiStatusData,
      compLabels: kompetisiByKategori.map((r) => r.nama_kategori),
      compTim: kompetisiByKategori.map((r) => r.jml_tim),
      compJuara: kompetisiByKategori.map((r) => r.jml_juara),
    };

    return res.render('index', {
      pageTitle,
      activePage,
      breadcrumbs,
      isAdmin,
      isEditor: true,
      pengumumanList,
      jadwalBimbingan,
      totalMahasiswa,
      totalDosen,
      skripsiAktif,
      totalSkripsi,
      pengajuanMenunggu,
      kompetisiTotal,
      skripsiStatusLabels: statusOrder,
      skripsiStatusData,
      totalTimKompetisi,
      totalPesertaTim,
      totalMenang,
      prestasiTerbaru,
      antreanPengajuan,
      logTerbaru,
      chartPayload,
    });
  }

  // Student / Dosen Portal
  const myRequests = store.permintaan_layanan.filter((p) => p.id_pengguna === uid);
  const myTotal = myRequests.length;
  const myMenunggu = myRequests.filter((p) => p.status === 'Menunggu Persetujuan' || p.status === 'Sedang Ditinjau').length;
  const myPerbaikan = myRequests.filter((p) => p.status === 'Memerlukan Perbaikan').length;
  const mySelesai = myRequests.filter((p) => p.status === 'Disetujui' || p.status === 'Selesai').length;
  const myPengajuan = [...myRequests].sort((a, b) => b.updated_at.localeCompare(a.updated_at)).slice(0, 6);
  const myNotifs = store.notifikasi_sistem
    .filter((n) => n.id_pengguna_tujuan === uid)
    .sort((a, b) => b.id_notifikasi - a.id_notifikasi)
    .slice(0, 5);

  return res.render('index', {
    pageTitle,
    activePage,
    breadcrumbs,
    isAdmin: false,
    isEditor: false,
    pengumumanList,
    jadwalBimbingan,
    myTotal,
    myMenunggu,
    myPerbaikan,
    mySelesai,
    myPengajuan,
    myNotifs,
  });
});
