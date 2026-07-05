# JobBoard Backend — Laravel 11

API backend untuk platform job board. Melayani frontend Next.js di `localhost:3000`.

## Stack

- **Laravel 11** + PHP
- **MySQL** — database `jobboard`
- **Laravel Sanctum** — token-based auth
- **Laravel Queue** — driver `database`, untuk email async
- **Laravel Mail** — MAIL_MAILER=log di development

## Menjalankan Lokal

```bash
php artisan serve           # API di localhost:8000
php artisan queue:work      # queue worker (terminal terpisah, wajib untuk email)
```

Reset database + isi ulang data dummy:
```bash
php artisan migrate:fresh --seed
```

## Struktur Penting

```
app/Http/Controllers/Api/   # semua controller API
app/Http/Requests/          # validasi form (Auth/, Job/, Application/)
app/Models/                 # Eloquent models
app/Policies/               # authorization ownership
app/Mail/                   # email classes
resources/views/emails/     # template blade email
routes/api.php              # semua API routes
```

## Models & Relasi

```
User         → hasOne Profile, hasOne Company, hasMany Application
Company      → belongsTo User, hasMany JobListing
Profile      → belongsTo User
JobListing   → belongsTo Company, hasMany Application
Application  → belongsTo JobListing, belongsTo User
```

## Routes API

Base: `http://localhost:8000/api`

```
# Public
GET    /jobs                          list jobs (filter: search, type, category, location)
GET    /jobs/{id}                     detail job

# Auth
POST   /auth/register                 register (role: employer|jobseeker)
POST   /auth/login                    login → return token
POST   /auth/logout          🔒       logout
GET    /auth/me              🔒       current user + profile + company

# Jobs (employer only)
GET    /employer/jobs        🔒       my jobs + applications_count
POST   /jobs                 🔒       create job
PUT    /jobs/{id}            🔒       update job (owner only)
DELETE /jobs/{id}            🔒       delete job (owner only)

# Applications
POST   /jobs/{id}/apply      🔒       apply + upload CV (jobseeker only)
GET    /jobs/{id}/applicants 🔒       list applicants (employer owner only)
PATCH  /applications/{id}/status 🔒  update status (employer owner only)
GET    /my-applications      🔒       riwayat lamaran (jobseeker only)

# Profile
POST   /profile              🔒       upsert profile jobseeker
```

🔒 = butuh header `Authorization: Bearer {token}`

## Role & Authorization

Dua role: `employer` dan `jobseeker`.

- **Form Request** `authorize()` — cek role secara umum
- **Policy** — cek ownership (hanya owner job yang bisa edit/hapus/lihat pelamar)
- Helper di User model: `isEmployer()`, `isJobseeker()`

## Konvensi Kode

- Semua controller ada di `App\Http\Controllers\Api\`
- Validasi selalu pakai **Form Request**, bukan inline `$request->validate()`
- Return format konsisten: `response()->json($data, $statusCode)`
- Gunakan `$request->validated()` bukan `$request->all()` saat create/update model
- Policy didaftarkan otomatis oleh Laravel (model discovery) — tidak perlu register manual

## Laravel 11 Gotchas

- `routes/api.php` tidak ada by default → aktifkan dengan `php artisan install:api`
- Base `Controller` kosong → `AuthorizesRequests` trait harus ditambah manual
- Konfigurasi middleware & routing ada di `bootstrap/app.php`, bukan `Kernel.php`

## Environment

```
DB_DATABASE=jobboard
DB_USERNAME=root
DB_PASSWORD=          # kosong (XAMPP default)
QUEUE_CONNECTION=database
MAIL_MAILER=log       # email masuk ke storage/logs/laravel.log
FRONTEND_URL=http://localhost:3000
APP_URL=http://localhost:8000
```

## Demo Accounts

| Email | Password | Role |
|-------|----------|------|
| employer@demo.com | password | employer |
| jobseeker@demo.com | password | jobseeker |

## File Storage

CV disimpan di `storage/app/public/cvs/`.
Akses via URL: `http://localhost:8000/storage/cvs/{filename}`

Pastikan symlink aktif:
```bash
php artisan storage:link
```

## Dokumentasi Lengkap

- `API_DOCS.md` — semua endpoint dengan request/response detail
- `BACKEND_NOTES.md` — keputusan arsitektur dan teknis
