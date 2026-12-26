<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabourExpense extends Model
{
    protected $fillable = [
        'user_id',
        'land_id',
        'labourer_id',
        'date',
        'type',
        'total_amount',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function land()
    {
        return $this->belongsTo(Land::class);
    }
    public function lands()
    {
        return $this->belongsToMany(Land::class, 'labour_expense_land');
    }

    public function labourer()
    {
        return $this->belongsTo(Labourer::class);
    }

    public function items()
    {
        return $this->hasMany(LabourExpenseItem::class);
    }
}