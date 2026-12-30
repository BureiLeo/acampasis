<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const TRIBES = [
        'Marrom' => '#875331', 'Vermelho' => '#d63035', 'Laranja' => '#ea7314', 'Amarelo' => '#eab308',
        'Roxo' => '#803dc1', 'Rosa' => '#ec4899', 'Verde' => '#14834e', 'Azul' => '#2463ce',
    ];

    public const SIZES = ['PP', 'P', 'M', 'G', 'GG', 'XG', 'XGG', 'Outro'];

    public const TEAMS = ['Volante', 'Bem-estar', 'Secretaria', 'Líderes', 'Capela Externa', 'Casa do Pai', 'Casa da Mãe', 'Sentinela', 'Cozinha', 'Coordenação Geral', 'Externa', 'Capela', 'Música', 'Animação', 'Manutenção'];

    public const INVITES = ['campista' => 'Campistas', 'servo' => 'Servos', 'coordenador' => 'Coordenadores'];

    protected $hidden = ['details', 'cpf_hash', 'submission'];

    public function usesTeamChecklist(): bool
    {
        return $this->profile === 'servo' && $this->self_registered && isset($this->details['emergency_phone']) && ! isset($this->details['external_phone']);
    }

    public function tribeColor(): ?string
    {
        $color = $this->profile === 'campista' ? ($this->details['tribe'] ?? null) : null;

        return isset(self::TRIBES[$color]) ? $color : null;
    }

    public function matchesTribe(string $filter): bool
    {
        return $filter === '' || ($this->profile === 'campista' && ($this->tribeColor() ?? 'pendente') === $filter);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinancialEntry::class)->whereNull('cancelled_at');
    }

    public function fee(Camp $camp): ?int
    {
        return $this->fee_cents ?? ($this->profile === 'servo' ? $camp->worker_fee : $camp->camper_fee);
    }

    public function paymentStatus(Camp $camp): string
    {
        $fee = $this->fee($camp);

        return match (true) {
            $fee === null => 'Sem valor',
            $fee === 0 => 'Isenta',
            $this->paid >= $fee => 'Paga',
            $this->paid > 0 => 'Parcial',
            default => 'Sem pagamento vinculado',
        };
    }

    protected function casts(): array
    {
        return ['shirt_delivered_at' => 'datetime', 'details' => 'encrypted:array'];
    }
}
