<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Retailer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'store_name', 'owner_name', 'contact_person', 'mobile', 'alternate_mobile', 'email',
        'gst_number', 'drug_license_1', 'drug_license_2', 'drug_license_expiry',
        'address', 'city', 'district', 'state', 'pincode', 'admin_remarks',
    ];

    protected function casts(): array
    {
        return [
            'drug_license_expiry' => 'date',
            'license_verified' => 'boolean',
            'license_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'license_verified_by');
    }

    /**
     * A licence is valid when at least one licence number is recorded,
     * the admin has verified it and it has not expired.
     */
    public function hasValidLicense(): bool
    {
        return $this->license_verified
            && filled($this->drug_license_1)
            && $this->drug_license_expiry !== null
            && $this->drug_license_expiry->endOfDay()->isFuture();
    }

    public function licenseStatus(): string
    {
        if (blank($this->drug_license_1)) {
            return 'missing';
        }
        if ($this->drug_license_expiry === null || $this->drug_license_expiry->endOfDay()->isPast()) {
            return 'expired';
        }
        if (! $this->license_verified) {
            return 'unverified';
        }
        $reminder = (int) setting('license_reminder_days', 60);

        return $this->drug_license_expiry->lte(now()->addDays($reminder)) ? 'expiring' : 'valid';
    }

    public function fullAddress(): string
    {
        return collect([$this->address, $this->city, $this->district, $this->state])
            ->filter()->implode(', ').' - '.$this->pincode;
    }

    public function isActive(): bool
    {
        return (bool) $this->user?->is_active;
    }
}
