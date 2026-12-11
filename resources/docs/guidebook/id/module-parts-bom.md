# Panduan Modul: Parts, Revisions & BOM Hierarchy

**Bergantung pada:** `Customer` (opsional, direkomendasikan untuk default CSR), `Supplier` (untuk komponen Tier-3 purchased).

## Form Part Master (`/parts/create`, `/parts/{id}/edit`)
- **Part Number** *(wajib)* — Kode unik internal Part.
- **Name** *(wajib)* — Nama Part / assembly.
- **Model** — Opsional, nama program / model kendaraan (dapat dicari).
- **Revision** *(wajib)* — Kode revisi awal (mis. `A`, `01`).
- **Customer** & **Customer Part Number** — Menautkan Part ke CSR Profile dan nomor referensi silang customer Tier-1.
- **Supplier** — Menetapkan vendor Tier-3 yang bertanggung jawab (mengaktifkan isolasi portal supplier).
- **Status** — Siklus hidup berbasis enum (`draft`, `pending_approval`, `review_required`, `active`, `rejected`, `archived`).
- **Effective Date** — Tanggal berlaku target/aktual.

> Part yang sudah released tidak dapat diedit langsung tanpa ECR — buat `PartRevision` baru.

## Part Revisions & APQP Gates
- Setiap `PartRevision` melacak state (`draft` → `submitted` → `approved` → `released` → `superseded`).
- **Initialize APQP Gates**: Otomatis membuat 6 gate APQP standar pada revision terbaru.
- **Atomic Release**: Melakukan release revision baru akan men-supersede revision sebelumnya dan membuka visibilitas Part untuk **Production**.

## Tab BOM & Where-Used (`/parts/{part}` → **BOM & Where-Used**)
- Menghubungkan **Parent `PartRevision`** ke record **Child `Part`** (dengan `child_part_revision_id` opsional yang dapat di-pin).
- **Field form Tambah Child Part:**
  - `child_part_id` *(wajib)* — Otomatis mencegah self-reference dan siklus melingkar (circular BOM).
  - `quantity` & `unit` — Pemakaian per parent assembly (mis. `2 pcs`).
  - `sourcing_type` — `purchased` (Tier-3), `in_house`, atau `assembly`.
  - `is_ppap_required` — Jika aktif, PPAP child yang hilang/belum approved akan memblokir release parent `PartRevision`.
  - Tombol **Mark Optional / Mark Required** dan **Remove** tersedia langsung di tabel (khusus role internal).
- Tabel **Where Used (Parent Assemblies)** otomatis menampilkan setiap parent assembly yang menggunakan Part ini.
