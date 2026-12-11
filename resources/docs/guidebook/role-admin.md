# Administrator Guide (`admin`)

Administrators have full access across the eQMS, plus exclusive control over `/admin/*` governance screens.

## Your Core Responsibilities

1. **User & Role Management** (`/admin/users`)
   - Create/edit user accounts, assign one or more roles (`admin`, `engineering`, `quality_engineer`, `supplier`, `production`), and reset passwords.
   - Always assign a valid **`supplier_id`** for external `supplier` accounts so data isolation enforces correctly.
2. **Workflow Configuration** (`/admin/workflows`)
   - Define approval workflows and ordered steps for controlled documents and parts.
3. **Parts Trash Recovery** (`/admin/parts/trash`)
   - Restore soft-deleted parts or permanently purge obsolete records.
4. **Governance & Backup Release Authority**
   - You can also perform production releases, review PPAP elements, and acknowledge `needs_review` banners when covering for a Quality Engineer.

## Who Waits on You

- **All new users** wait for account creation and role assignment before signing in.
- **External Tier-3 vendors** wait for `supplier_id` binding before they can see their own PPAP packages or submissions.
- **Engineering / Quality** wait on workflow step updates when approval chains change.

## What You Wait For From Others

- **Engineering** to submit accurate part masters, BOMs, drawings, and ECRs.
- **Quality Engineers** to validate PPAP elements, CSR compliance, and child BOM readiness before production release.
