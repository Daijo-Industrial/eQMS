# Panduan Modul: Approvals, Release Control & Admin

## Approvals (`/approvals`)
- Lihat seluruh tugas approval yang ditugaskan kepada Anda, setujui (approve) dengan catatan, atau tolak (reject) dengan umpan balik (record yang ditolak menampilkan banner peringatan dan dapat dibuka kembali menjadi draft jika didukung).

## Production Release Control (`PartRevision`)
Hanya role **Quality Engineer** dan **Admin** yang dapat menekan **Release** pada `/parts/{part}`. Seluruh blocker harus nol:
1. State revision adalah `APPROVED`.
2. Pilar APQP telah disetujui melalui `WorkflowEngine`.
3. Elemen PPAP wajib (`requirement_type = 'submit'`) berstatus `approved` atau `waived`.
4. Tidak ada ECR yang belum selesai pada Part tersebut **maupun child part BOM mana pun**.
5. Setiap child part BOM dengan `is_ppap_required = true` memiliki PPAP berstatus `approved` atau `waived`.

## Audit Log (`/audit-log` — Khusus Role Internal)
- Catatan tidak dapat diubah (immutable) atas aktivitas create, update, approve, reject, perubahan BOM, pembaruan CSR, `review_flagged`, dan `review_acknowledged`.

## Admin Console (`/admin/*` — Khusus Admin)
- **Users** (`/admin/users`) — Kelola akun, tetapkan role, reset password, dan ikat `supplier_id` untuk vendor eksternal.
- **Workflows** (`/admin/workflows`) — Buat dan ubah approval workflow berversi beserta urutan step.
- **Parts Trash** (`/admin/parts/trash`) — Pulihkan Part yang terhapus sementara atau hapus permanen.
