<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'title', 'description', 'location', 'type',
        'category', 'salary_min', 'salary_max', 'status', 'deadline',
    ];

    protected $casts = [
        'deadline' => 'date',
        'salary_min' => 'integer',
        'salary_max' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['search'] ?? null, fn($q, $search) =>
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
        );

        $query->when($filters['type'] ?? null, fn($q, $type) =>
            $q->where('type', $type)
        );

        $query->when($filters['category'] ?? null, fn($q, $category) =>
            $q->where('category', $category)
        );

        $query->when($filters['location'] ?? null, fn($q, $location) =>
            $q->where('location', 'like', "%{$location}%")
        );
    }
}
