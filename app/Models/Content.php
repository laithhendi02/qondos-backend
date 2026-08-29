<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    protected $fillable = ['type', 'title', 'body', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}