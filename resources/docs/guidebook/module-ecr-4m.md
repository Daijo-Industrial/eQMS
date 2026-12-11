# Module Guide: Change Management (ECN / 4M)

**Depends on:** Affected `Part`, `PartRevision`, `Drawing`, or other controlled entity.

## Change Request Form (`/change-requests/create`)
- **CR Number** — Auto-generated in `ECR-YYYY-XXXX` format if omitted.
- **Affected Entity** — Target `Part`, `PartRevision`, or `Drawing` (automatically inherits `customer_id`).
- **Title & Description** — Clear summary of the requested change.
- **4M Category** (`category_4m`) — `material`, `machine` (Machine / Tooling), `method` (Method / Process), or `man` (Man / Operator).
- **Change Nature** — Permanent vs. temporary (temporary changes support `temp_start_date`, `temp_end_date`, `temp_lot_quantity`).
- **Before / After Condition** — Side-by-side technical change record.
- **Customer Notification / Approval** — Checkboxes for `customer_notified`, `customer_approval_required`, `customer_approved`, plus `customer_eo_number`, `information_date`, `training_date`, and `effective_date`.
- **Priority & Remarks**.

## Automatic Impact Propagation (Including Recursive BOM)
- Creating a Change Request calls `WorkflowEngine::propagateImpact()`:
  - Collects deduplicated downstream artifacts for the affected part.
  - **Recursively traverses the BOM upward** (with cycle protection) and flags every ancestor `Part`, `PartRevision`, and `PpapPackage` inside `change_request_impacts`.
- While a child-part ECR remains unresolved (`status` not `resolved`/`rejected`), **parent `PartRevision` production release is automatically blocked**.

## 4M Logbook (`/change-requests/logbook`)
- Import and export structured 4M change logbooks directly from the UI.
