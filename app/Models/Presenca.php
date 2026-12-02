<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presenca extends Model
{
    protected $fillable = [
        'aluno_id',
        'polo_id',
        'plano_treino_id',
        'data_treino',
        'estado',
    ];

    protected $casts = [
        'data_treino' => 'date',
    ];

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    public function sessaoTreino(): BelongsTo
    {
        return $this->belongsTo(SessaoTreino::class, 'sessao_treino_id');
    }

    public function polo(): BelongsTo
    {
        return $this->belongsTo(Polo::class, 'polo_id');
    }

    public function planoTreino(): BelongsTo
    {
        return $this->belongsTo(PlanoTreino::class, 'plano_treino_id');
    }
}