<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'favoriteable_id',
        'favoriteable_type',
    ];

    // Polymorphic relationship
    public function favoriteable()
    {
        return $this->morphTo();
    }

    // Belongs to user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}