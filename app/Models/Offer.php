<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'title',
        'description',
        'original_price',
        'discount_price',
        'discount_percentage',
        'image',
        'start_date',
        'end_date',
        'is_active',
        'views_count',
    ];

    protected $casts = [
        'original_price'      => 'float',
        'discount_price'      => 'float',
        'discount_percentage' => 'float',
        'start_date'          => 'date',
        'end_date'            => 'date',
        'is_active'           => 'boolean',
    ];

    // Relationships
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    // Image URL accessor
    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? asset('storage/' . $this->image)
            : null;
    }

    // Check if offer is expired
    public function getIsExpiredAttribute(): bool
    {
        return Carbon::today()->gt($this->end_date);
    }

    // Check if offer is currently running
    public function getIsRunningAttribute(): bool
    {
        $today = Carbon::today();
        return $today->gte($this->start_date) && $today->lte($this->end_date);
    }
    public function favorites()
{
    return $this->morphMany(Favorite::class, 'favoriteable');
}

}