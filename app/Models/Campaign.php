<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = ['name', 'goal_cents'];

    public function entries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class);
    }
}
