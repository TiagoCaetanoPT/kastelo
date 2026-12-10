<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExameGraduacao extends Model
{
    use SoftDeletes;
    protected $table = 'exames_graduacao';

    protected $fillable = [
        'aluno_id',
        'graduacao_id',
        'data_exame',
        'resultado',
        'examinador',
        'observacoes',
    ];

    protected $casts = [
        'data_exame' => 'date:Y-m-d',
    ];

    protected $with = ['graduacao'];

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function graduacao(): BelongsTo
    {
        return $this->belongsTo(Graduacao::class, 'graduacao_id');
    }
}