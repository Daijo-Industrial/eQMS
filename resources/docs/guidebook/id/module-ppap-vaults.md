# Panduan Modul: PPAP Quality Vaults

**Bergantung pada:** `Part` (idealnya `Customer` beserta CSR Profile sudah diatur; `Supplier` untuk Part Tier-3).

## Form Buat PPAP Package (`/ppap/create`)
- **Target Part** *(wajib)* — Dropdown mengecualikan Part `rejected` / `archived`. Memilih Part akan otomatis memilih **default submission level** milik Customer-nya (via Alpine.js) beserta keterangan petunjuk.
- **Submission Level** — `Use Customer Default` atau override ke Level `1`–`5`. Menyimpan `level` sekaligus `submission_level` (`level_1`..`level_5`).
- Saat dibuat, semua elemen aktif dari `PpapElementDefinition` otomatis diisi `requirement_type` sesuai CSR (`submit`, `retain`, atau `waived`).

## Ringkasan Vault (`/ppap/{id}`)
- Menampilkan readiness %, missing gaps, jumlah fulfilled, tautan modul native, peringatan sertifikat kedaluwarsa, chip CSR (`Ppk`, `IMDS Required`), serta banner **Requires Review** jika ada.
- Setiap baris elemen menampilkan badge requirement (**S** / **R** / **N/A**), status approval, reviewer, dan file lampiran.
- **Batch Upload PDFs**: Mengunggah banyak file vault sekaligus.
- **Submit for Approval**: Mengirim package ke alur review.

## Kelola Elemen & Upload Langsung Tier-3 (`/ppap/{id}/elements`)
- **Approval Status** (`approval_status`): `pending`, `submitted`, `approved`, `rejected`, atau `waived`.
- **Attachment File**: Multi-file vault dengan checksum SHA-256, ukuran file, MIME type, opsional `document_tag`, dan `expiration_date`.
- **Comments / Audit Remarks**: Umpan balik reviewer atau catatan upload.
- **Tips Vendor Tier-3:** Role internal (`quality_engineer`, `engineering`, `admin`) dapat mengunggah PDF/CoC langsung atas nama supplier kecil tanpa perlu login portal vendor.

## Mengubah Submission Level (`/ppap/{id}/edit`)
- Mengubah `level` akan memperbarui `submission_level` sekaligus menyinkronkan ulang `requirement_type` setiap elemen terhadap matriks CSR customer.
