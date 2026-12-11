# Module Guide: Approvals, Release Control & Admin

## Approvals (`/approvals`)
- View all approval tasks assigned to you, approve with remarks, or reject with feedback (rejected records display a warning banner and can be reopened as draft where supported).

## Production Release Control (`PartRevision`)
Only **Quality Engineer** and **Admin** roles can click **Release** on `/parts/{part}`. All blockers must be zero:
1. Revision state is `APPROVED`.
2. APQP pillars are approved via `WorkflowEngine`.
3. Mandatory PPAP elements (`requirement_type = 'submit'`) are `approved` or `waived`.
4. No unresolved ECR exists on the part **or any descendant BOM child part**.
5. Every BOM child part with `is_ppap_required = true` has an `approved` or `waived` PPAP.

## Audit Log (`/audit-log` — Internal Roles Only)
- Immutable record of creations, updates, approvals, rejections, BOM changes, CSR updates, `review_flagged`, and `review_acknowledged` events.

## Admin Console (`/admin/*` — Admin Only)
- **Users** (`/admin/users`) — Manage accounts, assign roles, reset passwords, and bind `supplier_id` for external vendors.
- **Workflows** (`/admin/workflows`) — Create and edit versioned approval workflows and ordered steps.
- **Parts Trash** (`/admin/parts/trash`) — Restore soft-deleted parts or permanently purge them.
