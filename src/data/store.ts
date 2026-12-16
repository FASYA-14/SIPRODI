import {
  hydrateUploadFromDisk,
  loadPersistedData,
  savePersistedData,
  writeUploadToDisk,
  type PersistedUploadMeta,
} from '../utils/persistence.js';

export interface Prodi {
  id_prodi: number;
  nama_prodi: string;
  jenjang: string;
}

export interface Mahasiswa {
  nim: string;
  id_prodi: number;
  nama: string;
  email: string | null;
  angkatan: number;
}

export interface Dosen {
  nidn: string;
  id_prodi: number;
  nama: string;
  email: string | null;
}

export interface Pengguna {
  id_pengguna: number;
  username: string;
  password: string;
  nim: string | null;
  nidn: string | null;
}

export interface Peran {
  id_peran: number;
  nama_peran: string;
}

export interface PenggunaPeran {
  id_pengguna_peran: number;
  id_pengguna: number;
  id_peran: number;
}

export interface AkunAuth {
  id_auth: number;
  id_pengguna: number;
  email: string;
  nama_tampilan: string | null;
  email_verified_at: string | null;
  verification_token: string | null;
  reset_token_hash: string | null;
  reset_expires_at: string | null;
  is_active: number;
  last_login_at: string | null;
  created_at: string;
  firebase_uid?: string | null;
  auth_provider?: 'password' | 'google';
}

export interface TopikSkripsi {
  id_topik: number;
  nama_topik: string;
}

export interface Skripsi {
  id_skripsi: number;
  nim: string;
  nama_mahasiswa?: string | null;
  id_topik: number;
  judul: string;
  status: 'Diajukan' | 'Berjalan' | 'Revisi' | 'Selesai';
  target_selesai: string | null;
}

export interface DosenPembimbing {
  id_pembimbing: number;
  id_skripsi: number;
  nidn: string;
  jenis_pembimbing: 'Pembimbing 1' | 'Pembimbing 2';
}

export interface Bimbingan {
  id_bimbingan: number;
  id_skripsi: number;
  tanggal: string;
  progres: string | null;
  catatan: string | null;
}

export interface RevisiSkripsi {
  id_revisi: number;
  id_bimbingan: number;
  deskripsi_revisi: string;
  status_revisi: 'Belum' | 'Proses' | 'Selesai';
}

export interface BookingBimbingan {
  id_booking: number;
  id_skripsi: number;
  nidn: string;
  waktu_booking: string;
  status_booking: 'Menunggu' | 'Disetujui' | 'Ditolak' | 'Selesai';
}

export interface JenisValidasi {
  id_jenis: number;
  nama_validasi: string;
}

export interface PengajuanValidasi {
  id_pengajuan: number;
  nim: string;
  nama_mahasiswa?: string | null;
  id_jenis_validasi: number;
  tanggal_pengajuan: string;
  status: 'Diajukan' | 'Diproses' | 'Disetujui' | 'Ditolak';
}

export interface DokumenValidasi {
  id_dokumen: number;
  id_pengajuan: number;
  nama_file: string;
}

export interface PenugasanValidator {
  id_penugasan: number;
  id_pengajuan: number;
  nidn: string;
  tanggal_penugasan: string | null;
}

export interface HasilValidasi {
  id_hasil: number;
  id_penugasan: number;
  hasil: 'Layak' | 'Revisi' | 'Tidak Layak';
  catatan: string | null;
}

export interface KategoriKompetisi {
  id_kategori: number;
  nama_kategori: string;
}

export interface Kompetisi {
  id_kompetisi: number;
  id_kategori: number;
  nama_lomba: string;
  penyelenggara: string | null;
  tanggal_mulai: string | null;
}

export interface TimKompetisi {
  id_tim: number;
  id_kompetisi: number;
  nama_tim: string;
}

export interface AnggotaTim {
  id_anggota: number;
  id_tim: number;
  nim: string;
  nama_anggota?: string | null;
  posisi: string | null;
}

export interface DosenPendamping {
  id_pendamping: number;
  id_tim: number;
  nidn: string;
}

export interface HasilKompetisi {
  id_hasil: number;
  id_tim: number;
  peringkat: string | null;
  status_menang: number;
}

export interface KategoriBarang {
  id_kategori: number;
  nama_kategori: string;
}

export interface Inventaris {
  id_barang: number;
  id_kategori: number;
  nama_barang: string;
  kode_barang: string;
  kondisi: 'Baik' | 'Perlu Perbaikan' | 'Rusak';
}

export interface Peminjaman {
  id_peminjaman: number;
  nim: string;
  nama_peminjam?: string | null;
  tanggal_pinjam: string;
  status_peminjaman: 'Diajukan' | 'Disetujui' | 'Ditolak' | 'Dikembalikan';
}

export interface DetailPeminjaman {
  id_detail: number;
  id_peminjaman: number;
  id_barang: number;
  jumlah_pinjam: number;
}

export interface Pengembalian {
  id_pengembalian: number;
  id_peminjaman: number;
  tanggal_kembali: string;
}

export interface LaporanKerusakan {
  id_laporan: number;
  id_barang: number;
  nim: string;
  nama_pelapor?: string | null;
  deskripsi: string;
  tanggal_laporan: string;
}

export interface Perbaikan {
  id_perbaikan: number;
  id_laporan: number;
  tindakan: string;
  tanggal_perbaikan: string | null;
}

export interface PeriodeAkreditasi {
  id_periode: number;
  id_prodi: number;
  nama_periode: string;
  tanggal_mulai: string | null;
  tanggal_selesai: string | null;
}

export interface KriteriaAkreditasi {
  id_kriteria: number;
  nama_kriteria: string;
}

export interface BuktiAkreditasi {
  id_bukti: number;
  id_periode: number;
  id_kriteria: number;
  nama_bukti: string;
}

export interface PenelitianDosen {
  id_penelitian: number;
  nidn: string;
  judul_penelitian: string;
  tahun: number | null;
}

export interface Publikasi {
  id_publikasi: number;
  id_penelitian: number;
  nama_jurnal: string;
  tahun: number | null;
}

export interface DataKelulusan {
  id_kelulusan: number;
  nim: string;
  nama_mahasiswa?: string | null;
  id_periode: number;
  tanggal_lulus: string;
  lama_studi: number;
}

export interface KegiatanProdi {
  id_kegiatan: number;
  id_prodi: number;
  nama_kegiatan: string;
  tanggal_kegiatan: string | null;
  deskripsi: string | null;
}

export interface Pengumuman {
  id_pengumuman: number;
  id_prodi: number;
  judul: string;
  isi: string | null;
  tanggal_publikasi: string | null;
}

export type StatusPermintaan =
  | 'Menunggu Persetujuan'
  | 'Sedang Ditinjau'
  | 'Memerlukan Perbaikan'
  | 'Disetujui'
  | 'Ditolak'
  | 'Selesai';

export interface PermintaanLayanan {
  id_permintaan: number;
  id_pengguna: number;
  nama_pemohon: string;
  email_pemohon: string;
  jenis_layanan: string;
  judul_permintaan: string;
  deskripsi: string;
  lampiran_nama: string | null;
  lampiran_path: string | null;
  status: StatusPermintaan;
  catatan_admin: string | null;
  diproses_oleh: number | null;
  created_at: string;
  updated_at: string;
}

export interface RiwayatPermintaan {
  id_riwayat: number;
  id_permintaan: number;
  id_aktor: number | null;
  nama_aktor: string;
  aksi: string;
  status_sebelum: string | null;
  status_sesudah: string;
  catatan: string | null;
  created_at: string;
}

export interface NotifikasiSistem {
  id_notifikasi: number;
  id_pengguna_tujuan: number | null;
  target_role: string | null;
  judul: string;
  pesan: string;
  tautan: string;
  tone: 'info' | 'warning' | 'success' | 'danger';
  is_read: number;
  created_at: string;
}

export interface LogAktivitas {
  id_log: number;
  id_pengguna: number | null;
  nama_aktor: string;
  peran_aktor: string;
  aktivitas: string;
  detail: string | null;
  ip_address: string | null;
  created_at: string;
}

export interface UploadedFileEntry {
  name: string;
  mime: string;
  buffer: Buffer;
}

export interface GoogleOAuthConfig {
  client_id: string;
  client_secret: string;
  redirect_uri: string;
}

export interface SmtpConfig {
  enabled: boolean;
  host: string;
  port: number;
  encryption: 'tls' | 'ssl' | 'none';
  username: string;
  password: string;
  from_email: string;
  from_name: string;
  admin_notify_email: string;
}

