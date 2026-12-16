# SIPRODI Firestore Security Specification

## 1. Data Invariants
1. Every document ID must match `^[a-zA-Z0-9_\-]+$` and be at most 128 characters.
2. Users cannot self-assign `Administrator` or `Pengelola Prodi` roles on `/users/{userId}` creation, nor modify `role` on update unless `isAdmin()`.
3. PII (`email`, `nim`, `nidn`) in `/users/{userId}` is only readable by the document owner or verified `isStaffEditor()` / `isAdmin()`.
4. `ServiceRequest` documents in `/permintaan_layanan/{requestId}` can only be created with `ownerUid == request.auth.uid`, `status == 'Menunggu Persetujuan'`, and `catatanAdmin == ''`.
5. Only `isStaffEditor()` (`Administrator`, `Pengelola Prodi`, or `Dosen` verified in `/staff_roles/{uid}` or `/admins/{uid}`) may transition status to `Sedang Ditinjau`, `Memerlukan Perbaikan`, `Disetujui`, `Ditolak`, or `Selesai`, or edit `catatanAdmin`.
6. Students (`Mahasiswa`) cannot update status directly to `Proses` / `Diproses` / `Disetujui` / `Selesai`, and cannot edit or delete records belonging to others. Once status reaches `Selesai`, only `isAdmin()` can modify it.
7. Server timestamps (`createdAt == request.time`, `updatedAt == request.time`) are strictly enforced; `ownerUid` and `createdAt` are immutable.

## 2. Dirty Dozen Attack Payloads (Expected: PERMISSION_DENIED)
1. Unauthenticated read on `/users/{userId}` or `/permintaan_layanan/{requestId}`.
2. Self-elevation during `/users/{uid}` create with `{ role: "Administrator" }`.
3. Self-elevation during `/users/{uid}` update changing `{ role: "Dosen" }`.
4. Shadow field injection on `/permintaan_layanan/{id}` create with extra `{ isApproved: true }`.
5. Identity spoofing creating `/permintaan_layanan/{id}` with `ownerUid != request.auth.uid`.
6. Student creating `/permintaan_layanan/{id}` pre-approved with `status: "Selesai"`.
7. Student updating `/permintaan_layanan/{id}` status from `"Menunggu Persetujuan"` to `"Disetujui"` or `"Selesai"`.
8. Student updating `/permintaan_layanan/{id}` `catatanAdmin` field.
9. Student listing all `/permintaan_layanan` documents without filtering by `ownerUid == request.auth.uid`.
10. Modifying immutable `createdAt` or `ownerUid` during update.
11. Unverified email user attempting write (`email_verified == false`).
12. Resource exhaustion injecting > 3000 chars into `deskripsi` or invalid path ID (`foo..bar`).
