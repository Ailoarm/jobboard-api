# JobBoard API Documentation

**Base URL:** `http://localhost:8000/api`  
**Auth:** Bearer Token (Laravel Sanctum)  
**Content-Type:** `application/json` (kecuali upload file: `multipart/form-data`)

---

## Authentication

### POST `/auth/register`
Register user baru.

**Body:**
```json
{
  "name": "string|required",
  "email": "string|required|unique",
  "password": "string|required|min:8",
  "password_confirmation": "string|required",
  "role": "employer|jobseeker"
}
```

**Response 201:**
```json
{
  "user": { "id": 1, "name": "...", "email": "...", "role": "jobseeker" },
  "token": "1|abc123...",
  "token_type": "Bearer"
}
```

---

### POST `/auth/login`
Login dan dapatkan token.

**Body:**
```json
{
  "email": "string|required",
  "password": "string|required"
}
```

**Response 200:**
```json
{
  "user": { "id": 1, "name": "...", "email": "...", "role": "employer" },
  "token": "2|xyz789...",
  "token_type": "Bearer"
}
```

**Response 401:** `{ "message": "Invalid credentials." }`

---

### POST `/auth/logout` 🔒
Revoke current token.

**Response 200:** `{ "message": "Logged out successfully." }`

---

### GET `/auth/me` 🔒
Get current authenticated user beserta profile/company.

**Response 200:**
```json
{
  "id": 1,
  "name": "...",
  "email": "...",
  "role": "jobseeker",
  "profile": { "bio": "...", "skills": ["PHP", "Laravel"], ... },
  "company": null
}
```

---

## Jobs

### GET `/jobs`
List semua published jobs. Public, tidak perlu auth.

**Query Params:**
| Param | Type | Keterangan |
|-------|------|------------|
| `search` | string | Cari di title dan description |
| `type` | string | `full-time`, `part-time`, `contract`, `internship`, `remote` |
| `category` | string | Filter by category |
| `location` | string | Filter by location (partial match) |
| `page` | int | Pagination (default: 1, per page: 10) |

**Response 200:**
```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "title": "Backend Developer (Laravel)",
      "location": "Jakarta",
      "type": "full-time",
      "category": "Engineering",
      "salary_min": 8000000,
      "salary_max": 15000000,
      "status": "published",
      "deadline": "2026-08-04",
      "company": { "id": 1, "name": "Tech Startup Indonesia", ... }
    }
  ],
  "total": 4,
  "per_page": 10,
  "last_page": 1
}
```

---

### GET `/jobs/{id}`
Detail satu job (hanya status `published`).

**Response 200:** Job object + company  
**Response 404:** `{ "message": "Job not found." }`

---

### POST `/jobs` 🔒 `employer`
Buat job listing baru. Employer harus punya company profile.

**Body:**
```json
{
  "title": "string|required",
  "description": "string|required",
  "location": "string|required",
  "type": "full-time|part-time|contract|internship|remote",
  "category": "string|required",
  "salary_min": "integer|nullable",
  "salary_max": "integer|nullable|gte:salary_min",
  "status": "draft|published",
  "deadline": "date|nullable|after:today"
}
```

**Response 201:** Job object + company  
**Response 422:** `{ "message": "Create a company profile first." }`

---

### PUT `/jobs/{id}` 🔒 `employer (owner)`
Update job listing. Hanya company owner.

**Body:** Sama seperti store, semua field `sometimes` (partial update).

**Response 200:** Job object + company  
**Response 403:** Unauthorized (bukan owner)

---

### DELETE `/jobs/{id}` 🔒 `employer (owner)`
Hapus job listing.

**Response 200:** `{ "message": "Job deleted." }`  
**Response 403:** Unauthorized

---

### GET `/employer/jobs` 🔒 `employer`
List semua job milik employer + jumlah applicants.

**Response 200:** Paginated job list dengan field `applications_count`

---

## Applications

### POST `/jobs/{id}/apply` 🔒 `jobseeker`
Apply ke job. Upload CV wajib.

**Content-Type:** `multipart/form-data`

**Body:**
| Field | Type | Keterangan |
|-------|------|------------|
| `cv` | file (PDF) | Max 2MB, wajib |
| `cover_letter` | string | Optional, max 2000 chars |

**Response 201:** Application object + job listing  
**Response 422:** Job tidak published, atau sudah pernah apply

---

### GET `/jobs/{id}/applicants` 🔒 `employer (owner)`
List semua applicants untuk job tertentu.

**Response 200:**
```json
{
  "data": [
    {
      "id": 1,
      "status": "pending",
      "cv_path": "cvs/...",
      "cover_letter": "...",
      "user": {
        "id": 2,
        "name": "Jobseeker Demo",
        "profile": { "skills": [...], "location": "..." }
      }
    }
  ],
  "total": 1
}
```

**Response 403:** Bukan owner job

---

### PATCH `/applications/{id}/status` 🔒 `employer (owner)`
Update status aplikasi.

**Body:**
```json
{
  "status": "pending|reviewed|accepted|rejected"
}
```

**Response 200:** Application object + user profile + job listing  
**Side effect:** Email notifikasi dikirim ke jobseeker via queue

---

### GET `/my-applications` 🔒 `jobseeker`
Riwayat semua aplikasi jobseeker yang login.

**Response 200:**
```json
{
  "data": [
    {
      "id": 1,
      "status": "reviewed",
      "cv_path": "cvs/...",
      "job_listing": {
        "title": "Backend Developer (Laravel)",
        "company": { "name": "Tech Startup Indonesia" }
      }
    }
  ]
}
```

---

## Status Codes

| Code | Keterangan |
|------|------------|
| 200 | OK |
| 201 | Created |
| 401 | Unauthenticated (token missing/invalid) |
| 403 | Forbidden (role/ownership mismatch) |
| 404 | Not Found |
| 422 | Validation Error / Business Logic Error |
| 500 | Server Error |

---

## Error Format (Validation)

```json
{
  "message": "The email field is required.",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

---

## Side Effects (Email Queue)

| Trigger | Email To | Subject |
|---------|----------|---------|
| Jobseeker apply | Employer | `New Application: {job_title}` |
| Employer update status | Jobseeker | `Application Update: {job_title}` |

Email dikirim async via Laravel Queue (`database` driver).  
Jalankan worker: `php artisan queue:work`

---

## Demo Accounts

| Email | Password | Role |
|-------|----------|------|
| employer@demo.com | password | employer |
| jobseeker@demo.com | password | jobseeker |

---

## Local Development

```bash
# Start server
php artisan serve

# Run queue worker
php artisan queue:work

# Reset & reseed database
php artisan migrate:fresh --seed
```
