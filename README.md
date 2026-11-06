# eQMS — Enterprise Quality Management System

An enterprise Quality & Engineering Management System built for **PT Daijo Industrial**. Manages manufacturing quality processes compliant with **IATF 16949 / ISO 9001**, including APQP / PPAP Level 1–5 Tracking, 4M Engineering Change Requests (ECR/ECN), Technical Drawing Revision Vaulting, Industrial Authoring, and Supplier Submissions.

---

## Core Modules

### 1. Engineering Change Requests & Deviation Control (4M ECR / ECN)
* **4M Change Taxonomy**: Evaluates and records change impacts across Man, Machine, Material, and Method before/after deltas.
* **Customer EO / Logbook Integration**: Cross-references internal engineering changes with Customer Engineering Orders (EO).
* **Temporary Deviations**: Supports temporary deviations with lot-quantity capping and expiry milestones.
* **Downstream Propagation**: Automatically updates linked downstream documents (PFD, CP, WI) upon approval.

### 2. Engineering Drawings & Revision Control
* **Document Numbering & Revision Tracking**: Full revision history with draft, pending approval, released, and rejected states.
* **Multi-Revision Vaulting & Previews**: Inline PDF/image previewing with 100MB upload capacity.
* **Characteristics Management**: Manage critical-to-quality (CTQ) and key characteristics attached to drawings.

### 3. 18-Element APQP / PPAP Quality Vault
* **Complete AIAG / VDA 18-Element Matrix**: Design Records, DFMEA, Process Flow, Control Plan, Initial Sample Inspection Report, PSW, and more.
* **Multi-File Vaulting & Integrity**: SHA-256 checksum hashing for tamper evidence, expiration alert tracking, and file-level audit signoffs.
* **Batch Document Ingestion**: Bulk-upload legacy PDF certificates, test reports, and inspection records.

### 4. Industrial Authoring Suite
* **DFMEA / PFMEA**: Dynamic Risk Priority Number (RPN = Severity × Occurrence × Detection) authoring with revision histories.
* **Process Flow Diagram (PFD)**: Step-by-step manufacturing operation authoring.
* **Control Plans (CP)**: Machine, process characteristic, specification, and sampling frequency management.
* **Work Instructions (SOP / WI)**: Visual work instruction authoring with draft locking mechanisms.

### 5. Role-Based Workflow & Multi-Tier Approvals
* **Configurable Approval Workflows**: Role-specific approval gates (Engineering Lead, Quality Manager, Plant General Manager).
* **Rejection Feedback Loop**: Rejection feedback notes with one-click reopening to draft for iterative authoring.
* **Supplier Submission Portal**: External supplier portal for initial PPAP evidence uploads and review tracking.
* **IATF 16949 Audit Trail**: Immutable event logging on all create, edit, approval, and archive actions.

---

## Architecture & Performance

* **Runtime**: FrankenPHP Worker Mode with Laravel Octane and PHP 8.3 JIT tracing for sub-15ms Time to First Byte (TTFB).
* **In-Memory Acceleration**: Redis caching, session store, and background queue broker to minimize disk I/O on NAS storage.
* **Database Tuning**: MySQL 8.4 calibrated with 512MB buffer pool and IOPS throttling for mechanical hard drive durability.
* **Containerization**: Multi-stage Docker image combining frontend build, Composer dependencies, FrankenPHP runtime, and background queue workers with explicit hardware limits.
* **CI/CD Pipeline**: GitHub Actions runs test suites and publishes container images to GitHub Container Registry (`ghcr.io`), while Watchtower manages automated zero-downtime updates on the NAS.

---

## Local Development (Laravel Sail)

### Prerequisites
* Docker Engine / Docker Desktop
* Git

### Installation

```bash
# 1. Clone repository and setup environment
git clone https://github.com/raymondlay023/eqms.git
cd eqms
cp .env.example .env

# 2. Start Sail environment
./vendor/bin/sail up -d

# 3. Install dependencies
./vendor/bin/sail composer install
./vendor/bin/sail npm install

# 4. Initialize database and compile assets
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail npm run build
```

Application URL: `http://localhost`

### Demo User Accounts

| Role | Email | Password | Scope |
|---|---|---|---|
| System Admin | `admin@eqms.local` | `password` | Full system access & role management |
| Engineering Lead | `engineer@eqms.local` | `password` | Parts, Drawings, ECR/ECN, DFMEA |
| Quality Engineer | `quality@eqms.local` | `password` | PPAP Quality Vault, Control Plans, Approvals |
| Production Manager | `production@eqms.local` | `password` | Work Instructions, Deviations, Approvals |
| External Supplier | `supplier@eqms.local` | `password` | Supplier Portal & Submissions |

---

## Testing

```bash
./vendor/bin/sail test
```

* **107 Automated Tests**
* **611 Assertions**
* **100% Pass Rate**

---

## Production Deployment

For deploying to Synology NAS (Container Manager) with FrankenPHP Octane Worker Mode and Watchtower auto-deployments, see the [Synology NAS Deployment Guide](synology_nas_deployment_guide.md).

---

## License

Proprietary enterprise software developed for **PT Daijo Industrial**. All rights reserved.
