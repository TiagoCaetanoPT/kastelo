<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanoTreino extends Model
{
    protected $table = 'plano_treinos';

    protected $fillable = [
        'titulo',
        'escalao',
        'nivel_graduacao',
        'duracao_min',
        'intensidade',
        'foco',
        'objetivo_principal',
        'material_necessario',
        'conteudo',
        'blocos',
        'adaptacoes',
    ];

    protected $casts = [
        'duracao_min' => 'integer',
        'blocos' => 'array',
    ];
}