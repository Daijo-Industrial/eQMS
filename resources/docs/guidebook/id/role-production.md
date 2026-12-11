# Panduan Production (`production`)

Production menggunakan eQMS di area shop-floor untuk membaca informasi Part yang **sudah approved & released** serta menjalankan dokumen kendali manufaktur.

## Apa yang Bisa Anda Lakukan

- **Melihat Part yang Sudah Released** (`/parts`): Anda dapat membuka setiap Part yang memiliki revision efektif berstatus **Released**. Part yang masih draft/unreleased dibatasi (`403`) agar operator tidak bekerja dari spesifikasi yang belum disetujui.
- **Process Flow, PFMEA, Control Plan & Work Instruction**: Meninjau dokumen manufaktur aktif serta Work Instruction shop-floor yang terkunci (locked).
- **Notifikasi & Approval**: Memeriksa notifikasi dan menindaklanjuti approval yang ditugaskan kepada Anda.

## Apa yang Anda Tunggu dari Role Lain

- **Part belum terlihat?** Tunggu **Quality Engineer / Admin** melakukan release `PartRevision` ke produksi.
- **Ketidaksesuaian proses / alat ukur / instruksi?** Hubungi **Quality Engineer** atau **Engineering** untuk membuat 4M Change Request atau merevisi Control Plan / Work Instruction. Jangan bekerja menggunakan revisi lama atau belum disetujui.

## Area yang Dibatasi

- Part unreleased, Drawing, DFMEA, ECN/4M Change Request, PPAP Vault, direktori Customer/Supplier, Audit Log, menutup banner `needs_review`, dan `/admin/*`.
