# Panduan Administrator (`admin`)

Administrator memiliki akses penuh di seluruh eQMS, ditambah kendali eksklusif atas halaman tata kelola `/admin/*`.

## Tanggung Jawab Utama Anda

1. **User & Role Management** (`/admin/users`)
   - Membuat/mengedit akun user, menetapkan satu atau lebih role (`admin`, `engineering`, `quality_engineer`, `supplier`, `production`), dan mereset password.
   - Pastikan **`supplier_id`** selalu terisi untuk akun eksternal `supplier` agar isolasi data berjalan dengan benar.
2. **Workflow Configuration** (`/admin/workflows`)
   - Mengatur approval workflow dan urutan step untuk dokumen terkendali serta Part.
3. **Parts Trash Recovery** (`/admin/parts/trash`)
   - Memulihkan (restore) Part yang terhapus sementara atau menghapus permanen (purge) data yang sudah obsolete.
4. **Tata Kelola & Otoritas Backup Release**
   - Anda juga dapat melakukan production release, meninjau elemen PPAP, dan menutup banner `needs_review` saat menggantikan Quality Engineer.

## Siapa yang Menunggu Anda

- **Semua user baru** menunggu pembuatan akun dan penetapan role sebelum bisa login.
- **Vendor eksternal Tier-3** menunggu pengikatan `supplier_id` agar dapat melihat PPAP Package dan submission milik mereka.
- **Engineering / Quality** menunggu pembaruan step workflow saat alur approval berubah.

## Apa yang Anda Tunggu dari Role Lain

- **Engineering** untuk memasukkan master Part, BOM, Drawing, dan ECR secara akurat.
- **Quality Engineer** untuk memvalidasi elemen PPAP, kepatuhan CSR, dan kesiapan BOM child sebelum production release.
