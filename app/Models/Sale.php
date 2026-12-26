<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = [
        'user_id',
        'land_id',
        'crop_type',
        'buyer_name',
        'price_per_kg',
        'weight_kg',
        'total_income',
        'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function land()
    {
        return $this->belongsTo(Land::class);
    }

    /**
     * The auto-generated CropStock deduction row this sale created
     * (if "Deduct from Current Stock" was checked when it was recorded).
     */
    public function stockDeduction()
    {
        return $this->hasOne(CropStock::class);
    }
}