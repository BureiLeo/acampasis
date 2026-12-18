<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialEntry extends Model
{
    public const METHODS = ['Pix', 'Dinheiro', 'Cartão', 'Transferência', 'Boleto', 'Outro'];

    public const ACCOUNTS = ['caixa' => 'Caixa em espécie', 'banco' => 'Conta bancária'];

    public static function destination(string $source): string
    {
        return match ($source) {
            'caixa' => 'banco',
            'banco' => 'caixa',
        };
    }

    protected $fillable = ['paid_on', 'type', 'category', 'description', 'method', 'account', 'campaign_id', 'donor'];

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount_cents' => 'integer', 'cancelled_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
