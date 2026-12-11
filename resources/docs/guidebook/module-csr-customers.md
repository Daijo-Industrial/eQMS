# Module Guide: Customers & CSR Profiles

**Depends on:** None (top-level master data). Create **before** creating customer-specific Parts or PPAP packages.

## Customer Master Form (`/customers/create`, `/customers/{id}/edit`)
- **Name** *(required)* — Tier-1 customer legal/operating name.
- **Code** *(required, unique)* — Short customer code (e.g., `OEM-A`).
- **Contact Name / Email / Phone** — Primary SQE/buyer contact details.
- **Address** — Receiving plant location.
- **Status** — `active` or `inactive`.
- **Notes** — General quality requirements and account notes.

## CSR Profile & PPAP Submission Matrix (`/customers/{id}`)
Stored inside `customers.ppap_config` and automatically applied when PPAP packages are created for any part linked to this customer:

- **Default Submission Level** (`1`–`5`) — Auto-selected on `/ppap/create` and used by auto-initialized part vaults.
- **Ppk Threshold** (default `1.67`) & **Cpk Threshold** (default `1.33`) — Shown as CSR context chips on PPAP vaults.
- **PSW Format** — Customer-specific Part Submission Warrant format identifier.
- **IMDS / Material Reporting Required** — Checkbox displayed on PPAP vaults when enabled.
- **CSR Notes** — Customer packaging, labeling, or audit rules.
- **18-Element Requirement Matrix** — Override any element for the active default level:
  - **Submit (S)** — Mandatory for customer submission & blocks release if unapproved/unwaived.
  - **Retain (R)** — Kept on file internally/at supplier location; does not block customer submission.
  - **Waived (N/A)** — Explicitly waived for this customer/level.
