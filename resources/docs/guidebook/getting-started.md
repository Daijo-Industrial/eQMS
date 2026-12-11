# Getting Started & End-to-End Handoffs

Welcome to the eQMS. This guidebook explains **what your role must do**, **what you wait for from other roles**, and **how every module and form works**.

## Recommended End-to-End Sequence

Follow this order for every new part launch (especially Tier-2 manufacturing assemblies with Tier-3 purchased children):

1. **Admin** sets up Users (with roles & `supplier_id` for external vendors) and approval Workflows.
2. **Engineering / Quality Engineer** creates the **Customer** + **CSR Profile** (`default_submission_level`, `Ppk`/`Cpk` thresholds, IMDS, 18-element matrix) and any Tier-3 **Suppliers**.
3. **Engineering** creates the **Part** + initial **Part Revision**, then builds the **BOM Hierarchy** linking purchased/in-house child parts to the parent revision.
4. **Engineering** uploads **Drawings** & **Characteristics**, then creates the **DFMEA**.
5. **Quality Engineer / Engineering** completes **Process Flow → PFMEA → Control Plan → Work Instructions** and links key characteristics (**Golden Thread**).
6. **Supplier (or internal SQE)** uploads **PPAP** element documents/CoCs for Tier-3 child parts; **Quality Engineer** reviews and approves child PPAPs first.
7. **Quality Engineer** reviews and approves the parent **PPAP Package** (auto-seeded from the Customer's CSR profile).
8. **Quality Engineer / Admin** releases the approved **Part Revision** to production. **Production** then views released parts and executes Work Instructions.

## Cross-Role Handoff Matrix

| When you complete… | Next role to act | What you wait for |
| :--- | :--- | :--- |
| New user account request | **Admin** | Role assignment (and `supplier_id` for external vendors) |
| Customer & CSR Profile setup | **Engineering** | Part & BOM creation using that customer |
| Part Revision submitted | **Approver (QE / Admin / Engineering)** | Approval decision so revision reaches `APPROVED` |
| Child Part added to BOM | **Supplier** (or **SQE**) | Tier-3 PPAP PDFs/CoCs uploaded & approved |
| Drawing / Characteristic change | **QE / Engineering** | Review of flagged PFMEA, Control Plan & PPAP |
| ECN / 4M Change Request on child part | **Engineering / QE** | Impact assessment & resolution before parent release |
| Approved Part Revision & PPAP | **Quality Engineer / Admin** | Atomic production release (`RELEASED` state) |
| Production issue / outdated WI | **Quality Engineer / Engineering** | Revised Control Plan, Work Instruction, or ECR |
