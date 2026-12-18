<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetItem extends Model
{
    protected $fillable = ['category', 'description', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_cents' => 'integer'];
    }

    public function total(): int
    {
        return $this->quantity * $this->unit_cents;
    }
}
