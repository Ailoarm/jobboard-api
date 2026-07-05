# Backend Notes — JobBoard

Catatan teknis arsitektur, keputusan desain, dan hal penting di sisi Laravel.

---

## Struktur Folder

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── AuthController.php
│   │       ├── JobListingController.php
│   │       ├── ApplicationController.php
│   │       └── ProfileController.php
│   ├── Requests/
│   │   ├── Auth/
│   │   │   ├── RegisterRequest.php
│   │   │   └── LoginRequest.php
│   │   ├── Job/
│   │   │   ├── StoreJobRequest.php
│   │   │   └── UpdateJobRequest.php
│   │   └── Application/
│   │       ├── StoreApplicationRequest.php
│   │       └── UpdateApplicationStatusRequest.php
│   └── Controllers/Controller.php   # base — ditambah AuthorizesRequests
│
├── Mail/
│   ├── NewApplicationMail.php
│   └── ApplicationStatusUpdatedMail.php
│
├── Models/
│   ├── User.php
│   ├── Company.php
│   ├── Profile.php
│   ├── JobListing.php
│   └── Application.php
│
└── Policies/
    ├── JobListingPolicy.php
    └── ApplicationPolicy.php

database/
├── migrations/
└── seeders/
    ├── DatabaseSeeder.php
    ├── UserSeeder.php
    ├── CompanySeeder.php
    └── JobListingSeeder.php

resources/views/emails/
    ├── new-application.blade.php
    └── application-status-updated.blade.php

routes/
    └── api.php
```

---

## Laravel 11 — Hal yang Berbeda dari Versi Sebelumnya

### 1. `routes/api.php` tidak ada by default
Di Laravel 11, file `routes/api.php` tidak dibuat otomatis. Harus diaktifkan dulu:
```bash
php artisan install:api
```
Perintah ini juga publish migration Sanctum dan daftarkan route prefix `/api`.

### 2. Base Controller tidak include `AuthorizesRequests`
```php
// Laravel 10 — sudah include otomatis
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}

// Laravel 11 — kosong, harus tambah manual
abstract class Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;
}
```
Tanpa ini, pemanggilan `$this->authorize()` di controller akan error.

### 3. Model menggunakan PHP Attributes (opsional)
Laravel 11 memperkenalkan attribute syntax untuk `fillable` dan `hidden`:
```php
#[Fillable(['name', 'email', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable { ... }
```
Di proyek ini User pakai attribute, model lain pakai `$fillable` array biasa — keduanya valid.

### 4. `bootstrap/app.php` menggantikan `Kernel.php`
Konfigurasi middleware dan routing kini di `bootstrap/app.php`:
```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',   // ← api routes didaftarkan di sini
    )
    ->withMiddleware(...)
    ->create();
```

---

## Database Schema — Keputusan Desain

### Kenapa tabel `job_listings` bukan `jobs`?
Nama `jobs` sudah dipakai Laravel untuk tabel queue worker. Jika pakai nama `jobs`, akan conflict saat `php artisan queue:table`.

### Relasi antar tabel
```
users ──< companies      (employer punya satu company)
users ──< profiles       (jobseeker punya satu profile)
users ──< applications   (jobseeker punya banyak lamaran)
companies ──< job_listings
job_listings ──< applications
```

### Unique constraint di `applications`
```php
$table->unique(['job_listing_id', 'user_id']);
```
Mencegah satu jobseeker apply dua kali ke job yang sama di level database — bukan hanya validasi di kode.

### Migration order penting
`applications` punya foreign key ke `job_listings`. Jika timestamp kedua migration sama (detik yang sama), Laravel sort secara alphabetical — `applications` akan jalan sebelum `job_listings` ada, menyebabkan error FK.

**Solusi:** rename file migration `applications` agar timestamp-nya lebih besar:
```
2026_07_05_083304_create_job_listings_table.php   ← jalan duluan
2026_07_05_083305_create_applications_table.php   ← jalan setelahnya
```

---

## Eloquent — Pattern yang Dipakai

### Local Scopes di JobListing
Scope memisahkan logika query dari controller agar bersih:

```php
// Published scope — filter hanya job yang aktif
public function scopePublished($query)
{
    return $query->where('status', 'published');
}

// Filter scope — handle semua parameter filter sekaligus
public function scopeFilter($query, array $filters)
{
    $query->when($filters['search'] ?? null, fn($q, $s) =>
        $q->where('title', 'like', "%{$s}%")
          ->orWhere('description', 'like', "%{$s}%")
    );
    // ... type, category, location
}
```

**Dipakai di controller:**
```php
JobListing::with('company')
    ->published()
    ->filter($request->only(['search', 'type', 'category', 'location']))
    ->latest()
    ->paginate(10);
