<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'short_name', 'address', 'phone', 'whatsapp', 'alert_email',
        'delivery_fee_ngn', 'is_open', 'accepts_orders', 'opening_hours',
    ];

    protected function casts(): array
    {
        return ['is_open' => 'boolean', 'accepts_orders' => 'boolean', 'opening_hours' => 'array', 'delivery_fee_ngn' => 'integer'];
    }

    /** tel: link built from the display phone number. */
    public function getPhoneHrefAttribute(): string
    {
        return 'tel:+'.preg_replace('/\D+/', '', (string) $this->phone);
    }

    public function getMapsEmbedAttribute(): string
    {
        return 'https://www.google.com/maps?q='.rawurlencode($this->address).'&output=embed';
    }

    public function getDirectionsUrlAttribute(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->address);
    }

    public function getHoursTextAttribute(): ?string
    {
        return $this->opening_hours['text'] ?? null;
    }

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function menuItems(): HasMany { return $this->hasMany(BranchMenuItem::class); }
}
