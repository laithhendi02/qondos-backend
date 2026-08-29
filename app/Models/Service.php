<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['name_ar', 'name_en', 'type', 'parent_id', 'price'];

    // العلاقة مع الأبناء (الفئات الفرعية أو خدمات الصيانة)
    public function children()
    {
        return $this->hasMany(Service::class, 'parent_id');
    }

    // العلاقة مع الأب
    public function parent()
    {
        return $this->belongsTo(Service::class, 'parent_id');
    }
}