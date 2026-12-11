# Module Guide: Core Tools & Golden Thread

**Depends on:** `Part` (and `DrawingRevision` for Characteristics).

## Document Chain
1. **Drawings & Characteristics** (`/drawings`)
   - Upload controlled drawing revisions (preview/download, SHA-256 integrity).
   - Add **Characteristics** (name, `key`/`standard` type, specification, tolerance, measurement method, `is_critical`).
   - *Blocked when drawing is rejected or pending approval.*
2. **DFMEA** (`/dfmea`) — Design Failure Mode & Effects Analysis linked to the Part/Drawing.
3. **Process Flow** (`/process-flows`) — Ordered manufacturing process steps.
4. **PFMEA** (`/pfmea`) — Process FMEA linked to DFMEA & Process Flow (revisions track severity, occurrence, detection, RPN, recommended actions).
5. **Control Plan** (`/control-plans`) — Linked to PFMEA & Process Flow with control line items (control method, reaction plan).
6. **Work Instructions** (`/work-instructions`) — Linked to Control Plan, with **Lock / Unlock** controls for shop-floor execution.

## Golden Thread (`characteristic_links` & `needs_review`)
- `CharacteristicLink` ties a `Characteristic` ID across `ProcessFlow`, `Pfmea`, `ControlPlan`, and `WorkInstruction` with a `role` (`monitored`, `controlled`, `verified`) and optional `risk_rating` snapshot.
- `DependencyGraphService::syncPartChain()` writes both `ProcessFlow → PFMEA` and `Characteristic → linkable` edges into the traceability graph.
- When a special characteristic or risk rating changes, linked **PFMEA**, **Control Plan** (including any Control Plan referencing that PFMEA), and the Part's **PPAP Packages** are flagged with **`needs_review = true`** and `review_reason`.
- An amber **Requires Review** banner appears on those show pages; **Quality Engineer** or **Admin** clicks **Mark Reviewed** to clear it and write a `review_acknowledged` audit event.
