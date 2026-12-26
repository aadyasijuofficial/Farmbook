<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmSetting extends Model
{
    protected $fillable = [
        'user_id',
        'season_start_month',
        'default_labour_day_rate',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}