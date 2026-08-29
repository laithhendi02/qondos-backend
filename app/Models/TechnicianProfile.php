<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class TechnicianProfile extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'user_id',
        'sub_category_id',
        'bank_name',
        'iban',
        'is_approved',
        'is_available',
        'average_rating',
        'reviews_count',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'is_available' => 'boolean',
        'average_rating' => 'float',
        'reviews_count' => 'integer',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(Service::class, 'sub_category_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('id_card')->singleFile();
        $this->addMediaCollection('avatar')->singleFile();
    }
}