# Memulai & Alur Handoff Antar Role

Selamat datang di eQMS. Guidebook ini menjelaskan **apa yang harus Anda lakukan sesuai role Anda**, **apa yang perlu ditunggu dari role terkait lainnya**, serta **cara kerja setiap modul dan form**.

## Urutan End-to-End yang Direkomendasikan

Ikuti urutan ini untuk setiap peluncuran Part baru (khususnya assembly Tier-2 dengan komponen Tier-3 yang dibeli):

1. **Admin** menyiapkan User (beserta role dan `supplier_id` untuk vendor eksternal) serta approval **Workflow**.
2. **Engineering / Quality Engineer** membuat **Customer** + **CSR Profile** (`default_submission_level`, threshold `Ppk`/`Cpk`, IMDS, matriks 18 elemen) dan daftar **Supplier** Tier-3.
3. **Engineering** membuat **Part** + **Part Revision** awal, lalu menyusun **BOM Hierarchy** yang menghubungkan child part (purchased / in-house) ke parent revision.
4. **Engineering** mengunggah **Drawing** & **Characteristic**, lalu membuat **DFMEA**.
5. **Quality Engineer / Engineering** melengkapi **Process Flow → PFMEA → Control Plan → Work Instruction** dan menautkan key characteristic (**Golden Thread**).
6. **Supplier (atau SQE internal)** mengunggah dokumen elemen **PPAP** / CoC untuk child part Tier-3; **Quality Engineer** meninjau dan menyetujui PPAP child terlebih dahulu.
7. **Quality Engineer** meninjau dan menyetujui parent **PPAP Package** (otomatis terisi dari CSR Profile Customer).
8. **Quality Engineer / Admin** melakukan release **Part Revision** yang sudah `APPROVED` ke produksi. **Production** kemudian dapat melihat Part yang sudah released dan menjalankan Work Instruction.

## Matriks Handoff Antar Role

| Saat Anda menyelesaikan… | Role berikutnya yang bertindak | Apa yang Anda tunggu |
| :--- | :--- | :--- |
| Permintaan akun user baru | **Admin** | Penetapan role (dan `supplier_id` untuk vendor eksternal) |
| Setup Customer & CSR Profile | **Engineering** | Pembuatan Part & BOM menggunakan customer tersebut |
| Submit Part Revision | **Approver (QE / Admin / Engineering)** | Keputusan approval agar revision mencapai status `APPROVED` |
| Menambahkan Child Part ke BOM | **Supplier** (atau **SQE**) | Upload & approval PDF/CoC PPAP Tier-3 |
| Perubahan Drawing / Characteristic | **QE / Engineering** | Review terhadap PFMEA, Control Plan & PPAP yang ditandai |
| ECN / 4M Change Request pada child part | **Engineering / QE** | Impact assessment & penyelesaian sebelum parent release |
| Part Revision & PPAP sudah Approved | **Quality Engineer / Admin** | Production release secara atomik (state `RELEASED`) |
| Masalah produksi / WI usang | **Quality Engineer / Engineering** | Revisi Control Plan, Work Instruction, atau pengajuan ECR |
