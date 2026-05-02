<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'shop_name',
        'owner_name',
        'phone_number',
        'shop_image',
        'latitude',
        'longitude',
        'city',
        'address',
        'status',
        'rejection_reason',
        'views_count',
        'clicks_count',
    ];

    protected $casts = [
        'latitude'  => 'float',
        'longitude' => 'float',
    ];

    // Relationships
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // Image URL accessor
    public function getShopImageUrlAttribute(): ?string
    {
        return $this->shop_image
            ? asset('storage/' . $this->shop_image)
            : null;
    }
    public function items()
    {
        return $this->hasMany(Item::class);
    }

    public function offers()
    {
        return $this->hasMany(Offer::class);
    }
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getAverageRatingAttribute(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
    }

    public function getTotalReviewsAttribute(): int
    {   
        return $this->reviews()->count();
    }
}