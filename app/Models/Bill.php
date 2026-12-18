<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $fillable = ['type', 'description', 'category', 'party', 'due_on', 'campaign_id'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'cancelled_at' => 'datetime', 'amount_cents' => 'integer'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function remaining(): int
    {
        return $this->cancelled_at ? 0 : $this->amount_cents - (int) $this->settled;
    }

    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'Cancelada',
            $this->remaining() === 0 => 'Quitada',
            $this->due_on->isPast() && ! $this->due_on->isToday() => 'Vencida',
            $this->due_on->isToday() => 'Vence hoje',
            default => 'Em aberto',
        };
    }
}