export const store = {
  prodi: [
    { id_prodi: 1, nama_prodi: 'Pendidikan Ilmu Komputer', jenjang: 'S1' },
    { id_prodi: 2, nama_prodi: 'Ilmu Komputer', jenjang: 'S1' },
    { id_prodi: 3, nama_prodi: 'Pendidikan Multimedia', jenjang: 'S1' },
    { id_prodi: 4, nama_prodi: 'Pendidikan Teknologi Informasi', jenjang: 'S1' },
    { id_prodi: 5, nama_prodi: 'Teknik Informatika', jenjang: 'S1' },
  ] as Prodi[],

  mahasiswa: [
    { nim: '2502231', id_prodi: 1, nama: 'Yahfasyat Asabir Abuya', email: 'yahfasyat@example.com', angkatan: 2025 },
    { nim: '2502232', id_prodi: 1, nama: 'Nadia Putri', email: 'nadia@example.com', angkatan: 2025 },
    { nim: '2502233', id_prodi: 2, nama: 'Rizky Ramadhan', email: 'rizky@example.com', angkatan: 2025 },
    { nim: '2402201', id_prodi: 1, nama: 'Alya Safitri', email: 'alya@example.com', angkatan: 2024 },
    { nim: '2402202', id_prodi: 2, nama: 'Fajar Maulana', email: 'fajar@example.com', angkatan: 2024 },
    { nim: '2402203', id_prodi: 3, nama: 'Dinda Maharani', email: 'dinda@example.com', angkatan: 2024 },
    { nim: '2302101', id_prodi: 1, nama: 'Rafi Hidayat', email: 'rafi@example.com', angkatan: 2023 },
    { nim: '2302102', id_prodi: 2, nama: 'Salsa Nabila', email: 'salsa@example.com', angkatan: 2023 },
    { nim: '2302103', id_prodi: 3, nama: 'Dimas Pratama', email: 'dimas@example.com', angkatan: 2023 },
    { nim: '2302104', id_prodi: 4, nama: 'Naufal Akbar', email: 'naufal@example.com', angkatan: 2023 },
    { nim: '2302105', id_prodi: 5, nama: 'Intan Permata', email: 'intan@example.com', angkatan: 2023 },
    { nim: '2402204', id_prodi: 4, nama: 'Bagas Saputra', email: 'bagas@example.com', angkatan: 2024 },
    { nim: '2402205', id_prodi: 5, nama: 'Citra Lestari', email: 'citra@example.com', angkatan: 2024 },
    { nim: '2502234', id_prodi: 3, nama: 'Raka Firmansyah', email: 'raka@example.com', angkatan: 2025 },
    { nim: '2502235', id_prodi: 4, nama: 'Putri Amelia', email: 'putri@example.com', angkatan: 2025 },
    { nim: '2502236', id_prodi: 5, nama: 'Ilham Fauzi', email: 'ilham@example.com', angkatan: 2025 },
    { nim: '2302106', id_prodi: 1, nama: 'Kevin Wijaya', email: 'kevin@example.com', angkatan: 2023 },
    { nim: '2302107', id_prodi: 2, nama: 'Mira Anggraini', email: 'mira@example.com', angkatan: 2023 },
    { nim: '2402206', id_prodi: 3, nama: 'Tegar Nugraha', email: 'tegar@example.com', angkatan: 2024 },
    { nim: '2402207', id_prodi: 4, nama: 'Nisa Aulia', email: 'nisa@example.com', angkatan: 2024 },
  ] as Mahasiswa[],

  dosen: [
    { nidn: '001001', id_prodi: 1, nama: 'Dr. Ahmad Yudi', email: 'ahmadyudi@example.com' },
    { nidn: '001002', id_prodi: 1, nama: 'Dr. Siti Rahma', email: 'sitirahma@example.com' },
    { nidn: '001003', id_prodi: 2, nama: 'R. Budi Santoso', email: 'budisantoso@example.com' },
    { nidn: '001004', id_prodi: 3, nama: 'Dra. Lina Marlina', email: 'linamarlina@example.com' },
    { nidn: '001005', id_prodi: 4, nama: 'D. Arif Setiawan', email: 'arifsetiawan@example.com' },
    { nidn: '001006', id_prodi: 5, nama: 'Maya Puspita', email: 'mayapuspita@example.com' },
    { nidn: '001007', id_prodi: 2, nama: 'Dedi Kurniawan', email: 'dedik@example.com' },
    { nidn: '001008', id_prodi: 3, nama: 'Nina Kartika', email: 'ninak@example.com' },
  ] as Dosen[],

  pengguna: [
    { id_pengguna: 1, username: 'admin_siprodi', password: 'password', nim: null, nidn: null },
    { id_pengguna: 2, username: 'yahfasyat', password: 'password', nim: '2502231', nidn: null },
    { id_pengguna: 3, username: 'nadia', password: 'password', nim: '2502232', nidn: null },
    { id_pengguna: 4, username: 'rizky', password: 'password', nim: '2502233', nidn: null },
    { id_pengguna: 5, username: 'dosen_yudi', password: 'password', nim: null, nidn: '001001' },
    { id_pengguna: 6, username: 'dosen_siti', password: 'password', nim: null, nidn: '001002' },
    { id_pengguna: 7, username: 'dosen_budi', password: 'password', nim: null, nidn: '001003' },
    { id_pengguna: 8, username: 'operator', password: 'password', nim: null, nidn: null },
  ] as Pengguna[],

  peran: [
    { id_peran: 1, nama_peran: 'Administrator' },
    { id_peran: 2, nama_peran: 'Mahasiswa' },
    { id_peran: 3, nama_peran: 'Dosen' },
    { id_peran: 4, nama_peran: 'Pengelola Prodi' },
    { id_peran: 5, nama_peran: 'Validator' },
  ] as Peran[],

  pengguna_peran: [
    { id_pengguna_peran: 1, id_pengguna: 1, id_peran: 1 },
    { id_pengguna_peran: 2, id_pengguna: 2, id_peran: 2 },
    { id_pengguna_peran: 3, id_pengguna: 3, id_peran: 2 },
    { id_pengguna_peran: 4, id_pengguna: 4, id_peran: 2 },
    { id_pengguna_peran: 5, id_pengguna: 5, id_peran: 3 },
    { id_pengguna_peran: 6, id_pengguna: 6, id_peran: 3 },
    { id_pengguna_peran: 7, id_pengguna: 7, id_peran: 3 },
    { id_pengguna_peran: 8, id_pengguna: 8, id_peran: 4 },
  ] as PenggunaPeran[],

  akun_auth: [
    { id_auth: 1, id_pengguna: 1, email: 'admin@siprodi.upi.edu', nama_tampilan: 'Administrator SIPRODI', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: '2026-12-16 08:30:00', created_at: '2026-12-01 08:00:00' },
    { id_auth: 2, id_pengguna: 2, email: 'yahfasyat@example.com', nama_tampilan: 'Yahfasyat Asabir Abuya', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: '2026-12-15 14:20:00', created_at: '2026-12-01 08:00:00' },
    { id_auth: 3, id_pengguna: 3, email: 'nadia@example.com', nama_tampilan: 'Nadia Putri', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: null, created_at: '2026-12-01 08:00:00' },
    { id_auth: 4, id_pengguna: 4, email: 'rizky@example.com', nama_tampilan: 'Rizky Ramadhan', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: null, created_at: '2026-12-01 08:00:00' },
    { id_auth: 5, id_pengguna: 5, email: 'ahmadyudi@example.com', nama_tampilan: 'Dr. Ahmad Yudi', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: null, created_at: '2026-12-01 08:00:00' },
    { id_auth: 6, id_pengguna: 6, email: 'sitirahma@example.com', nama_tampilan: 'Dr. Siti Rahma', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: null, created_at: '2026-12-01 08:00:00' },
    { id_auth: 7, id_pengguna: 7, email: 'budisantoso@example.com', nama_tampilan: 'R. Budi Santoso', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: null, created_at: '2026-12-01 08:00:00' },
    { id_auth: 8, id_pengguna: 8, email: 'operator@siprodi.upi.edu', nama_tampilan: 'Operator Program Studi', email_verified_at: '2026-12-01 08:00:00', verification_token: null, reset_token_hash: null, reset_expires_at: null, is_active: 1, last_login_at: null, created_at: '2026-12-01 08:00:00' },
  ] as AkunAuth[],

  topik_skripsi: [
    { id_topik: 1, nama_topik: 'Sistem Informasi' },
    { id_topik: 2, nama_topik: 'Kecerdasan Buatan' },
    { id_topik: 3, nama_topik: 'Pendidikan Teknologi' },
    { id_topik: 4, nama_topik: 'Data Mining' },
    { id_topik: 5, nama_topik: 'Pengembangan Media' },
  ] as TopikSkripsi[],

  skripsi: [
    { id_skripsi: 1, nim: '2502231', id_topik: 1, judul: 'Sistem Informasi Monitoring Bimbingan Skripsi', status: 'Berjalan', target_selesai: '2027-06-30' },
    { id_skripsi: 2, nim: '2502232', id_topik: 2, judul: 'Implementasi Machine Learning untuk Prediksi Akademik', status: 'Diajukan', target_selesai: '2027-06-30' },
    { id_skripsi: 3, nim: '2502233', id_topik: 3, judul: 'Pengembangan Media Pembelajaran Interaktif', status: 'Revisi', target_selesai: '2027-06-30' },
    { id_skripsi: 4, nim: '2402201', id_topik: 4, judul: 'Analisis Data Akademik Menggunakan Data Mining', status: 'Berjalan', target_selesai: '2027-03-30' },
    { id_skripsi: 5, nim: '2402202', id_topik: 5, judul: 'Pengembangan Media Digital Berbasis Web', status: 'Selesai', target_selesai: '2026-12-30' },
    { id_skripsi: 6, nim: '2402203', id_topik: 1, judul: 'Rancang Bangun Sistem Informasi Laboratorium', status: 'Berjalan', target_selesai: '2027-05-30' },
    { id_skripsi: 7, nim: '2302101', id_topik: 2, judul: 'Sistem Rekomendasi Materi Pembelajaran', status: 'Revisi', target_selesai: '2027-01-30' },
    { id_skripsi: 8, nim: '2302102', id_topik: 3, judul: 'Evaluasi Pembelajaran Berbasis Digital', status: 'Diajukan', target_selesai: '2027-02-28' },
    { id_skripsi: 9, nim: '2302103', id_topik: 4, judul: 'Prediksi Kelulusan Mahasiswa', status: 'Berjalan', target_selesai: '2027-04-30' },
    { id_skripsi: 10, nim: '2302104', id_topik: 5, judul: 'Media Interaktif untuk Pembelajaran Informatika', status: 'Berjalan', target_selesai: '2027-05-30' },
    { id_skripsi: 11, nim: '2302105', id_topik: 1, judul: 'Sistem Informasi Manajemen Kegiatan Prodi', status: 'Selesai', target_selesai: '2026-11-30' },
    { id_skripsi: 12, nim: '2402204', id_topik: 2, judul: 'Klasifikasi Sentimen Ulasan Pembelajaran', status: 'Berjalan', target_selesai: '2027-06-30' },
    { id_skripsi: 13, nim: '2402205', id_topik: 3, judul: 'Pengembangan Modul Digital', status: 'Diajukan', target_selesai: '2027-06-30' },
    { id_skripsi: 14, nim: '2502234', id_topik: 4, judul: 'Klasterisasi Data Prestasi Mahasiswa', status: 'Berjalan', target_selesai: '2027-07-30' },
    { id_skripsi: 15, nim: '2502235', id_topik: 5, judul: 'Pengembangan Aplikasi Edukasi', status: 'Diajukan', target_selesai: '2027-07-30' },
    { id_skripsi: 16, nim: '2502236', id_topik: 1, judul: 'Sistem Informasi Peminjaman Sarana', status: 'Berjalan', target_selesai: '2027-07-30' },
    { id_skripsi: 17, nim: '2302106', id_topik: 2, judul: 'Deteksi Miskonsepsi Berbasis Sistem Cerdas', status: 'Revisi', target_selesai: '2027-02-28' },
    { id_skripsi: 18, nim: '2302107', id_topik: 3, judul: 'Pengembangan Video Pembelajaran', status: 'Selesai', target_selesai: '2026-12-15' },
    { id_skripsi: 19, nim: '2402206', id_topik: 4, judul: 'Analisis Kinerja Akademik', status: 'Berjalan', target_selesai: '2027-03-30' },
    { id_skripsi: 20, nim: '2402207', id_topik: 5, judul: 'Rancang Bangun Portal Informasi Prodi', status: 'Diajukan', target_selesai: '2027-06-30' },
  ] as Skripsi[],

  dosen_pembimbing: [
    { id_pembimbing: 1, id_skripsi: 1, nidn: '001001', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 2, id_skripsi: 2, nidn: '001002', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 3, id_skripsi: 3, nidn: '001003', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 4, id_skripsi: 4, nidn: '001004', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 5, id_skripsi: 5, nidn: '001005', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 6, id_skripsi: 6, nidn: '001006', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 7, id_skripsi: 7, nidn: '001007', jenis_pembimbing: 'Pembimbing 1' },
    { id_pembimbing: 8, id_skripsi: 8, nidn: '001008', jenis_pembimbing: 'Pembimbing 1' },
  ] as DosenPembimbing[],

  bimbingan: [
    { id_bimbingan: 1, id_skripsi: 1, tanggal: '2026-12-01', progres: 'Bab I', catatan: 'Perbaiki latar belakang' },
    { id_bimbingan: 2, id_skripsi: 2, tanggal: '2026-12-02', progres: 'Proposal', catatan: 'Perjelas rumusan masalah' },
    { id_bimbingan: 3, id_skripsi: 3, tanggal: '2026-12-03', progres: 'Bab II', catatan: 'Tambahkan penelitian relevan' },
    { id_bimbingan: 4, id_skripsi: 4, tanggal: '2026-12-04', progres: 'Analisis', catatan: 'Periksa metode penelitian' },
    { id_bimbingan: 5, id_skripsi: 5, tanggal: '2026-12-05', progres: 'Finalisasi', catatan: 'Siapkan berkas sidang' },
    { id_bimbingan: 6, id_skripsi: 6, tanggal: '2026-12-06', progres: 'Bab I', catatan: 'Lengkapi tujuan penelitian' },
    { id_bimbingan: 7, id_skripsi: 7, tanggal: '2026-12-07', progres: 'Bab III', catatan: 'Perjelas alur sistem' },
    { id_bimbingan: 8, id_skripsi: 8, tanggal: '2026-12-08', progres: 'Proposal', catatan: 'Perbaiki instrumen' },
    { id_bimbingan: 9, id_skripsi: 9, tanggal: '2026-12-09', progres: 'Pengujian', catatan: 'Tambah skenario uji' },
    { id_bimbingan: 10, id_skripsi: 10, tanggal: '2026-12-10', progres: 'Bab II', catatan: 'Perbarui referensi' },
    { id_bimbingan: 11, id_skripsi: 11, tanggal: '2026-12-11', progres: 'Finalisasi', catatan: 'Cek format' },
    { id_bimbingan: 12, id_skripsi: 12, tanggal: '2026-12-12', progres: 'Bab I', catatan: 'Perjelas batasan' },
    { id_bimbingan: 13, id_skripsi: 13, tanggal: '2026-12-13', progres: 'Proposal', catatan: 'Tambahkan sumber' },
    { id_bimbingan: 14, id_skripsi: 14, tanggal: '2026-12-14', progres: 'Analisis', catatan: 'Validasi dataset' },
    { id_bimbingan: 15, id_skripsi: 15, tanggal: '2026-12-15', progres: 'Desain', catatan: 'Perbaiki antarmuka' },
    { id_bimbingan: 16, id_skripsi: 16, tanggal: '2026-12-16', progres: 'Bab III', catatan: 'Lengkapi rancangan basis data' },
    { id_bimbingan: 17, id_skripsi: 17, tanggal: '2026-12-17', progres: 'Pengujian', catatan: 'Evaluasi hasil' },
    { id_bimbingan: 18, id_skripsi: 18, tanggal: '2026-12-18', progres: 'Finalisasi', catatan: 'Siapkan dokumentasi' },
    { id_bimbingan: 19, id_skripsi: 19, tanggal: '2026-12-19', progres: 'Analisis', catatan: 'Periksa hasil olah data' },
    { id_bimbingan: 20, id_skripsi: 20, tanggal: '2026-12-20', progres: 'Proposal', catatan: 'Perbaiki sistematika' },
  ] as Bimbingan[],

  revisi_skripsi: [
    { id_revisi: 1, id_bimbingan: 1, deskripsi_revisi: 'Menambahkan data pendukung', status_revisi: 'Proses' },
    { id_revisi: 2, id_bimbingan: 2, deskripsi_revisi: 'Memperjelas variabel penelitian', status_revisi: 'Belum' },
    { id_revisi: 3, id_bimbingan: 3, deskripsi_revisi: 'Menambahkan jurnal terbaru', status_revisi: 'Selesai' },
    { id_revisi: 4, id_bimbingan: 4, deskripsi_revisi: 'Memperbaiki teknik analisis', status_revisi: 'Proses' },
    { id_revisi: 5, id_bimbingan: 5, deskripsi_revisi: 'Menyesuaikan format penulisan', status_revisi: 'Selesai' },
    { id_revisi: 6, id_bimbingan: 6, deskripsi_revisi: 'Melengkapi tujuan penelitian', status_revisi: 'Belum' },
    { id_revisi: 7, id_bimbingan: 7, deskripsi_revisi: 'Memperjelas diagram alur', status_revisi: 'Proses' },
    { id_revisi: 8, id_bimbingan: 8, deskripsi_revisi: 'Merevisi instrumen penelitian', status_revisi: 'Belum' },
    { id_revisi: 9, id_bimbingan: 9, deskripsi_revisi: 'Menambah pengujian sistem', status_revisi: 'Proses' },
    { id_revisi: 10, id_bimbingan: 10, deskripsi_revisi: 'Memperbarui referensi', status_revisi: 'Selesai' },
    { id_revisi: 11, id_bimbingan: 11, deskripsi_revisi: 'Memeriksa konsistensi istilah', status_revisi: 'Selesai' },
    { id_revisi: 12, id_bimbingan: 12, deskripsi_revisi: 'Memperjelas batasan masalah', status_revisi: 'Belum' },
    { id_revisi: 13, id_bimbingan: 13, deskripsi_revisi: 'Menambah landasan teori', status_revisi: 'Proses' },
    { id_revisi: 14, id_bimbingan: 14, deskripsi_revisi: 'Membersihkan dataset', status_revisi: 'Selesai' },
    { id_revisi: 15, id_bimbingan: 15, deskripsi_revisi: 'Memperbaiki tata letak', status_revisi: 'Proses' },
    { id_revisi: 16, id_bimbingan: 16, deskripsi_revisi: 'Menambahkan constraint', status_revisi: 'Belum' },
    { id_revisi: 17, id_bimbingan: 17, deskripsi_revisi: 'Merevisi pembahasan', status_revisi: 'Proses' },
    { id_revisi: 18, id_bimbingan: 18, deskripsi_revisi: 'Melengkapi lampiran', status_revisi: 'Selesai' },
    { id_revisi: 19, id_bimbingan: 19, deskripsi_revisi: 'Menambahkan interpretasi hasil', status_revisi: 'Belum' },
    { id_revisi: 20, id_bimbingan: 20, deskripsi_revisi: 'Memperbaiki daftar pustaka', status_revisi: 'Proses' },
  ] as RevisiSkripsi[],

  booking_bimbingan: [
    { id_booking: 1, id_skripsi: 1, nidn: '001001', waktu_booking: '2026-12-17 09:00:00', status_booking: 'Disetujui' },
    { id_booking: 2, id_skripsi: 2, nidn: '001002', waktu_booking: '2026-12-17 10:00:00', status_booking: 'Menunggu' },
    { id_booking: 3, id_skripsi: 3, nidn: '001003', waktu_booking: '2026-12-17 11:00:00', status_booking: 'Disetujui' },
    { id_booking: 4, id_skripsi: 4, nidn: '001004', waktu_booking: '2026-12-18 09:00:00', status_booking: 'Menunggu' },
    { id_booking: 5, id_skripsi: 5, nidn: '001005', waktu_booking: '2026-12-18 10:00:00', status_booking: 'Selesai' },
    { id_booking: 6, id_skripsi: 6, nidn: '001006', waktu_booking: '2026-12-18 11:00:00', status_booking: 'Disetujui' },
    { id_booking: 7, id_skripsi: 7, nidn: '001007', waktu_booking: '2026-12-19 09:00:00', status_booking: 'Menunggu' },
    { id_booking: 8, id_skripsi: 8, nidn: '001008', waktu_booking: '2026-12-19 10:00:00', status_booking: 'Ditolak' },
    { id_booking: 9, id_skripsi: 9, nidn: '001001', waktu_booking: '2026-12-19 11:00:00', status_booking: 'Disetujui' },
    { id_booking: 10, id_skripsi: 10, nidn: '001002', waktu_booking: '2026-12-20 09:00:00', status_booking: 'Menunggu' },
    { id_booking: 11, id_skripsi: 11, nidn: '001003', waktu_booking: '2026-12-20 10:00:00', status_booking: 'Selesai' },
    { id_booking: 12, id_skripsi: 12, nidn: '001004', waktu_booking: '2026-12-20 11:00:00', status_booking: 'Disetujui' },
    { id_booking: 13, id_skripsi: 13, nidn: '001005', waktu_booking: '2026-12-21 09:00:00', status_booking: 'Menunggu' },
    { id_booking: 14, id_skripsi: 14, nidn: '001006', waktu_booking: '2026-12-21 10:00:00', status_booking: 'Disetujui' },
    { id_booking: 15, id_skripsi: 15, nidn: '001007', waktu_booking: '2026-12-21 11:00:00', status_booking: 'Menunggu' },
    { id_booking: 16, id_skripsi: 16, nidn: '001008', waktu_booking: '2026-12-22 09:00:00', status_booking: 'Disetujui' },
    { id_booking: 17, id_skripsi: 17, nidn: '001001', waktu_booking: '2026-12-22 10:00:00', status_booking: 'Menunggu' },
    { id_booking: 18, id_skripsi: 18, nidn: '001002', waktu_booking: '2026-12-22 11:00:00', status_booking: 'Selesai' },
    { id_booking: 19, id_skripsi: 19, nidn: '001003', waktu_booking: '2026-12-23 09:00:00', status_booking: 'Disetujui' },
    { id_booking: 20, id_skripsi: 20, nidn: '001004', waktu_booking: '2026-12-23 10:00:00', status_booking: 'Menunggu' },
  ] as BookingBimbingan[],

  jenis_validasi: [
    { id_jenis: 1, nama_validasi: 'Validasi Media Pembelajaran' },
    { id_jenis: 2, nama_validasi: 'Validasi Soal' },
    { id_jenis: 3, nama_validasi: 'Validasi Instrumen' },
    { id_jenis: 4, nama_validasi: 'Validasi Modul' },
    { id_jenis: 5, nama_validasi: 'Validasi Materi' },
  ] as JenisValidasi[],

  pengajuan_validasi: [
    { id_pengajuan: 1, nim: '2502231', id_jenis_validasi: 1, tanggal_pengajuan: '2026-12-01', status: 'Diproses' },
    { id_pengajuan: 2, nim: '2502232', id_jenis_validasi: 2, tanggal_pengajuan: '2026-12-02', status: 'Diajukan' },
    { id_pengajuan: 3, nim: '2502233', id_jenis_validasi: 3, tanggal_pengajuan: '2026-12-03', status: 'Disetujui' },
    { id_pengajuan: 4, nim: '2402201', id_jenis_validasi: 4, tanggal_pengajuan: '2026-12-04', status: 'Diproses' },
    { id_pengajuan: 5, nim: '2402202', id_jenis_validasi: 5, tanggal_pengajuan: '2026-12-05', status: 'Ditolak' },
    { id_pengajuan: 6, nim: '2402203', id_jenis_validasi: 1, tanggal_pengajuan: '2026-12-06', status: 'Diajukan' },
    { id_pengajuan: 7, nim: '2302101', id_jenis_validasi: 2, tanggal_pengajuan: '2026-12-07', status: 'Diproses' },
    { id_pengajuan: 8, nim: '2302102', id_jenis_validasi: 3, tanggal_pengajuan: '2026-12-08', status: 'Disetujui' },
    { id_pengajuan: 9, nim: '2302103', id_jenis_validasi: 4, tanggal_pengajuan: '2026-12-09', status: 'Diajukan' },
    { id_pengajuan: 10, nim: '2302104', id_jenis_validasi: 5, tanggal_pengajuan: '2026-12-10', status: 'Diproses' },
    { id_pengajuan: 11, nim: '2302105', id_jenis_validasi: 1, tanggal_pengajuan: '2026-12-11', status: 'Disetujui' },
    { id_pengajuan: 12, nim: '2402204', id_jenis_validasi: 2, tanggal_pengajuan: '2026-12-12', status: 'Diajukan' },
    { id_pengajuan: 13, nim: '2402205', id_jenis_validasi: 3, tanggal_pengajuan: '2026-12-13', status: 'Diproses' },
    { id_pengajuan: 14, nim: '2502234', id_jenis_validasi: 4, tanggal_pengajuan: '2026-12-14', status: 'Disetujui' },
    { id_pengajuan: 15, nim: '2502235', id_jenis_validasi: 5, tanggal_pengajuan: '2026-12-15', status: 'Diajukan' },
    { id_pengajuan: 16, nim: '2502236', id_jenis_validasi: 1, tanggal_pengajuan: '2026-12-16', status: 'Diproses' },
    { id_pengajuan: 17, nim: '2302106', id_jenis_validasi: 2, tanggal_pengajuan: '2026-12-17', status: 'Diajukan' },
    { id_pengajuan: 18, nim: '2302107', id_jenis_validasi: 3, tanggal_pengajuan: '2026-12-18', status: 'Disetujui' },
    { id_pengajuan: 19, nim: '2402206', id_jenis_validasi: 4, tanggal_pengajuan: '2026-12-19', status: 'Diproses' },
    { id_pengajuan: 20, nim: '2402207', id_jenis_validasi: 5, tanggal_pengajuan: '2026-12-20', status: 'Diajukan' },
  ] as PengajuanValidasi[],

  dokumen_validasi: [
    { id_dokumen: 1, id_pengajuan: 1, nama_file: 'media_interaktif.pdf' },
    { id_dokumen: 2, id_pengajuan: 2, nama_file: 'soal_pretest.pdf' },
    { id_dokumen: 3, id_pengajuan: 3, nama_file: 'instrumen_penelitian.pdf' },
    { id_dokumen: 4, id_pengajuan: 4, nama_file: 'modul_ajar.pdf' },
    { id_dokumen: 5, id_pengajuan: 5, nama_file: 'materi_pembelajaran.pdf' },
    { id_dokumen: 6, id_pengajuan: 6, nama_file: 'media_video.pdf' },
    { id_dokumen: 7, id_pengajuan: 7, nama_file: 'soal_posttest.pdf' },
    { id_dokumen: 8, id_pengajuan: 8, nama_file: 'lembar_observasi.pdf' },
    { id_dokumen: 9, id_pengajuan: 9, nama_file: 'modul_digital.pdf' },
    { id_dokumen: 10, id_pengajuan: 10, nama_file: 'materi_informatika.pdf' },
    { id_dokumen: 11, id_pengajuan: 11, nama_file: 'media_animasi.pdf' },
    { id_dokumen: 12, id_pengajuan: 12, nama_file: 'soal_evaluasi.pdf' },
    { id_dokumen: 13, id_pengajuan: 13, nama_file: 'instrumen_angket.pdf' },
    { id_dokumen: 14, id_pengajuan: 14, nama_file: 'modul_interaktif.pdf' },
    { id_dokumen: 15, id_pengajuan: 15, nama_file: 'materi_data.pdf' },
    { id_dokumen: 16, id_pengajuan: 16, nama_file: 'media_web.pdf' },
    { id_dokumen: 17, id_pengajuan: 17, nama_file: 'soal_diagnostik.pdf' },
    { id_dokumen: 18, id_pengajuan: 18, nama_file: 'lembar_validasi.pdf' },
    { id_dokumen: 19, id_pengajuan: 19, nama_file: 'modul_proyek.pdf' },
    { id_dokumen: 20, id_pengajuan: 20, nama_file: 'materi_kuliah.pdf' },
  ] as DokumenValidasi[],

  penugasan_validator: [
    { id_penugasan: 1, id_pengajuan: 1, nidn: '001001', tanggal_penugasan: '2026-12-02' },
    { id_penugasan: 2, id_pengajuan: 2, nidn: '001002', tanggal_penugasan: '2026-12-03' },
    { id_penugasan: 3, id_pengajuan: 3, nidn: '001003', tanggal_penugasan: '2026-12-04' },
    { id_penugasan: 4, id_pengajuan: 4, nidn: '001004', tanggal_penugasan: '2026-12-05' },
    { id_penugasan: 5, id_pengajuan: 5, nidn: '001005', tanggal_penugasan: '2026-12-06' },
    { id_penugasan: 6, id_pengajuan: 6, nidn: '001006', tanggal_penugasan: '2026-12-07' },
    { id_penugasan: 7, id_pengajuan: 7, nidn: '001007', tanggal_penugasan: '2026-12-08' },
    { id_penugasan: 8, id_pengajuan: 8, nidn: '001008', tanggal_penugasan: '2026-12-09' },
    { id_penugasan: 9, id_pengajuan: 9, nidn: '001001', tanggal_penugasan: '2026-12-10' },
    { id_penugasan: 10, id_pengajuan: 10, nidn: '001002', tanggal_penugasan: '2026-12-11' },
    { id_penugasan: 11, id_pengajuan: 11, nidn: '001003', tanggal_penugasan: '2026-12-12' },
    { id_penugasan: 12, id_pengajuan: 12, nidn: '001004', tanggal_penugasan: '2026-12-13' },
    { id_penugasan: 13, id_pengajuan: 13, nidn: '001005', tanggal_penugasan: '2026-12-14' },
    { id_penugasan: 14, id_pengajuan: 14, nidn: '001006', tanggal_penugasan: '2026-12-15' },
    { id_penugasan: 15, id_pengajuan: 15, nidn: '001007', tanggal_penugasan: '2026-12-16' },
    { id_penugasan: 16, id_pengajuan: 16, nidn: '001008', tanggal_penugasan: '2026-12-17' },
    { id_penugasan: 17, id_pengajuan: 17, nidn: '001001', tanggal_penugasan: '2026-12-18' },
    { id_penugasan: 18, id_pengajuan: 18, nidn: '001002', tanggal_penugasan: '2026-12-19' },
    { id_penugasan: 19, id_pengajuan: 19, nidn: '001003', tanggal_penugasan: '2026-12-20' },
    { id_penugasan: 20, id_pengajuan: 20, nidn: '001004', tanggal_penugasan: '2026-12-21' },
  ] as PenugasanValidator[],

  hasil_validasi: [
    { id_hasil: 1, id_penugasan: 1, hasil: 'Revisi', catatan: 'Perlu perbaikan tampilan' },
    { id_hasil: 2, id_penugasan: 2, hasil: 'Layak', catatan: 'Soal sesuai indikator' },
    { id_hasil: 3, id_penugasan: 3, hasil: 'Layak', catatan: 'Instrumen dapat digunakan' },
    { id_hasil: 4, id_penugasan: 4, hasil: 'Revisi', catatan: 'Lengkapi tujuan pembelajaran' },
    { id_hasil: 5, id_penugasan: 5, hasil: 'Tidak Layak', catatan: 'Materi perlu disusun ulang' },
    { id_hasil: 6, id_penugasan: 6, hasil: 'Layak', catatan: 'Media sesuai' },
    { id_hasil: 7, id_penugasan: 7, hasil: 'Revisi', catatan: 'Perbaiki tingkat kesulitan' },
    { id_hasil: 8, id_penugasan: 8, hasil: 'Layak', catatan: 'Lembar observasi lengkap' },
    { id_hasil: 9, id_penugasan: 9, hasil: 'Revisi', catatan: 'Tambahkan petunjuk penggunaan' },
    { id_hasil: 10, id_penugasan: 10, hasil: 'Layak', catatan: 'Materi sesuai' },
    { id_hasil: 11, id_penugasan: 11, hasil: 'Layak', catatan: 'Animasi dapat digunakan' },
    { id_hasil: 12, id_penugasan: 12, hasil: 'Revisi', catatan: 'Perbaiki redaksi soal' },
    { id_hasil: 13, id_penugasan: 13, hasil: 'Layak', catatan: 'Angket sudah sesuai' },
    { id_hasil: 14, id_penugasan: 14, hasil: 'Layak', catatan: 'Modul lengkap' },
    { id_hasil: 15, id_penugasan: 15, hasil: 'Revisi', catatan: 'Tambahkan referensi' },
    { id_hasil: 16, id_penugasan: 16, hasil: 'Layak', catatan: 'Media berfungsi' },
    { id_hasil: 17, id_penugasan: 17, hasil: 'Revisi', catatan: 'Perjelas indikator' },
    { id_hasil: 18, id_penugasan: 18, hasil: 'Layak', catatan: 'Format validasi sesuai' },
    { id_hasil: 19, id_penugasan: 19, hasil: 'Layak', catatan: 'Modul dapat digunakan' },
    { id_hasil: 20, id_penugasan: 20, hasil: 'Revisi', catatan: 'Perbaiki konsistensi istilah' },
  ] as HasilValidasi[],

  kategori_kompetisi: [
    { id_kategori: 1, nama_kategori: 'Akademik' },
    { id_kategori: 2, nama_kategori: 'Pemrograman' },
    { id_kategori: 3, nama_kategori: 'Karya Tulis Ilmiah' },
    { id_kategori: 4, nama_kategori: 'Desain' },
    { id_kategori: 5, nama_kategori: 'Inovasi' },
  ] as KategoriKompetisi[],

  kompetisi: [
    { id_kompetisi: 1, id_kategori: 1, nama_lomba: 'Olimpiade Komputer', penyelenggara: 'Universitas A', tanggal_mulai: '2026-10-01' },
    { id_kompetisi: 2, id_kategori: 2, nama_lomba: 'Competitive Programming', penyelenggara: 'Universitas B', tanggal_mulai: '2026-10-05' },
    { id_kompetisi: 3, id_kategori: 3, nama_lomba: 'Lomba Karya Tulis', penyelenggara: 'Universitas C', tanggal_mulai: '2026-10-10' },
    { id_kompetisi: 4, id_kategori: 4, nama_lomba: 'UI/UX Design Challenge', penyelenggara: 'Komunitas D', tanggal_mulai: '2026-10-15' },
    { id_kompetisi: 5, id_kategori: 5, nama_lomba: 'Innovation Competition', penyelenggara: 'Universitas E', tanggal_mulai: '2026-10-20' },
    { id_kompetisi: 6, id_kategori: 1, nama_lomba: 'Data Science Contest', penyelenggara: 'Universitas F', tanggal_mulai: '2026-11-01' },
    { id_kompetisi: 7, id_kategori: 2, nama_lomba: 'Web Development Contest', penyelenggara: 'Universitas G', tanggal_mulai: '2026-11-05' },
    { id_kompetisi: 8, id_kategori: 3, nama_lomba: 'Essay Competition', penyelenggara: 'Universitas H', tanggal_mulai: '2026-11-10' },
  ] as Kompetisi[],

  tim_kompetisi: [
    { id_tim: 1, id_kompetisi: 1, nama_tim: 'Code Pioneer' },
    { id_tim: 2, id_kompetisi: 2, nama_tim: 'Binary Team' },
    { id_tim: 3, id_kompetisi: 3, nama_tim: 'Siprodi Research' },
    { id_tim: 4, id_kompetisi: 4, nama_tim: 'Pixel Works' },
    { id_tim: 5, id_kompetisi: 5, nama_tim: 'Innovate UPI' },
    { id_tim: 6, id_kompetisi: 6, nama_tim: 'Data Squad' },
    { id_tim: 7, id_kompetisi: 7, nama_tim: 'Web Crafters' },
    { id_tim: 8, id_kompetisi: 8, nama_tim: 'Think Tank' },
  ] as TimKompetisi[],

  anggota_tim: [
    { id_anggota: 1, id_tim: 1, nim: '2502231', posisi: 'Ketua' },
    { id_anggota: 2, id_tim: 2, nim: '2502232', posisi: 'Ketua' },
    { id_anggota: 3, id_tim: 3, nim: '2502233', posisi: 'Ketua' },
    { id_anggota: 4, id_tim: 4, nim: '2402201', posisi: 'Ketua' },
    { id_anggota: 5, id_tim: 5, nim: '2402202', posisi: 'Ketua' },
    { id_anggota: 6, id_tim: 6, nim: '2402203', posisi: 'Ketua' },
    { id_anggota: 7, id_tim: 7, nim: '2302101', posisi: 'Ketua' },
    { id_anggota: 8, id_tim: 8, nim: '2302102', posisi: 'Ketua' },
    { id_anggota: 9, id_tim: 1, nim: '2302103', posisi: 'Anggota' },
    { id_anggota: 10, id_tim: 2, nim: '2302104', posisi: 'Anggota' },
    { id_anggota: 11, id_tim: 3, nim: '2302105', posisi: 'Anggota' },
    { id_anggota: 12, id_tim: 4, nim: '2402204', posisi: 'Anggota' },
    { id_anggota: 13, id_tim: 5, nim: '2402205', posisi: 'Anggota' },
    { id_anggota: 14, id_tim: 6, nim: '2502234', posisi: 'Anggota' },
    { id_anggota: 15, id_tim: 7, nim: '2502235', posisi: 'Anggota' },
    { id_anggota: 16, id_tim: 8, nim: '2502236', posisi: 'Anggota' },
    { id_anggota: 17, id_tim: 1, nim: '2302106', posisi: 'Anggota' },
    { id_anggota: 18, id_tim: 2, nim: '2302107', posisi: 'Anggota' },
    { id_anggota: 19, id_tim: 3, nim: '2402206', posisi: 'Anggota' },
    { id_anggota: 20, id_tim: 4, nim: '2402207', posisi: 'Anggota' },
  ] as AnggotaTim[],

  dosen_pendamping: [
    { id_pendamping: 1, id_tim: 1, nidn: '001001' },
    { id_pendamping: 2, id_tim: 2, nidn: '001002' },
    { id_pendamping: 3, id_tim: 3, nidn: '001003' },
    { id_pendamping: 4, id_tim: 4, nidn: '001004' },
    { id_pendamping: 5, id_tim: 5, nidn: '001005' },
    { id_pendamping: 6, id_tim: 6, nidn: '001006' },
    { id_pendamping: 7, id_tim: 7, nidn: '001007' },
    { id_pendamping: 8, id_tim: 8, nidn: '001008' },
  ] as DosenPendamping[],

  hasil_kompetisi: [
    { id_hasil: 1, id_tim: 1, peringkat: 'Juara 1', status_menang: 1 },
    { id_hasil: 2, id_tim: 2, peringkat: 'Finalis', status_menang: 0 },
    { id_hasil: 3, id_tim: 3, peringkat: 'Juara 2', status_menang: 1 },
    { id_hasil: 4, id_tim: 4, peringkat: 'Harapan 1', status_menang: 1 },
    { id_hasil: 5, id_tim: 5, peringkat: 'Peserta', status_menang: 0 },
    { id_hasil: 6, id_tim: 6, peringkat: 'Juara 3', status_menang: 1 },
    { id_hasil: 7, id_tim: 7, peringkat: 'Finalis', status_menang: 0 },
    { id_hasil: 8, id_tim: 8, peringkat: 'Juara 1', status_menang: 1 },
  ] as HasilKompetisi[],

  kategori_barang: [
    { id_kategori: 1, nama_kategori: 'Elektronik' },
    { id_kategori: 2, nama_kategori: 'Perangkat Komputer' },
    { id_kategori: 3, nama_kategori: 'Peralatan Presentasi' },
    { id_kategori: 4, nama_kategori: 'Perabot' },
    { id_kategori: 5, nama_kategori: 'Peralatan Laboratorium' },
  ] as KategoriBarang[],

  inventaris: [
    { id_barang: 1, id_kategori: 1, nama_barang: 'Proyektor Epson', kode_barang: 'INV-001', kondisi: 'Baik' },
    { id_barang: 2, id_kategori: 2, nama_barang: 'Laptop Lenovo', kode_barang: 'INV-002', kondisi: 'Baik' },
    { id_barang: 3, id_kategori: 3, nama_barang: 'Pointer Presenter', kode_barang: 'INV-003', kondisi: 'Baik' },
    { id_barang: 4, id_kategori: 4, nama_barang: 'Kursi Lipat', kode_barang: 'INV-004', kondisi: 'Perlu Perbaikan' },
    { id_barang: 5, id_kategori: 5, nama_barang: 'Multimeter Digital', kode_barang: 'INV-005', kondisi: 'Baik' },
    { id_barang: 6, id_kategori: 2, nama_barang: 'Komputer Desktop', kode_barang: 'INV-006', kondisi: 'Baik' },
    { id_barang: 7, id_kategori: 1, nama_barang: 'Kamera DSLR', kode_barang: 'INV-007', kondisi: 'Baik' },
    { id_barang: 8, id_kategori: 3, nama_barang: 'Layar Proyektor', kode_barang: 'INV-008', kondisi: 'Baik' },
    { id_barang: 9, id_kategori: 4, nama_barang: 'Meja Portable', kode_barang: 'INV-009', kondisi: 'Rusak' },
    { id_barang: 10, id_kategori: 5, nama_barang: 'Arduino Kit', kode_barang: 'INV-010', kondisi: 'Baik' },
  ] as Inventaris[],

  peminjaman: [
    { id_peminjaman: 1, nim: '2502231', tanggal_pinjam: '2026-12-01', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 2, nim: '2502232', tanggal_pinjam: '2026-12-02', status_peminjaman: 'Disetujui' },
    { id_peminjaman: 3, nim: '2502233', tanggal_pinjam: '2026-12-03', status_peminjaman: 'Diajukan' },
    { id_peminjaman: 4, nim: '2402201', tanggal_pinjam: '2026-12-04', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 5, nim: '2402202', tanggal_pinjam: '2026-12-05', status_peminjaman: 'Disetujui' },
    { id_peminjaman: 6, nim: '2402203', tanggal_pinjam: '2026-12-06', status_peminjaman: 'Diajukan' },
    { id_peminjaman: 7, nim: '2302101', tanggal_pinjam: '2026-12-07', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 8, nim: '2302102', tanggal_pinjam: '2026-12-08', status_peminjaman: 'Disetujui' },
    { id_peminjaman: 9, nim: '2302103', tanggal_pinjam: '2026-12-09', status_peminjaman: 'Diajukan' },
    { id_peminjaman: 10, nim: '2302104', tanggal_pinjam: '2026-12-10', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 11, nim: '2302105', tanggal_pinjam: '2026-12-11', status_peminjaman: 'Disetujui' },
    { id_peminjaman: 12, nim: '2402204', tanggal_pinjam: '2026-12-12', status_peminjaman: 'Diajukan' },
    { id_peminjaman: 13, nim: '2402205', tanggal_pinjam: '2026-12-13', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 14, nim: '2502234', tanggal_pinjam: '2026-12-14', status_peminjaman: 'Disetujui' },
    { id_peminjaman: 15, nim: '2502235', tanggal_pinjam: '2026-12-15', status_peminjaman: 'Diajukan' },
    { id_peminjaman: 16, nim: '2502236', tanggal_pinjam: '2026-12-16', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 17, nim: '2302106', tanggal_pinjam: '2026-12-17', status_peminjaman: 'Disetujui' },
    { id_peminjaman: 18, nim: '2302107', tanggal_pinjam: '2026-12-18', status_peminjaman: 'Diajukan' },
    { id_peminjaman: 19, nim: '2402206', tanggal_pinjam: '2026-12-19', status_peminjaman: 'Dikembalikan' },
    { id_peminjaman: 20, nim: '2402207', tanggal_pinjam: '2026-12-20', status_peminjaman: 'Disetujui' },
  ] as Peminjaman[],

  detail_peminjaman: [
    { id_detail: 1, id_peminjaman: 1, id_barang: 1, jumlah_pinjam: 1 },
    { id_detail: 2, id_peminjaman: 2, id_barang: 2, jumlah_pinjam: 1 },
    { id_detail: 3, id_peminjaman: 3, id_barang: 3, jumlah_pinjam: 2 },
    { id_detail: 4, id_peminjaman: 4, id_barang: 4, jumlah_pinjam: 5 },
    { id_detail: 5, id_peminjaman: 5, id_barang: 5, jumlah_pinjam: 1 },
    { id_detail: 6, id_peminjaman: 6, id_barang: 6, jumlah_pinjam: 1 },
    { id_detail: 7, id_peminjaman: 7, id_barang: 7, jumlah_pinjam: 1 },
    { id_detail: 8, id_peminjaman: 8, id_barang: 8, jumlah_pinjam: 1 },
    { id_detail: 9, id_peminjaman: 9, id_barang: 9, jumlah_pinjam: 2 },
    { id_detail: 10, id_peminjaman: 10, id_barang: 10, jumlah_pinjam: 3 },
    { id_detail: 11, id_peminjaman: 11, id_barang: 1, jumlah_pinjam: 1 },
    { id_detail: 12, id_peminjaman: 12, id_barang: 2, jumlah_pinjam: 1 },
    { id_detail: 13, id_peminjaman: 13, id_barang: 3, jumlah_pinjam: 1 },
    { id_detail: 14, id_peminjaman: 14, id_barang: 4, jumlah_pinjam: 2 },
    { id_detail: 15, id_peminjaman: 15, id_barang: 5, jumlah_pinjam: 1 },
    { id_detail: 16, id_peminjaman: 16, id_barang: 6, jumlah_pinjam: 1 },
    { id_detail: 17, id_peminjaman: 17, id_barang: 7, jumlah_pinjam: 1 },
    { id_detail: 18, id_peminjaman: 18, id_barang: 8, jumlah_pinjam: 1 },
    { id_detail: 19, id_peminjaman: 19, id_barang: 9, jumlah_pinjam: 1 },
    { id_detail: 20, id_peminjaman: 20, id_barang: 10, jumlah_pinjam: 2 },
  ] as DetailPeminjaman[],

  pengembalian: [
    { id_pengembalian: 1, id_peminjaman: 1, tanggal_kembali: '2026-12-03' },
    { id_pengembalian: 2, id_peminjaman: 4, tanggal_kembali: '2026-12-06' },
    { id_pengembalian: 3, id_peminjaman: 7, tanggal_kembali: '2026-12-09' },
    { id_pengembalian: 4, id_peminjaman: 10, tanggal_kembali: '2026-12-12' },
    { id_pengembalian: 5, id_peminjaman: 13, tanggal_kembali: '2026-12-15' },
    { id_pengembalian: 6, id_peminjaman: 16, tanggal_kembali: '2026-12-18' },
    { id_pengembalian: 7, id_peminjaman: 19, tanggal_kembali: '2026-12-21' },
  ] as Pengembalian[],

  laporan_kerusakan: [
    { id_laporan: 1, id_barang: 4, nim: '2502231', deskripsi: 'Kaki kursi longgar', tanggal_laporan: '2026-12-02' },
    { id_laporan: 2, id_barang: 9, nim: '2502232', deskripsi: 'Meja portable patah', tanggal_laporan: '2026-12-03' },
    { id_laporan: 3, id_barang: 1, nim: '2502233', deskripsi: 'Kabel proyektor bermasalah', tanggal_laporan: '2026-12-04' },
    { id_laporan: 4, id_barang: 2, nim: '2402201', deskripsi: 'Baterai laptop cepat habis', tanggal_laporan: '2026-12-05' },
    { id_laporan: 5, id_barang: 3, nim: '2402202', deskripsi: 'Tombol pointer tidak responsif', tanggal_laporan: '2026-12-06' },
    { id_laporan: 6, id_barang: 5, nim: '2402203', deskripsi: 'Layar multimeter redup', tanggal_laporan: '2026-12-07' },
    { id_laporan: 7, id_barang: 6, nim: '2302101', deskripsi: 'Komputer lambat menyala', tanggal_laporan: '2026-12-08' },
    { id_laporan: 8, id_barang: 7, nim: '2302102', deskripsi: 'Lensa kamera perlu dibersihkan', tanggal_laporan: '2026-12-09' },
    { id_laporan: 9, id_barang: 8, nim: '2302103', deskripsi: 'Dudukan layar longgar', tanggal_laporan: '2026-12-10' },
    { id_laporan: 10, id_barang: 10, nim: '2302104', deskripsi: 'Kabel Arduino hilang', tanggal_laporan: '2026-12-11' },
    { id_laporan: 11, id_barang: 4, nim: '2302105', deskripsi: 'Sandaran kursi rusak', tanggal_laporan: '2026-12-12' },
    { id_laporan: 12, id_barang: 9, nim: '2402204', deskripsi: 'Permukaan meja retak', tanggal_laporan: '2026-12-13' },
    { id_laporan: 13, id_barang: 1, nim: '2402205', deskripsi: 'Remote proyektor tidak berfungsi', tanggal_laporan: '2026-12-14' },
    { id_laporan: 14, id_barang: 2, nim: '2502234', deskripsi: 'Keyboard laptop rusak', tanggal_laporan: '2026-12-15' },
    { id_laporan: 15, id_barang: 3, nim: '2502235', deskripsi: 'Pointer sulit diisi daya', tanggal_laporan: '2026-12-16' },
    { id_laporan: 16, id_barang: 5, nim: '2502236', deskripsi: 'Probe multimeter aus', tanggal_laporan: '2026-12-17' },
    { id_laporan: 17, id_barang: 6, nim: '2302106', deskripsi: 'Port USB bermasalah', tanggal_laporan: '2026-12-18' },
    { id_laporan: 18, id_barang: 7, nim: '2302107', deskripsi: 'Tutup lensa hilang', tanggal_laporan: '2026-12-19' },
    { id_laporan: 19, id_barang: 8, nim: '2402206', deskripsi: 'Kain layar sobek', tanggal_laporan: '2026-12-20' },
    { id_laporan: 20, id_barang: 10, nim: '2402207', deskripsi: 'Board Arduino tidak terdeteksi', tanggal_laporan: '2026-12-21' },
  ] as LaporanKerusakan[],

  perbaikan: [
    { id_perbaikan: 1, id_laporan: 1, tindakan: 'Mengencangkan baut kursi', tanggal_perbaikan: '2026-12-04' },
    { id_perbaikan: 2, id_laporan: 2, tindakan: 'Mengganti meja portable', tanggal_perbaikan: '2026-12-05' },
    { id_perbaikan: 3, id_laporan: 3, tindakan: 'Mengganti kabel HDMI', tanggal_perbaikan: '2026-12-06' },
    { id_perbaikan: 4, id_laporan: 4, tindakan: 'Pemeriksaan baterai', tanggal_perbaikan: '2026-12-07' },
    { id_perbaikan: 5, id_laporan: 5, tindakan: 'Membersihkan dan menguji tombol', tanggal_perbaikan: '2026-12-08' },
    { id_perbaikan: 6, id_laporan: 6, tindakan: 'Mengganti baterai', tanggal_perbaikan: '2026-12-09' },
    { id_perbaikan: 7, id_laporan: 7, tindakan: 'Pemeriksaan sistem operasi', tanggal_perbaikan: '2026-12-10' },
    { id_perbaikan: 8, id_laporan: 8, tindakan: 'Pembersihan lensa', tanggal_perbaikan: '2026-12-11' },
    { id_perbaikan: 9, id_laporan: 9, tindakan: 'Mengencangkan dudukan', tanggal_perbaikan: '2026-12-12' },
    { id_perbaikan: 10, id_laporan: 10, tindakan: 'Melengkapi kabel', tanggal_perbaikan: '2026-12-13' },
    { id_perbaikan: 11, id_laporan: 11, tindakan: 'Mengganti sandaran', tanggal_perbaikan: '2026-12-14' },
    { id_perbaikan: 12, id_laporan: 12, tindakan: 'Perbaikan permukaan', tanggal_perbaikan: '2026-12-15' },
    { id_perbaikan: 13, id_laporan: 13, tindakan: 'Mengganti remote', tanggal_perbaikan: '2026-12-16' },
    { id_perbaikan: 14, id_laporan: 14, tindakan: 'Mengganti keyboard', tanggal_perbaikan: '2026-12-17' },
    { id_perbaikan: 15, id_laporan: 15, tindakan: 'Memeriksa konektor daya', tanggal_perbaikan: '2026-12-18' },
    { id_perbaikan: 16, id_laporan: 16, tindakan: 'Mengganti probe', tanggal_perbaikan: '2026-12-19' },
    { id_perbaikan: 17, id_laporan: 17, tindakan: 'Pemeriksaan port', tanggal_perbaikan: '2026-12-20' },
    { id_perbaikan: 18, id_laporan: 18, tindakan: 'Pengadaan tutup lensa', tanggal_perbaikan: '2026-12-21' },
    { id_perbaikan: 19, id_laporan: 19, tindakan: 'Mengganti kain layar', tanggal_perbaikan: '2026-12-22' },
    { id_perbaikan: 20, id_laporan: 20, tindakan: 'Memeriksa board', tanggal_perbaikan: '2026-12-23' },
  ] as Perbaikan[],

  periode_akreditasi: [
    { id_periode: 1, id_prodi: 1, nama_periode: 'Akreditasi 2024-2029', tanggal_mulai: '2024-01-01', tanggal_selesai: '2029-12-31' },
    { id_periode: 2, id_prodi: 2, nama_periode: 'Akreditasi 2023-2028', tanggal_mulai: '2023-01-01', tanggal_selesai: '2028-12-31' },
    { id_periode: 3, id_prodi: 3, nama_periode: 'Akreditasi 2024-2029', tanggal_mulai: '2024-01-01', tanggal_selesai: '2029-12-31' },
    { id_periode: 4, id_prodi: 4, nama_periode: 'Akreditasi 2025-2030', tanggal_mulai: '2025-01-01', tanggal_selesai: '2030-12-31' },
    { id_periode: 5, id_prodi: 5, nama_periode: 'Akreditasi 2025-2030', tanggal_mulai: '2025-01-01', tanggal_selesai: '2030-12-31' },
  ] as PeriodeAkreditasi[],

  kriteria_akreditasi: [
    { id_kriteria: 1, nama_kriteria: 'Visi, Misi, Tujuan dan Strategi' },
    { id_kriteria: 2, nama_kriteria: 'Tata Pamong dan Tata Kelola' },
    { id_kriteria: 3, nama_kriteria: 'Mahasiswa' },
    { id_kriteria: 4, nama_kriteria: 'Sumber Daya Manusia' },
    { id_kriteria: 5, nama_kriteria: 'Pendidikan' },
    { id_kriteria: 6, nama_kriteria: 'Penelitian' },
    { id_kriteria: 7, nama_kriteria: 'Pengabdian kepada Masyarakat' },
    { id_kriteria: 8, nama_kriteria: 'Luaran dan Capaian Tridharma' },
  ] as KriteriaAkreditasi[],

  bukti_akreditasi: [
    { id_bukti: 1, id_periode: 1, id_kriteria: 1, nama_bukti: 'Dokumen visi misi' },
    { id_bukti: 2, id_periode: 1, id_kriteria: 2, nama_bukti: 'Dokumen tata kelola' },
    { id_bukti: 3, id_periode: 2, id_kriteria: 3, nama_bukti: 'Laporan data mahasiswa' },
    { id_bukti: 4, id_periode: 2, id_kriteria: 4, nama_bukti: 'Data dosen dan tenaga kependidikan' },
    { id_bukti: 5, id_periode: 3, id_kriteria: 5, nama_bukti: 'Dokumen kurikulum' },
    { id_bukti: 6, id_periode: 3, id_kriteria: 6, nama_bukti: 'Laporan penelitian' },
    { id_bukti: 7, id_periode: 4, id_kriteria: 7, nama_bukti: 'Laporan pengabdian' },
    { id_bukti: 8, id_periode: 4, id_kriteria: 8, nama_bukti: 'Data luaran lulusan' },
    { id_bukti: 9, id_periode: 5, id_kriteria: 1, nama_bukti: 'Evaluasi visi misi' },
    { id_bukti: 10, id_periode: 5, id_kriteria: 5, nama_bukti: 'Evaluasi pembelajaran' },
  ] as BuktiAkreditasi[],

  penelitian_dosen: [
    { id_penelitian: 1, nidn: '001001', judul_penelitian: 'Pengembangan Sistem Informasi Akademik', tahun: 2025 },
    { id_penelitian: 2, nidn: '001002', judul_penelitian: 'Analisis Pembelajaran Digital', tahun: 2025 },
    { id_penelitian: 3, nidn: '001003', judul_penelitian: 'Penerapan Machine Learning Pendidikan', tahun: 2024 },
    { id_penelitian: 4, nidn: '001004', judul_penelitian: 'Pengembangan Media Interaktif', tahun: 2024 },
    { id_penelitian: 5, nidn: '001005', judul_penelitian: 'Evaluasi Teknologi Pembelajaran', tahun: 2026 },
    { id_penelitian: 6, nidn: '001006', judul_penelitian: 'Data Mining untuk Pendidikan', tahun: 2026 },
    { id_penelitian: 7, nidn: '001007', judul_penelitian: 'Sistem Rekomendasi Materi', tahun: 2025 },
    { id_penelitian: 8, nidn: '001008', judul_penelitian: 'Pengembangan Modul Digital', tahun: 2026 },
  ] as PenelitianDosen[],

  publikasi: [
    { id_publikasi: 1, id_penelitian: 1, nama_jurnal: 'Jurnal Sistem Informasi', tahun: 2025 },
    { id_publikasi: 2, id_penelitian: 2, nama_jurnal: 'Jurnal Pendidikan Digital', tahun: 2025 },
    { id_publikasi: 3, id_penelitian: 3, nama_jurnal: 'Jurnal Kecerdasan Buatan', tahun: 2024 },
    { id_publikasi: 4, id_penelitian: 4, nama_jurnal: 'Jurnal Media Pembelajaran', tahun: 2024 },
    { id_publikasi: 5, id_penelitian: 5, nama_jurnal: 'Jurnal Teknologi Pendidikan', tahun: 2026 },
    { id_publikasi: 6, id_penelitian: 6, nama_jurnal: 'Jurnal Data Science', tahun: 2026 },
    { id_publikasi: 7, id_penelitian: 7, nama_jurnal: 'Jurnal Informatika', tahun: 2025 },
    { id_publikasi: 8, id_penelitian: 8, nama_jurnal: 'Jurnal Inovasi Pendidikan', tahun: 2026 },
  ] as Publikasi[],

  data_kelulusan: [
    { id_kelulusan: 1, nim: '2302101', id_periode: 1, tanggal_lulus: '2026-08-15', lama_studi: 3.8 },
    { id_kelulusan: 2, nim: '2302102', id_periode: 2, tanggal_lulus: '2026-08-20', lama_studi: 4.0 },
    { id_kelulusan: 3, nim: '2302103', id_periode: 3, tanggal_lulus: '2026-09-01', lama_studi: 3.9 },
    { id_kelulusan: 4, nim: '2302104', id_periode: 4, tanggal_lulus: '2026-09-10', lama_studi: 4.1 },
    { id_kelulusan: 5, nim: '2302105', id_periode: 5, tanggal_lulus: '2026-09-15', lama_studi: 4.0 },
    { id_kelulusan: 6, nim: '2302106', id_periode: 1, tanggal_lulus: '2026-10-01', lama_studi: 4.2 },
    { id_kelulusan: 7, nim: '2302107', id_periode: 2, tanggal_lulus: '2026-10-10', lama_studi: 4.0 },
  ] as DataKelulusan[],

  kegiatan_prodi: [
    { id_kegiatan: 1, id_prodi: 1, nama_kegiatan: 'Seminar Akademik', tanggal_kegiatan: '2026-12-01', deskripsi: 'Seminar pengembangan akademik' },
    { id_kegiatan: 2, id_prodi: 2, nama_kegiatan: 'Workshop Pemrograman', tanggal_kegiatan: '2026-12-03', deskripsi: 'Pelatihan pemrograman' },
    { id_kegiatan: 3, id_prodi: 3, nama_kegiatan: 'Pameran Karya', tanggal_kegiatan: '2026-12-05', deskripsi: 'Pameran karya mahasiswa' },
    { id_kegiatan: 4, id_prodi: 4, nama_kegiatan: 'Kuliah Umum', tanggal_kegiatan: '2026-12-07', deskripsi: 'Kuliah umum teknologi' },
    { id_kegiatan: 5, id_prodi: 5, nama_kegiatan: 'Pelatihan Basis Data', tanggal_kegiatan: '2026-12-09', deskripsi: 'Pelatihan pengelolaan basis data' },
  ] as KegiatanProdi[],

  pengumuman: [
    { id_pengumuman: 1, id_prodi: 1, judul: 'Jadwal Seminar Proposal', isi: 'Informasi jadwal seminar proposal.', tanggal_publikasi: '2026-12-01' },
    { id_pengumuman: 2, id_prodi: 2, judul: 'Pendaftaran Kompetisi', isi: 'Pendaftaran kompetisi telah dibuka.', tanggal_publikasi: '2026-12-02' },
    { id_pengumuman: 3, id_prodi: 3, judul: 'Pengumpulan Karya', isi: 'Batas pengumpulan karya mahasiswa.', tanggal_publikasi: '2026-12-03' },
    { id_pengumuman: 4, id_prodi: 4, judul: 'Perubahan Jadwal Kuliah', isi: 'Informasi perubahan jadwal.', tanggal_publikasi: '2026-12-04' },
    { id_pengumuman: 5, id_prodi: 5, judul: 'Pemeliharaan Laboratorium', isi: 'Laboratorium menjalani pemeliharaan.', tanggal_publikasi: '2026-12-05' },
  ] as Pengumuman[],

  permintaan_layanan: [
    {
      id_permintaan: 1,
      id_pengguna: 2,
      nama_pemohon: 'Yahfasyat Asabir Abuya',
      email_pemohon: 'yahfasyat@example.com',
      jenis_layanan: 'Validasi Instrumen Penelitian',
      judul_permintaan: 'Permohonan Penunjukan Validator Ahli Media Skripsi',
      deskripsi: 'Mohon bantuan penunjukan dosen validator untuk instrumen angket kelayakan media pembelajaran interaktif pada BAB III.',
      lampiran_nama: null,
      lampiran_path: null,
      status: 'Menunggu Persetujuan',
      catatan_admin: null,
      diproses_oleh: null,
      created_at: '2026-12-15 09:15:00',
      updated_at: '2026-12-15 09:15:00',
    },
    {
      id_permintaan: 2,
      id_pengguna: 3,
      nama_pemohon: 'Nadia Putri',
      email_pemohon: 'nadia@example.com',
      jenis_layanan: 'Peminjaman Sarana Lab',
      judul_permintaan: 'Izin Penggunaan Ruang Lab Multimedia & Proyektor',
      deskripsi: 'Pengajuan peminjaman ruang laboratorium multimedia serta proyektor Epson untuk uji coba terbatas penelitian skripsi.',
      lampiran_nama: null,
      lampiran_path: null,
      status: 'Disetujui',
      catatan_admin: 'Disetujui untuk penggunaan hari Kamis pukul 10.00-12.00 WIB. Harap berkoordinasi dengan teknisi lab.',
      diproses_oleh: 1,
      created_at: '2026-12-14 13:40:00',
      updated_at: '2026-12-14 15:20:00',
    },
  ] as PermintaanLayanan[],

  riwayat_permintaan: [
    {
      id_riwayat: 1,
      id_permintaan: 1,
      id_aktor: 2,
      nama_aktor: 'Yahfasyat Asabir Abuya',
      aksi: 'Mengirim Pengajuan',
      status_sebelum: null,
      status_sesudah: 'Menunggu Persetujuan',
      catatan: 'Pengajuan dikirim oleh pengguna.',
      created_at: '2026-12-15 09:15:00',
    },
    {
      id_riwayat: 2,
      id_permintaan: 2,
      id_aktor: 3,
      nama_aktor: 'Nadia Putri',
      aksi: 'Mengirim Pengajuan',
      status_sebelum: null,
      status_sesudah: 'Menunggu Persetujuan',
      catatan: 'Pengajuan dikirim oleh pengguna.',
      created_at: '2026-12-14 13:40:00',
    },
    {
      id_riwayat: 3,
      id_permintaan: 2,
      id_aktor: 1,
      nama_aktor: 'Administrator SIPRODI',
      aksi: 'Disetujui (ACC)',
      status_sebelum: 'Menunggu Persetujuan',
      status_sesudah: 'Disetujui',
      catatan: 'Disetujui untuk penggunaan hari Kamis pukul 10.00-12.00 WIB. Harap berkoordinasi dengan teknisi lab.',
      created_at: '2026-12-14 15:20:00',
    },
  ] as RiwayatPermintaan[],

  notifikasi_sistem: [
    {
      id_notifikasi: 1,
      id_pengguna_tujuan: null,
      target_role: 'Administrator',
      judul: 'Pengajuan Baru: Validasi Instrumen Penelitian',
      pesan: 'Yahfasyat Asabir Abuya — Permohonan Penunjukan Validator Ahli Media Skripsi',
      tautan: 'pages/permintaan.php?detail=1',
      tone: 'warning',
      is_read: 0,
      created_at: '2026-12-15 09:15:00',
    },
    {
      id_notifikasi: 2,
      id_pengguna_tujuan: 3,
      target_role: null,
      judul: 'Keputusan Pengajuan #2: Disetujui',
      pesan: 'Izin Penggunaan Ruang Lab Multimedia & Proyektor — Disetujui untuk penggunaan hari Kamis.',
      tautan: 'pages/permintaan.php?detail=2',
      tone: 'success',
      is_read: 0,
      created_at: '2026-12-14 15:20:00',
    },
  ] as NotifikasiSistem[],

  log_aktivitas: [
    {
      id_log: 1,
      id_pengguna: 3,
      nama_aktor: 'Nadia Putri',
      peran_aktor: 'Mahasiswa',
      aktivitas: 'Mengirim Pengajuan',
      detail: '#2 Izin Penggunaan Ruang Lab Multimedia & Proyektor',
      ip_address: '127.0.0.1',
      created_at: '2026-12-14 13:40:00',
    },
    {
      id_log: 2,
      id_pengguna: 1,
      nama_aktor: 'Administrator SIPRODI',
      peran_aktor: 'Administrator',
      aktivitas: 'Disetujui (ACC)',
      detail: '#2 (Menunggu Persetujuan -> Disetujui)',
      ip_address: '127.0.0.1',
      created_at: '2026-12-14 15:20:00',
    },
    {
      id_log: 3,
      id_pengguna: 2,
      nama_aktor: 'Yahfasyat Asabir Abuya',
      peran_aktor: 'Mahasiswa',
      aktivitas: 'Mengirim Pengajuan',
      detail: '#1 Permohonan Penunjukan Validator Ahli Media Skripsi',
      ip_address: '127.0.0.1',
      created_at: '2026-12-15 09:15:00',
    },
  ] as LogAktivitas[],

  uploads: new Map<string, UploadedFileEntry>(),

  googleOAuthConfig: {
    client_id: process.env.GOOGLE_CLIENT_ID || '',
    client_secret: process.env.GOOGLE_CLIENT_SECRET || '',
    redirect_uri: process.env.GOOGLE_REDIRECT_URI || '',
  } as GoogleOAuthConfig,

  smtpConfig: {
    enabled: false,
    host: process.env.SIPRODI_SMTP_HOST || '',
    port: Number(process.env.SIPRODI_SMTP_PORT || 587),
    encryption: (process.env.SIPRODI_SMTP_ENCRYPTION as 'tls' | 'ssl' | 'none') || 'tls',
    username: process.env.SIPRODI_SMTP_USER || '',
    password: process.env.SIPRODI_SMTP_PASS || '',
    from_email: process.env.SIPRODI_SMTP_FROM_EMAIL || '',
    from_name: process.env.SIPRODI_SMTP_FROM_NAME || 'SIPRODI Akademik',
    admin_notify_email: '',
  } as SmtpConfig,

  counters: {
    prodi: 5,
    pengguna: 8,
    pengguna_peran: 8,
    akun_auth: 8,
    topik_skripsi: 5,
    skripsi: 20,
    dosen_pembimbing: 8,
    bimbingan: 20,
    revisi_skripsi: 20,
    booking_bimbingan: 20,
    jenis_validasi: 5,
    pengajuan_validasi: 20,
    dokumen_validasi: 20,
    penugasan_validator: 20,
    hasil_validasi: 20,
    kategori_kompetisi: 5,
    kompetisi: 8,
    tim_kompetisi: 8,
    anggota_tim: 20,
    dosen_pendamping: 8,
    hasil_kompetisi: 8,
    kategori_barang: 5,
    inventaris: 10,
    peminjaman: 20,
    detail_peminjaman: 20,
    pengembalian: 7,
    laporan_kerusakan: 20,
    perbaikan: 20,
    periode_akreditasi: 5,
    kriteria_akreditasi: 8,
    bukti_akreditasi: 10,
    penelitian_dosen: 8,
    publikasi: 8,
    data_kelulusan: 7,
    kegiatan_prodi: 5,
    pengumuman: 5,
    permintaan_layanan: 2,
    riwayat_permintaan: 3,
    notifikasi_sistem: 2,
    log_aktivitas: 3,
  },
};

