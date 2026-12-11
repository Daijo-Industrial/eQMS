# Production Guide (`production`)

Production uses the eQMS on the shop floor to read **approved, released** part information and execute manufacturing controls.

## What You Can Do

- **View Released Parts** (`/parts`): You can open any part that has an effective **Released** revision. Draft/unreleased-only parts are restricted (`403`) so operators never work from unapproved specifications.
- **Process Flows, PFMEAs, Control Plans & Work Instructions**: Review current manufacturing documents and locked shop-floor instructions.
- **Notifications & Approvals**: Check assigned approvals and notifications.

## What You Wait For From Others

- **Part not visible?** Wait for **Quality Engineer / Admin** to release the `PartRevision` to production.
- **Process / gauge / instruction mismatch?** Contact **Quality Engineer** or **Engineering** to raise a 4M Change Request or revise the Control Plan / Work Instruction. Do **not** work off outdated or unapproved revisions.

## Restricted Areas

- Unreleased parts, Drawings, DFMEAs, ECN/4M Change Requests, PPAP Vaults, Customers/Suppliers directories, Audit Log, clearing `needs_review` banners, and `/admin/*`.
