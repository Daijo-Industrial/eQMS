# Panduan Quality Engineer (`quality_engineer`)

Quality Engineer bertanggung jawab atas **kepatuhan CSR, PPAP Vaults, kualitas supplier Tier-3, Core Tools (Process Flow, PFMEA, Control Plan, Work Instruction), dan gate production release**.

## Apa yang Bisa Anda Lakukan

- Mengatur **Customer CSR Profile** (`/customers/{id}`): default submission level (1–5), threshold `Ppk` / `Cpk`, format PSW, kebutuhan IMDS, dan matriks 18 elemen (`S` / `R` / `N/A`).
- Membuat, mengelola, dan mengaudit **PPAP Quality Vault** (`/ppap`):
  - Upload langsung PDF/CoC Tier-3 ke elemen child part (tanpa perlu login vendor).
  - Batch upload PDF vault dan melakukan audit per file beserta status & remarks.
- Memelihara **Process Flow**, **PFMEA**, **Control Plan**, dan **Work Instruction** (termasuk lock/unlock).
- Menutup banner peringatan Golden Thread **`needs_review`** melalui tombol **Mark Reviewed** (otomatis mencatat audit event `review_acknowledged`).
- **Release Part Revision yang sudah `APPROVED` ke produksi** setelah seluruh blocker selesai.
- Mengelola **Supplier**, **Supplier Submission**, **Part/BOM**, **Drawing**, **DFMEA**, **ECN/4M**, dan melihat **Audit Log**.

## Release Blocker yang Dicek Otomatis

Saat Anda menekan **Release** pada sebuah `PartRevision`, sistem otomatis memeriksa:
1. State revision adalah `APPROVED`.
2. Seluruh pilar APQP wajib sudah approved.
3. Elemen PPAP wajib (`requirement_type = 'submit'`) berstatus `approved` atau `waived`.
4. Tidak ada ECR yang belum selesai pada Part tersebut **maupun child part BOM mana pun**.
5. Setiap child part BOM dengan `is_ppap_required = true` memiliki PPAP berstatus `approved` atau `waived`.

## Apa yang Anda Tunggu dari Role Lain

- **Engineering** untuk membuat Part, Drawing, Characteristic, DFMEA, dan menyelesaikan ECR teknis.
- **Supplier** (jika menggunakan login portal) untuk mengunggah bukti elemen Tier-3 dan submission.
- **Admin** untuk akun user baru, penetapan role, atau perubahan workflow.
