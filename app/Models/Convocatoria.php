<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Convocatoria extends Model
{
    protected $fillable = [
        'evento_id',
        'aluno_id',
        'estado',
        'provas',
        'peso_atual',
        'categoria_peso',
        'taxa_paga',
        'observacoes_atleta',
        'resultado_obtido',
        'respondido_em',
    ];

    protected $casts = [
        'provas' => 'array',
        'peso_atual' => 'decimal:2',
        'taxa_paga' => 'boolean',
        'respondido_em' => 'datetime',
    ];

    public function evento()
    {
        return $this->belongsTo(Evento::class)->withTrashed();
    }

    public function aluno()
    {
        return $this->belongsTo(Aluno::class)->withTrashed();
    }
}