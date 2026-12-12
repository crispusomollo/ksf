Here is a clean, professional README.md for the root of your monorepo (~/projects/enterprise-ecosystem/README.md).
markdown
# Enterprise Ecosystem

A modular, in-house enterprise platform built around a **Shared Core, Isolated Domains** architecture. A central ERP platform manages shared accounting, procurement, and identity services while seven domain applications plug into it via decoupled event queues and isolated databases.

---

## Architecture Overview

```text
enterprise-ecosystem/
├── apps/
│   └── core-enterprise/        # Phase 1: Central General Ledger, Chart of Accounts, SSO & Payment Hub
└── packages/
    └── shared-contracts/       # Shared event schemas, DTOs, and cross-module contracts
Use code with caution.

Database Isolation Strategy (PostgreSQL)

Each domain operates in its own isolated PostgreSQL database to prevent operational bugs or heavy transaction loads from impacting other entities:
• core_enterprise_db — Master Entities, Chart of Accounts, Double-Entry General Ledger, Consolidated Budgets, Procurement, and Audit Logs.
• sacco_db — SACCO member savings, share capital, loan schedules, guarantors, and interest accruals.
• school_db — School & Training Institute student records, admissions, exams, and fee billing.
• operations_db — Church administration, Prayer Mountain bookings, Property project BOQs, and Media ad-sales.

Tech Stack

• Backend: PHP 8.4+ / Laravel 13
• Frontend: React + Inertia.js + Tailwind CSS (built with Vite)
• Databases: PostgreSQL 19 (isolated per domain)
• Queues & Caching: Redis (phpredis)

Local Development Setup (WSL Ubuntu)


1. Start Local Services

Ensure PostgreSQL and Redis are running in your WSL environment:
bash
sudo service postgresql start
sudo service redis-server start
Use code with caution.

2. Install Dependencies & Configure Environment

bash
cd apps/core-enterprise

# Install PHP and Node dependencies
composer install
npm install --legacy-peer-deps

# Copy environment file and generate application key
cp .env.example .env
php artisan key:generate
Use code with caution.
Update apps/core-enterprise/.env with your PostgreSQL credentials:
env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=core_enterprise_db
DB_USERNAME=enterprise_admin
DB_PASSWORD=StrongPassword123!
Use code with caution.

3. Run Database Migrations & Build Assets

bash
php artisan migrate
npm run build
Use code with caution.

4. Start the Development Server

Run the Laravel backend and Vite dev server in separate terminal tabs:
bash
# Terminal 1 (Backend)
php artisan serve

# Terminal 2 (Frontend HMR)
npm run dev
Use code with caution.
Visit http://localhost:8000 in your browser.

Phased Roadmap

• [x] Phase 0: Monorepo scaffolding, native WSL PostgreSQL multi-database isolation, and GitHub CI baseline.
• [ ] Phase 1 (Current): Core General Ledger, 7-Entity Master, Chart of Accounts, Double-Entry Posting Engine, and M-Pesa/Bank Payment Gateway Hub.
• [ ] Phase 2: SACCO Core & School/Training Institute modules connected via Redis event queues.
• [ ] Phase 3: Property Project Costing, Prayer Mountain Bookings, Church Administration, and Media Ad-Sales.
• [ ] Phase 4: Executive BI dashboards connected to a read-only reporting replica.

---

