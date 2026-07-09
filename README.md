# JobBoard API

RESTful API for a job board platform, built with **Laravel 11** and **Sanctum** token auth. Powers job postings, applications, CV uploads, and queued email notifications.

> Backend half of a decoupled full-stack project. Frontend repo: **[jobboard-client](https://github.com/Ailoarm/jobboard-client)** (Next.js 16).

**Live API:** [jobboard-api.ailoa.my.id](https://jobboard-api.ailoa.my.id) · **Live App:** [jobboard.ailoa.my.id](https://jobboard.ailoa.my.id)

---

## Architecture

Frontend and backend are deployed independently. The Laravel API runs on a self-hosted home server and is exposed to the public internet through a **Cloudflare Tunnel** — no open ports, no public IP, TLS terminated at Cloudflare's edge.

```mermaid
flowchart LR
    U[Browser] -->|HTTPS| V[Next.js on Vercel]
    V -->|REST / Bearer token| CF[Cloudflare Edge]
    CF -->|Cloudflare Tunnel| HS[Home Server]
    HS --> L[Laravel 11 API]
    L --> DB[(MySQL)]
    L --> Q[Queue Worker<br/>email notifications]
```

**Why this setup**
- **Cloudflare Tunnel** — publishes the API without exposing the server's IP or opening firewall ports; Cloudflare handles TLS + DDoS shielding.
- **Decoupled deploy** — frontend scales on Vercel's CDN; backend stays on owned hardware (full control, zero hosting cost).
- **Token auth (Sanctum)** — stateless, cross-origin friendly, no shared session/cookie domain needed.

---

## Tech Stack

| Layer | Tech |
|-------|------|
| Framework | Laravel 11, PHP 8.2 |
| Auth | Laravel Sanctum (Bearer token) |
| Database | MySQL |
| Email | Mailable + Queue (`database` driver) |
| Storage | Local disk (CV uploads) |
| Deploy | Home server + Cloudflare Tunnel |

---

## Features

- **Auth** — register as `employer` or `jobseeker`, login (Bearer token), logout (token revoke), current user with profile/company.
- **Jobs** — employers CRUD listings with `draft` / `published` / `closed` status; public list with search + filter (type, category, location) and pagination.
- **Applications** — jobseekers apply with PDF CV upload (max 2MB) + optional cover letter; DB-level unique constraint blocks duplicate applies; employers review applicants and update status.
- **Email queue** — employers notified on new application, jobseekers notified on status change; sent async via Laravel Queue.
- **Authorization** — Policies enforce ownership (only the job's company owner can edit it or view its applicants).

---

## API Endpoints

Base URL: `/api`

### Auth
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/register` | — | Register |
| POST | `/auth/login` | — | Login → Bearer token |
| POST | `/auth/logout` | 🔒 | Revoke token |
| GET | `/auth/me` | 🔒 | Current user + profile/company |

### Jobs
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/jobs` | — | List published jobs (search + filter) |
| GET | `/jobs/{id}` | — | Job detail |
| POST | `/jobs` | 🔒 employer | Create job |
| PUT | `/jobs/{id}` | 🔒 owner | Update job |
| DELETE | `/jobs/{id}` | 🔒 owner | Delete job |
| GET | `/employer/jobs` | 🔒 employer | My jobs + applicant count |

### Applications
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/jobs/{id}/apply` | 🔒 jobseeker | Apply + upload CV |
| GET | `/jobs/{id}/applicants` | 🔒 owner | List applicants |
| PATCH | `/applications/{id}/status` | 🔒 owner | Update status (triggers email) |
| GET | `/my-applications` | 🔒 jobseeker | Application history |

### Profile
| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/profile` | 🔒 jobseeker | Update profile |

Full request/response reference: **[API_DOCS.md](API_DOCS.md)**. Design decisions and Laravel 11 notes: **[BACKEND_NOTES.md](BACKEND_NOTES.md)**.

---

## Local Setup

```bash
cp .env.example .env          # set DB_DATABASE, DB_USERNAME, DB_PASSWORD
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve             # http://localhost:8000

# separate terminal — process queued emails
php artisan queue:work
```

### Demo Accounts

| Email | Password | Role |
|-------|----------|------|
| employer@demo.com | password | Employer |
| jobseeker@demo.com | password | Jobseeker |

---

## Production Notes

- `APP_DEBUG=false`, `APP_ENV=production`.
- CORS locked to the frontend origin `https://jobboard.ailoa.my.id` (`config/cors.php`).
- API rate limiting via Laravel throttle middleware + Cloudflare.
- Queue worker runs under a process manager (e.g. `supervisor` / `systemd`).
- `.env` never committed — see `.env.example`.
