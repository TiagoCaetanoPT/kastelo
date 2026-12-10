<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evento extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'titulo',
        'tipo',
        'data_inicio',
        'data_fim',
        'hora_concentracao',
        'local',
        'data_limite_resposta',
        'valor_inscricao',
        'descricao',
        'estado',
    ];

    protected $casts = [
        'data_inicio' => 'date:Y-m-d',
        'data_fim' => 'date:Y-m-d',
        'data_limite_resposta' => 'date:Y-m-d',
        'valor_inscricao' => 'decimal:2',
    ];

    public function convocatorias()
    {
        return $this->hasMany(Convocatoria::class);
    }
}