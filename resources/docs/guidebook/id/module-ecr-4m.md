# Panduan Modul: Change Management (ECN / 4M)

**Bergantung pada:** `Part`, `PartRevision`, `Drawing`, atau entitas terkendali lainnya.

## Form Change Request (`/change-requests/create`)
- **CR Number** — Otomatis dibuat dengan format `ECR-YYYY-XXXX` jika dikosongkan.
- **Affected Entity** — Target `Part`, `PartRevision`, atau `Drawing` (otomatis mewarisi `customer_id`).
- **Title & Description** — Ringkasan jelas perubahan yang diajukan.
- **4M Category** (`category_4m`) — `material`, `machine` (Machine / Tooling), `method` (Method / Process), atau `man` (Man / Operator).
- **Change Nature** — Permanen vs. sementara (perubahan sementara mendukung `temp_start_date`, `temp_end_date`, `temp_lot_quantity`).
- **Before / After Condition** — Catatan kondisi teknis sebelum dan sesudah perubahan.
- **Customer Notification / Approval** — Checkbox `customer_notified`, `customer_approval_required`, `customer_approved`, ditambah `customer_eo_number`, `information_date`, `training_date`, dan `effective_date`.
- **Priority & Remarks**.

## Propagasi Dampak Otomatis (Termasuk BOM Rekursif)
- Membuat Change Request memanggil `WorkflowEngine::propagateImpact()`:
  - Mengumpulkan artefak downstream yang terdeduplikasi untuk Part terdampak.
  - **Menelusuri BOM ke atas secara rekursif** (dengan proteksi siklus) dan menandai setiap parent `Part`, `PartRevision`, serta `PpapPackage` di dalam `change_request_impacts`.
- Selama ECR pada child part belum diselesaikan (`status` bukan `resolved`/`rejected`), **production release parent `PartRevision` otomatis diblokir**.

## Logbook 4M (`/change-requests/logbook`)
- Import dan export logbook perubahan 4M terstruktur langsung dari UI.
