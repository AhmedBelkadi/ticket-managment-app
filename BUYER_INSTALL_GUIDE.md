# Ticket Management — Buyer Install Guide

Laravel **helpdesk / support ticket** script for CodeCanyon: multi-role tickets (Admin · Support · Customer), categories, priorities, **SLA due dates & breach indicators**, and **internal agent notes**.

---

## Prerequisites

| Requirement | Notes |
|-------------|--------|
| **PHP** 8.2+ | Extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` |
| **Composer** 2.x | [getcomposer.org](https://getcomposer.org) |
| **MySQL** 8.0+ (or MariaDB 10.6+) | Database name/user must match `.env` |
| **Node.js** 18+ (optional) | Only if you rebuild front-end assets with Vite |
| **Docker** + Compose v2 (optional) | Recommended one-command demo stack |

---

## Product features (Sprint A)

- **Categories** — Technical Support, Billing, Sales, Account, General (seeded; selected on ticket create)
- **Priorities** — Low / Medium / High / Urgent
- **SLA tracking** — `due_date` is set automatically from priority (Low 72h · Medium 48h · High 24h · Urgent 8h); open tickets past due show a **BREACHED** badge
- **Internal notes** — Support agents can post notes hidden from customers (`is_internal`)
- **RBAC** — Administrateur, Support, Utilisateur with permission matrix

---

## Demo credentials

After seeding, sign in with:

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `password` |
| Support | `support1@example.com` | `password` |
| Customer | `user1@example.com` | `password` |

Additional seeded accounts: `support2@…`–`support5@…`, `user2@…`–`user10@…` (same password).

---

## Option A — Docker (recommended for demo / review)

From the project root:

```bash
cp .env.example .env
docker compose up -d --build
```

What starts:

| Service | Role | Host port |
|---------|------|-----------|
| `nginx` | Web server | **http://localhost:8080** |
| `app` | PHP-FPM 8.2 + Composer + migrate/seed | — |
| `mysql` | MySQL 8 with DB `ticket_management` | `3306` |

Database credentials (must match `.env.example`):

```text
DB_DATABASE=ticket_management
DB_USERNAME=ticket
DB_PASSWORD=secret
MYSQL_ROOT_PASSWORD=rootsecret
```

The app container copies `.env.example` if needed, points `DB_HOST` at `mysql`, runs `composer install`, `key:generate`, `migrate`, and `db:seed`.

Open **http://localhost:8080** and log in with the demo credentials above.

Stop / reset:

```bash
docker compose down
# wipe DB volume:
docker compose down -v
```

---

## Option B — Shared hosting / VPS (standard install)

### 1. Upload & extract

Upload the script to your hosting account (or clone onto a VPS). Point the web root / document root at the **`public/`** directory.

### 2. Create a MySQL database

Create a database and user matching `.env.example` (or update `.env` to match your panel):

```text
Database: ticket_management
Username: ticket
Password: secret
Host:     127.0.0.1   (or your host’s MySQL hostname)
Port:     3306
```

### 3. Configure environment

```bash
cp .env.example .env
# edit .env → set APP_URL, DB_* to your panel values
```

### 4. Install PHP dependencies

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
```

### 5. Migrate & seed

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

### 6. Permissions

Ensure the web server can write to:

```text
storage/
bootstrap/cache/
```

Typical Linux:

```bash
chmod -R ug+rwx storage bootstrap/cache
```

### 7. Front-end assets (optional)

Pre-built public assets ship with the template styling. To rebuild:

```bash
npm install
npm run build
```

### 8. Visit the site

Open your `APP_URL` and sign in with the demo credentials.

---

## Quick SQLite lab (no MySQL)

Useful for a 2-minute local smoke test without Docker/MySQL:

```bash
cp .env.example .env
# set DB_CONNECTION=sqlite and comment out MySQL vars
touch database/database.sqlite
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

---

## Roles at a glance

| Role | Typical use |
|------|-------------|
| **Administrateur** | Assign tickets, close tickets, manage users/roles/permissions |
| **Support** | Work assigned tickets, reply, add internal notes, resolve |
| **Utilisateur** | Create tickets (category + priority), reply publicly, view own SLA |

---

## Support & license

You receive the full Laravel source for use on your (or your client’s) projects per the marketplace license. Do **not** redistribute the source as a competing CodeCanyon item.

For install issues, include: PHP version, whether you used Docker or shared hosting, and the exact artisan/Composer error text.

---

## Project layout (buyer view)

```text
TicketManagement/
├── app/                  # Models, controllers, SlaCalculator
├── database/migrations/  # Schema + SLA columns
├── database/seeders/     # Demo users, categories, tickets
├── docker/               # Nginx config + PHP entrypoint
├── docker-compose.yml
├── Dockerfile
├── public/               # Web root
├── resources/views/      # Blade UI
├── .env.example
└── BUYER_INSTALL_GUIDE.md
```
