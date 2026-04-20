# Big Blossom Pos (Vanilla PHP)

Starter implementation for a capstone-ready POS using a standalone database setup.

## Implemented in this first slice

- App bootstrap, routing, and environment configuration
- Secure login/logout with CSRF and session hardening
- Role access control for admin and staff
- Admin page for staff account creation
- Shared database schema and sample seed data

## Project structure

- app/Core: Router, request/response, DB, CSRF, view renderer
- app/Support: Env loader, auth/session utilities, helpers
- app/Middleware: Auth, guest, role guards, single-branch context guard
- app/Controllers: Auth, dashboards, admin management
- app/Repositories: DB access layer for users, products, inventory, and transactions
- app/Views: Role-based UI pages
- database: schema and seed SQL

## Setup

1. Copy .env.example to .env.
2. Update DB credentials in .env.
3. Create/import database scripts in order:
   - database/schema.sql
   - database/seed.sql
4. Serve project from Laragon (project root) and open it in browser.

## Thermal printer auto-print (POS checkout)

- The staff POS supports silent direct thermal printing through QZ Tray (ESC/POS) and browser-print fallback.
- Install and run QZ Tray on the POS machine.
- In QZ Tray, trust/allow your POS site URL.
- In POS checkout, enable **Silent thermal print (QZ Tray)** and set printer name to your exact Windows queue name (for this machine: **XP-58 (copy 2)**).
- Click **Connect Printer** once to verify the printer is detected.
- Keep **Auto-print receipt after payment** enabled to print immediately after checkout.
- If QZ Tray is unavailable or printer lookup fails, POS automatically falls back to opening the browser print receipt window.

Environment options:
- THERMAL_PRINTER_NAME=XP-58 (copy 2)
- QZ_TRAY_ENABLED=true
- QZ_TRAY_SCRIPT_URL=https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.js

## Seed logins

- Admin:
  - Email: admin.main@pos.local
  - Password: Branch@123
- Staff:
  - Email: staff.main@pos.local
  - Password: Staff@123

## Security baseline included

- password_hash/password_verify
- CSRF token checks on all POST forms
- Session ID regeneration and inactivity timeout controls
- Role-based route gating
- Role-based account enforcement via users table roles

## Next implementation slices

1. Product and inventory CRUD
2. POS cart + checkout transaction flow
3. Reorder request lifecycle (pending, approved, rejected)
4. Sales and inventory reports
