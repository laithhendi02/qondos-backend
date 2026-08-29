<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'customer_id', 'technician_id', 'service_id', 'type',
        'visit_time', 'scheduled_at', 'comment', 'payment_method',
        'total_amount', 'app_fee', 'technician_amount', 'status'
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'app_fee' => 'decimal:2',
        'technician_amount' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function images()
    {
        return $this->hasMany(OrderImage::class);
    }

    public function bids()
    {
    return $this->hasMany(Bid::class);
    }
}