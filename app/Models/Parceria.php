<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parceria extends Model
{
    protected $table = 'parcerias';

    protected $fillable = [
        'nome',
        'codigo',
        'desconto_percentagem',
        'observacoes',
        'ativo',
    ];

    protected $casts = [
        'desconto_percentagem' => 'decimal:2',
        'ativo' => 'boolean',
    ];

    public function alunos()
    {
        return $this->belongsToMany(Aluno::class, 'aluno_parceria')
            ->withPivot('desconto_percentagem')
            ->withTimestamps();
    }
}