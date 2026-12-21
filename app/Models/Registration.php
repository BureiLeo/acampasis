<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const SIZES = ['PP', 'P', 'M', 'G', 'GG', 'XG', 'XGG', 'Outro'];

    public const TEAMS = ['Volante', 'Bem-estar', 'Secretaria', 'Líderes', 'Capela Externa', 'Casa do Pai', 'Casa da Mãe', 'Sentinela', 'Cozinha', 'Coordenação Geral', 'Externa', 'Capela', 'Música', 'Animação', 'Manutenção'];

    public const INVITES = ['servo' => 'Servos', 'coordenador' => 'Coordenadores'];

    protected $hidden = ['details', 'cpf_hash', 'submission'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array'];
    }
}