export function nextId(table: keyof typeof store.counters): number {
  store.counters[table] += 1;
  return store.counters[table];
}

const ARRAY_KEYS = [
  'prodi',
  'mahasiswa',
  'dosen',
  'pengguna',
  'peran',
  'pengguna_peran',
  'akun_auth',
  'topik_skripsi',
  'skripsi',
  'dosen_pembimbing',
  'bimbingan',
  'revisi_skripsi',
  'booking_bimbingan',
  'jenis_validasi',
  'pengajuan_validasi',
  'dokumen_validasi',
  'penugasan_validator',
  'hasil_validasi',
  'kategori_kompetisi',
  'kompetisi',
  'tim_kompetisi',
  'anggota_tim',
  'dosen_pendamping',
  'hasil_kompetisi',
  'kategori_barang',
  'inventaris',
  'peminjaman',
  'detail_peminjaman',
  'pengembalian',
  'laporan_kerusakan',
  'perbaikan',
  'periode_akreditasi',
  'kriteria_akreditasi',
  'bukti_akreditasi',
  'penelitian_dosen',
  'publikasi',
  'data_kelulusan',
  'kegiatan_prodi',
  'pengumuman',
  'permintaan_layanan',
  'riwayat_permintaan',
  'notifikasi_sistem',
  'log_aktivitas',
] as const;

