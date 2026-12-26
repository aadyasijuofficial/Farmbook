<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Land extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'location',
        'plantation_year',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function labourers()
    {
        return $this->belongsToMany(Labourer::class, 'labourer_land');
    }

    /**
     * How old the plantation is, based on plantation_year, e.g. "1 year", "3 years".
     */
    public function getAgeAttribute(): ?string
    {
        if (! $this->plantation_year) {
            return null;
        }

        $years = now()->year - $this->plantation_year;

        if ($years < 0) {
            return null;
        }

        return $years . ' ' . Str::plural('year', $years);
    }
}