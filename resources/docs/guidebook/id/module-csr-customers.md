# Panduan Modul: Customers & CSR Profiles

**Bergantung pada:** Tidak ada (master data tingkat atas). Buat **sebelum** membuat Part atau PPAP Package milik customer.

## Form Customer Master (`/customers/create`, `/customers/{id}/edit`)
- **Name** *(wajib)* — Nama resmi customer Tier-1.
- **Code** *(wajib, unik)* — Kode singkat customer (mis. `OEM-APEX`).
- **Contact Name / Email / Phone** — Detail kontak SQE/buyer utama.
- **Address** — Alamat pabrik penerima.
- **Status** — `active` atau `inactive`.
- **Notes** — Persyaratan kualitas umum dan catatan akun.

## CSR Profile & PPAP Submission Matrix (`/customers/{id}`)
Disimpan di dalam `customers.ppap_config` dan otomatis diterapkan saat PPAP Package dibuat untuk Part milik customer ini:

- **Default Submission Level** (`1`–`5`) — Otomatis terpilih pada `/ppap/create` dan digunakan saat vault diinisialisasi otomatis.
- **Ppk Threshold** (default `1.67`) & **Cpk Threshold** (default `1.33`) — Ditampilkan sebagai chip konteks CSR pada halaman PPAP Vault.
- **PSW Format** — Identifikasi format Part Submission Warrant khusus customer.
- **IMDS / Material Reporting Required** — Checkbox yang tampil sebagai penanda pada PPAP Vault jika aktif.
- **CSR Notes** — Aturan khusus packaging, labeling, atau audit customer.
- **18-Element Requirement Matrix** — Override setiap elemen untuk level default aktif:
  - **Submit (S)** — Wajib dikirim ke customer & memblokir release jika belum approved/waived.
  - **Retain (R)** — Disimpan secara internal / di lokasi supplier; tidak memblokir submission customer.
  - **Waived (N/A)** — Dibebaskan secara eksplisit untuk customer/level tersebut.
