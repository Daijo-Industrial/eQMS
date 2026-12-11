# Prerequisites: What Must Be Created First

Before creating a **Part** and building its PPAP package, set up these master records in order:

## 1. Users & Roles (**Admin**)
- Ensure internal team members have `admin`, `engineering`, `quality_engineer`, or `production` roles.
- If a Tier-3 vendor will log in themselves, create the **Supplier** first, then create the user with role `supplier` and bind their `supplier_id`.

## 2. Approval Workflows (**Admin**)
- Confirm active workflows and step order under `/admin/workflows` so submissions route cleanly for approval.

## 3. Customer & CSR Profile (**Engineering / QE**)
- Create the Tier-1 **Customer** (`/customers/create`).
- Immediately configure its **CSR Profile & PPAP Submission Matrix** on `/customers/{id}`:
  - `default_submission_level` (1–5)
  - `ppk_threshold` (default `1.67`) & `cpk_threshold` (default `1.33`)
  - `psw_format`, `imds_required`, and `csr_notes`
  - Element matrix overrides (`Submit (S)`, `Retain (R)`, `Waived (N/A)`)
- *Why first?* Any PPAP created for a part linked to this customer automatically inherits its default level and element requirements instead of blindly defaulting to Level 3.

## 4. Suppliers (**Engineering / QE**)
- Create Tier-3 sub-suppliers under `/suppliers/create` before creating purchased child parts so ownership and portal isolation link cleanly.

## 5. Child Parts Before Parent Assembly BOM (**Engineering**)
- Create Tier-3 purchased and in-house sub-component **Parts** first, then link them to the parent assembly's `PartRevision` inside the **BOM & Where-Used** tab.
