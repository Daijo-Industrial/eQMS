# Prasyarat: Apa yang Harus Dibuat Sebelum Part

Sebelum membuat **Part** dan menyusun PPAP Package, siapkan master data berikut secara berurutan:

## 1. Users & Roles (**Admin**)
- Pastikan anggota tim internal sudah memiliki role `admin`, `engineering`, `quality_engineer`, atau `production`.
- Jika vendor Tier-3 akan login sendiri, buat data **Supplier** terlebih dahulu, lalu buat user dengan role `supplier` dan isi `supplier_id`-nya.

## 2. Approval Workflows (**Admin**)
- Pastikan workflow aktif beserta urutan step di `/admin/workflows` sudah sesuai agar pengajuan approval mengalir dengan benar.

## 3. Customer & CSR Profile (**Engineering / QE**)
- Buat **Customer** Tier-1 di `/customers/create`.
- Segera atur **CSR Profile & PPAP Submission Matrix** pada `/customers/{id}`:
  - `default_submission_level` (1–5)
  - `ppk_threshold` (default `1.67`) & `cpk_threshold` (default `1.33`)
  - `psw_format`, `imds_required`, dan `csr_notes`
  - Override matriks 18 elemen (`Submit (S)`, `Retain (R)`, `Waived (N/A)`)
- *Mengapa harus di awal?* Setiap PPAP yang dibuat untuk Part milik customer ini akan otomatis mewarisi default level dan aturan elemennya (tidak lagi selalu default ke Level 3).

## 4. Suppliers (**Engineering / QE**)
- Buat daftar sub-supplier Tier-3 di `/suppliers/create` sebelum membuat purchased child part agar kepemilikan dan isolasi portal langsung terhubung.

## 5. Child Part Sebelum BOM Parent Assembly (**Engineering**)
- Buat **Part** komponen Tier-3 (purchased) dan in-house terlebih dahulu, lalu tautkan ke `PartRevision` parent assembly melalui tab **BOM & Where-Used**.
