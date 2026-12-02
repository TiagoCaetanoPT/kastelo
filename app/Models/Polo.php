<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Polo extends Model
{
    protected $fillable = [
        'nome',
        'morada',
        'codigo_postal',
        'localidade',
        'maps_url',
        'horario_resumo',
        'ativo',
        'ordem',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'ordem' => 'integer',
    ];

    public function alunos()
    {
        return $this->hasMany(Aluno::class);
    }
}