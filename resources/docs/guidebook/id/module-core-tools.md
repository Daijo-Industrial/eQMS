# Panduan Modul: Core Tools & Golden Thread

**Bergantung pada:** `Part` (dan `DrawingRevision` untuk Characteristic).

## Rantai Dokumen
1. **Drawings & Characteristics** (`/drawings`)
   - Upload revisi Drawing terkendali (preview/download, integritas SHA-256).
   - Tambahkan **Characteristic** (nama, tipe `key`/`standard`, spesifikasi, toleransi, measurement method, `is_critical`).
   - *Diblokir saat Drawing berstatus rejected atau pending approval.*
2. **DFMEA** (`/dfmea`) — Design Failure Mode & Effects Analysis yang tertaut ke Part/Drawing.
3. **Process Flow** (`/process-flows`) — Urutan langkah proses manufaktur.
4. **PFMEA** (`/pfmea`) — Process FMEA yang tertaut ke DFMEA & Process Flow (revisi mencatat severity, occurrence, detection, RPN, recommended actions).
5. **Control Plan** (`/control-plans`) — Tertaut ke PFMEA & Process Flow beserta item kontrol (control method, reaction plan).
6. **Work Instructions** (`/work-instructions`) — Tertaut ke Control Plan, dilengkapi kontrol **Lock / Unlock** untuk area shop-floor.

## Golden Thread (`characteristic_links` & `needs_review`)
- `CharacteristicLink` menautkan ID `Characteristic` ke `ProcessFlow`, `Pfmea`, `ControlPlan`, dan `WorkInstruction` beserta `role` (`monitored`, `controlled`, `verified`) dan snapshot `risk_rating`.
- `DependencyGraphService::syncPartChain()` menyinkronkan edge `ProcessFlow → PFMEA` dan `Characteristic → linkable` ke traceability graph.
- Saat special characteristic atau risk rating berubah, **PFMEA**, **Control Plan** (termasuk Control Plan yang merujuk PFMEA tersebut), dan **PPAP Package** Part terkait otomatis ditandai **`needs_review = true`** beserta `review_reason`.
- Banner peringatan kuning **Requires Review** muncul pada halaman detail terkait; **Quality Engineer** atau **Admin** dapat menekan **Mark Reviewed** untuk menutupnya dan mencatat event `review_acknowledged`.