```

### `updateOrCreate` di ProfileController
```php
$request->user()->profile()->updateOrCreate(
    ['user_id' => $request->user()->id],  // kondisi cari
    $request->only([...])                  // data yang diupdate/diisi
);
```
Satu baris menggantikan: cek apakah profile ada → jika ada update, jika tidak create.

### `withCount` untuk jumlah pelamar
```php
$company->jobListings()->withCount('applications')->get();
// Menambah field applications_count ke setiap job
```

---

## Auth — Laravel Sanctum

Proyek ini pakai **token-based auth** (bukan session/cookie), cocok untuk API yang dikonsumsi frontend terpisah.

**Flow:**
1. User login → Laravel buat token di tabel `personal_access_tokens`
2. Token dikirim ke frontend sebagai plain text
3. Setiap request berikutnya frontend kirim: `Authorization: Bearer {token}`
4. Logout → token dihapus dari database

**Kenapa bukan session?**
Session butuh cookie dan CSRF token — lebih cocok untuk monolith. Token lebih simpel untuk API yang diakses dari domain berbeda.

**`HasApiTokens` trait** harus ada di model User:
```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
}
```

---

## Authorization — Policy vs Middleware

Dua lapisan proteksi dipakai:

| Lapisan | Dipakai untuk |
|---------|--------------|
| Form Request (`authorize()`) | Cek role secara umum (employer/jobseeker) |
| Policy | Cek ownership spesifik (apakah ini job milikku?) |

**Contoh:**
```php
// StoreJobRequest — cek role
public function authorize(): bool
{
    return $this->user()->isEmployer();
}

// JobListingPolicy — cek ownership
public function update(User $user, JobListing $jobListing): bool
{
    return $user->isEmployer()
        && $user->company?->id === $jobListing->company_id;
}
```

**Helper method di User model** untuk cek role lebih readable:
```php
public function isEmployer(): bool { return $this->role === 'employer'; }
public function isJobseeker(): bool { return $this->role === 'jobseeker'; }
```

---

## File Upload — CV

CV disimpan di `storage/app/public/cvs/` dan diakses via URL publik.

```php
// Simpan file
$cvPath = $request->file('cv')->store('cvs', 'public');
// Hasil: "cvs/namafile.pdf"

// URL akses
// http://localhost:8000/storage/cvs/namafile.pdf
```

`php artisan storage:link` membuat symlink `public/storage → storage/app/public` agar file bisa diakses via URL.

---

## Email & Queue

### Kenapa Queue, bukan kirim langsung?
Kirim email langsung (`Mail::send`) membuat response API lambat — user harus tunggu SMTP selesai. Dengan queue, email dimasukkan antrian, response API langsung balik, email dikirim di background.

### Driver queue: `database`
Antrian disimpan di tabel `jobs` di MySQL. Cocok untuk development karena tidak perlu install Redis/Beanstalkd.

```
QUEUE_CONNECTION=database   # di .env
```

### Cara kerja
```
Controller
  │
  └── Mail::to(email)->queue(new Mailable())
        │
        └── masuk tabel `jobs` di database
                │
                └── php artisan queue:work
                      │
                      └── ambil job → kirim email → hapus dari tabel
```

### `ShouldQueue` interface
```php
class NewApplicationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    // SerializesModels penting — model di-serialize saat masuk queue
    // dan di-resolve ulang dari database saat diproses
}
```

### Development — email ke log
```
MAIL_MAILER=log   # di .env
```
Email tidak benar-benar terkirim, tapi dicatat di `storage/logs/laravel.log`. Bisa verifikasi isi email tanpa setup SMTP.

---

## CORS Configuration

```php
// config/cors.php
'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],
'supports_credentials' => true,
```

`supports_credentials: true` diperlukan jika frontend kirim cookie (untuk Sanctum session-based). Untuk token-based seperti proyek ini sebenarnya tidak wajib, tapi tidak ada ruginya diaktifkan.

**Catatan:** `allowed_origins` tidak boleh `'*'` jika `supports_credentials: true` — browser akan tolak request.

---

## Form Request — Kenapa Dipisah dari Controller

Validasi bisa ditulis langsung di controller (`$request->validate()`), tapi Form Request lebih bersih:

```php
// ❌ validasi inline — controller jadi panjang
public function store(Request $request)
{
    $request->validate([
        'title' => 'required|string|max:255',
        // ...10 field lagi
    ]);
}

// ✓ Form Request — controller tetap bersih
public function store(StoreJobRequest $request)
{
    // validasi sudah jalan otomatis sebelum masuk sini
    $job = $company->jobListings()->create($request->validated());
}
```

`$request->validated()` — return hanya field yang ada di `rules()`, otomatis ignore field yang tidak terdaftar (lebih aman dari mass assignment).

---

## Demo Accounts

| Email | Password | Role |
|-------|----------|------|
| employer@demo.com | password | employer |
| jobseeker@demo.com | password | jobseeker |

Reset dan isi ulang data dummy:
```bash
php artisan migrate:fresh --seed
```
