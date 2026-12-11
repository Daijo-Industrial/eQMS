# Engineering Guide (`engineering`)

Engineering owns the product definition: **Parts, Revisions, BOM Hierarchy, Drawings, Characteristics, DFMEAs, and ECN/4M Change Requests**.

## What You Can Do

- **Parts & Revisions** (`/parts`): Create parts, add new revisions, submit revisions for approval, and inspect APQP gate readiness & the traceability matrix.
- **BOM & Where-Used** (tab on `/parts/{part}`): Link Tier-3 purchased or in-house child parts to a parent `PartRevision`, set quantities/sourcing types, toggle `is_ppap_required`, and inspect parent assemblies.
- **Drawings & Characteristics** (`/drawings`): Upload drawing revisions, preview/download files, and manage key/standard characteristics.
- **DFMEA** (`/dfmea`): Create and revise Design FMEAs and request approval.
- **ECN / 4M Change Requests** (`/change-requests`): Initiate change requests, import/export the 4M logbook, and resolve ECRs.
- **Customers, Suppliers, Core Tools & PPAP**: Configure Customer CSR Profiles, Supplier records, Process Flows, PFMEAs, Control Plans, Work Instructions, and PPAP Packages (including direct Tier-3 uploads).
- **Audit Log** (`/audit-log`): View full traceability history.

## What You Cannot Do (Must Wait For)

- **Production Release** (`RELEASED` state) → wait for **Quality Engineer** or **Admin**.
- **Clearing `needs_review` banners** on PFMEA, Control Plan, or PPAP → wait for **Quality Engineer** or **Admin**.
- **User accounts, workflows & parts trash** → wait for **Admin**.

## Who Waits on You

- **Quality Engineer** waits for you to create the Customer/Part/BOM, upload released Drawing revisions, define Characteristics, and resolve Engineering Change Requests before releasing a part.
- **Production** waits on released Part Revisions derived from your approved drawings and DFMEAs.
