<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SessaoTreino extends Model
{
    protected $table = 'sessoes_treino';

    protected $fillable = [
        'polo_id',
        'plano_treino_id',
        'treinador_id',
        'escalao',
        'data_treino',
        'hora_inicio',
        'duracao_min',
        'estado',
        'observacoes_pos_treino',
    ];

    protected $casts = [
        'data_treino' => 'date:Y-m-d',
        'duracao_min' => 'integer',
    ];

    public function polo(): BelongsTo
    {
        return $this->belongsTo(Polo::class);
    }

    public function planoTreino(): BelongsTo
    {
        return $this->belongsTo(PlanoTreino::class, 'plano_treino_id');
    }

    public function treinador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'treinador_id');
    }

    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class, 'sessao_treino_id');
    }
}