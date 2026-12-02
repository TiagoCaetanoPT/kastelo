<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Graduacao extends Model
{
    protected $table = 'graduacoes';

    protected $fillable = [
        'nome',
        'nivel',
        'cor_hex',
        'ordem',
        'ativo',
    ];

    protected $casts = [
        'ordem' => 'integer',
        'ativo' => 'boolean',
    ];

    public function alunos()
    {
        return $this->hasMany(Aluno::class, 'graduacao_id');
    }
}