let storeInitialized = false;

export function initStore(): void {
  if (storeInitialized) return;
  storeInitialized = true;
  const saved = loadPersistedData();
  if (!saved) {
    saveStore();
    return;
  }

  for (const key of ARRAY_KEYS) {
    const val = saved[key];
    if (Array.isArray(val)) {
      (store[key] as unknown[]) = val;
    }
  }

  if (saved.counters && typeof saved.counters === 'object') {
    store.counters = { ...store.counters, ...(saved.counters as Partial<typeof store.counters>) };
  }
  if (saved.googleOAuthConfig && typeof saved.googleOAuthConfig === 'object') {
    store.googleOAuthConfig = { ...store.googleOAuthConfig, ...(saved.googleOAuthConfig as Partial<GoogleOAuthConfig>) };
  }
  if (saved.smtpConfig && typeof saved.smtpConfig === 'object') {
    store.smtpConfig = { ...store.smtpConfig, ...(saved.smtpConfig as Partial<SmtpConfig>) };
  }

  if (Array.isArray(saved.uploadsMeta)) {
    for (const meta of saved.uploadsMeta as PersistedUploadMeta[]) {
      if (meta && meta.key && meta.fileName) {
        const entry = hydrateUploadFromDisk(meta);
        if (entry) {
          store.uploads.set(meta.key, entry);
        }
      }
    }
  }
}

export function saveStore(): void {
  const payload: Record<string, unknown> = {};
  for (const key of ARRAY_KEYS) {
    payload[key] = store[key];
  }
  payload.counters = store.counters;
  payload.googleOAuthConfig = store.googleOAuthConfig;
  payload.smtpConfig = store.smtpConfig;

  const uploadsMeta: PersistedUploadMeta[] = [];
  for (const [key, entry] of store.uploads.entries()) {
    uploadsMeta.push(writeUploadToDisk(key, entry.name, entry.mime, entry.buffer));
  }
  payload.uploadsMeta = uploadsMeta;
  savePersistedData(payload);
}

