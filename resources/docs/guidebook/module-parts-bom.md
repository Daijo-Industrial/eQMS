# Module Guide: Parts, Revisions & BOM Hierarchy

**Depends on:** `Customer` (optional, recommended for CSR defaults), `Supplier` (for purchased Tier-3 parts).

## Part Master Form (`/parts/create`, `/parts/{id}/edit`)
- **Part Number** *(required)* — Unique internal part identifier.
- **Name** *(required)* — Human-readable part/assembly name.
- **Model** — Optional vehicle/program/model name (searchable).
- **Revision** *(required)* — Initial revision code (e.g., `A`, `01`).
- **Customer** & **Customer Part Number** — Links this part to a Tier-1 customer's CSR profile and cross-reference number.
- **Supplier** — Assigns the responsible Tier-3 vendor (enables supplier portal isolation).
- **Status** — Enum-cast lifecycle (`draft`, `pending_approval`, `review_required`, `active`, `rejected`, `archived`).
- **Effective Date** — Target/actual effective date.

> Released parts cannot be edited directly without an ECR — create a new `PartRevision` instead.

## Part Revisions & APQP Gates
- Each `PartRevision` tracks state (`draft` → `submitted` → `approved` → `released` → `superseded`).
- **Initialize APQP Gates**: Automatically creates the 6 standard APQP gates on the latest revision.
- **Atomic Release**: Releasing a new revision supersedes the prior released revision and makes the part visible to **Production**.

## BOM & Where-Used Tab (`/parts/{part}` → **BOM & Where-Used**)
- Links a **Parent `PartRevision`** to **Child `Part`** records (with optional pinned `child_part_revision_id`).
- **Add Child Part Form fields:**
  - `child_part_id` *(required)* — Prevents self-references and multi-level circular loops automatically.
  - `quantity` & `unit` — Usage per parent assembly (e.g., `2 pcs`).
  - `sourcing_type` — `purchased` (Tier-3), `in_house`, or `assembly`.
  - `is_ppap_required` — When enabled, an unapproved/missing child PPAP blocks parent `PartRevision` release.
  - Toggle **Mark Optional / Mark Required** or **Remove** directly from the table (internal roles only).
- **Where Used (Parent Assemblies)** table automatically lists every parent assembly consuming this part.
