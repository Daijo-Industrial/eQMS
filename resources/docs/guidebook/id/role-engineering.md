# Panduan Engineering (`engineering`)

Engineering bertanggung jawab atas definisi produk: **Parts, Revisions, BOM Hierarchy, Drawings, Characteristics, DFMEA, dan ECN/4M Change Requests**.

## Apa yang Bisa Anda Lakukan

- Membuat dan mengedit **Part** serta **Part Revision** (`/parts`), melakukan submit revision untuk approval, serta memeriksa kesiapan APQP gate & traceability matrix.
- Mengelola **BOM & Where-Used** pada setiap `PartRevision` (tambah/ubah/hapus child part, pin child revision, atur `sourcing_type`: `purchased` / `in_house` / `assembly`, serta toggle `is_ppap_required`).
- Mengunggah **Drawing** dan revisinya (`/drawings`), serta mengelola **Characteristic** (dimensi key/standard, toleransi, measurement method).
- Menyusun **DFMEA** (`/dfmea`) dan melakukan submit revision untuk approval.
- Mengajukan, melacak, import/export, dan menyelesaikan **ECN / 4M Change Request** (`/change-requests`).
- Mengelola **Customer** (termasuk CSR Profile), **Supplier**, **Core Tools**, dan **PPAP Package** (termasuk upload langsung dokumen Tier-3 atas nama vendor tanpa login).
- Melihat **Audit Log** (`/audit-log`).

## Apa yang Tidak Bisa Anda Lakukan (Harus Menunggu)

- **Production Release** (state `RELEASED`) → tunggu **Quality Engineer** atau **Admin**.
- **Menutup banner `needs_review`** pada PFMEA, Control Plan, atau PPAP → tunggu **Quality Engineer** atau **Admin**.
- **User account, workflow & parts trash** → tunggu **Admin**.

## Siapa yang Menunggu Anda

- **Quality Engineer** menunggu Anda membuat Customer/Part/BOM, mengunggah revisi Drawing yang sudah release, menetapkan Characteristic, dan menyelesaikan ECR sebelum part dapat di-release.
- **Production** menunggu Part Revision yang sudah released berdasarkan Drawing dan DFMEA yang disetujui.
