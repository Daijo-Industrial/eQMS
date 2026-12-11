# Quality Engineer Guide (`quality_engineer`)

Quality Engineers own **CSR compliance, PPAP vaults, Tier-3 supplier quality, Core Tools (Process Flow, PFMEA, Control Plan, Work Instructions), and the production release gate**.

## What You Can Do

- Configure **Customer CSR Profiles** (`/customers/{id}`): default submission level (1–5), `Ppk` / `Cpk` thresholds, PSW format, IMDS requirement, and 18-element matrix (`S` / `R` / `N/A`).
- Create, manage, and audit **PPAP Quality Vaults** (`/ppap`):
  - Upload Tier-3 PDFs/CoCs directly onto child part elements (no vendor login required).
  - Batch-upload vault PDFs and audit individual files with status and remarks.
- Maintain **Process Flows**, **PFMEAs**, **Control Plans**, and **Work Instructions** (including lock/unlock).
- Clear Golden Thread **`needs_review` warning banners** via **Mark Reviewed** (writes a `review_acknowledged` audit event).
- **Release approved Part Revisions to production** once all blockers clear.
- Manage **Suppliers**, **Supplier Submissions**, **Parts/BOM**, **Drawings**, **DFMEA**, **ECN/4M**, and view the **Audit Log**.

## Release Blockers Checked Automatically

When you click **Release** on a `PartRevision`, the system checks:
1. Revision state is `APPROVED`.
2. Required APQP pillars are approved.
3. Mandatory PPAP elements (`requirement_type = 'submit'`) are `approved` or `waived`.
4. No unresolved ECR exists on the part **or any descendant BOM child part**.
5. Every BOM child part with `is_ppap_required = true` has an `approved` or `waived` PPAP.

## What You Wait For From Others

- **Engineering** to create Parts, Drawings, Characteristics, DFMEAs, and resolve engineering ECRs.
- **Suppliers** (if using portal logins) to upload Tier-3 element evidence and submissions.
- **Admin** for new user accounts, roles, or workflow changes.
