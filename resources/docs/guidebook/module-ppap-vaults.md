# Module Guide: PPAP Quality Vaults

**Depends on:** `Part` (and ideally `Customer` with CSR Profile configured; `Supplier` for Tier-3 parts).

## Create PPAP Package Form (`/ppap/create`)
- **Target Part** *(required)* — Dropdown excludes rejected/archived parts. Selecting a part automatically picks its Customer's **default submission level** (via Alpine.js) and displays a hint showing the customer default.
- **Submission Level** — `Use Customer Default` or override to Level `1`–`5`. Saves both `level` and `submission_level` (`level_1`..`level_5`).
- On creation, all active elements from `PpapElementDefinition` are seeded with their CSR `requirement_type` (`submit`, `retain`, or `waived`).

## Vault Overview (`/ppap/{id}`)
- Shows readiness %, missing gaps, fulfilled count, native module links, expiring/expired cert alerts, CSR chips (`Ppk`, `IMDS Required`), and any active **Requires Review** banner.
- Each element row displays its requirement badge (**S** / **R** / **N/A**), approval status, reviewer, and attached vault files.
- **Batch Upload PDFs**: Upload multiple vault documents in one action.
- **Submit for Approval**: Sends the package into review.

## Manage Elements & Direct Tier-3 Uploads (`/ppap/{id}/elements`)
- **Approval Status** (`approval_status`): `pending`, `submitted`, `approved`, `rejected`, or `waived`.
- **Attachment File**: Multi-file vaulting with SHA-256 checksum, file size, MIME type, optional `document_tag`, and `expiration_date`.
- **Comments / Audit Remarks**: Reviewer feedback or upload context.
- **Tip for Tier-3 Vendors:** Internal `quality_engineer`, `engineering`, and `admin` users can upload PDFs/CoCs directly on behalf of small Tier-3 suppliers — no vendor portal login is required.

## Updating Submission Level (`/ppap/{id}/edit`)
- Changing `level` updates `submission_level` and automatically resyncs every element's `requirement_type` against the customer CSR matrix.
