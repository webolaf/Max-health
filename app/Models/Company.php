<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'code', 'slug', 'description', 'display_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('name');
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }

    public function initials(): string
    {
        return collect(preg_split('/[\s.&]+/', $this->name))
            ->filter(fn ($w) => $w !== '' && ctype_alpha($w[0]))
            ->take(2)->map(fn ($w) => strtoupper($w[0]))->implode('');
    }

    public function hasHistory(): bool
    {
        return $this->products()->withTrashed()->exists()
            || OrderItem::where('company_id', $this->id)->exists();
    }
}
