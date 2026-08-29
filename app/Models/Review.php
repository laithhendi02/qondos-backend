<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['order_id', 'reviewer_id', 'reviewee_id', 'rating', 'comment'];

    protected static function boot()
    {
        parent::boot();

        // عند إضافة تقييم جديد
        static::created(function ($review) {
            self::updateTechnicianRating($review->reviewee_id);
        });

        // عند حذف تقييم (احتياطاً)
        static::deleted(function ($review) {
            self::updateTechnicianRating($review->reviewee_id);
        });
    }

    private static function updateTechnicianRating($technicianUserId)
    {
        $profile = \App\Models\TechnicianProfile::where('user_id', $technicianUserId)->first();
        if ($profile) {
            $stats = self::where('reviewee_id', $technicianUserId)
                ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as count')
                ->first();
            $profile->average_rating = round($stats->avg_rating ?? 0, 2);
            $profile->reviews_count = $stats->count ?? 0;
            $profile->save();
        }
    }
}