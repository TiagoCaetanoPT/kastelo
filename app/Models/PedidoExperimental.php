<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoExperimental extends Model
{
    protected $fillable = [
        'nome',
        'escalao',
        'telefone',
        'polo_id',
        'mensagem',
        'estado',
        'ip_origem',
        'padrinho_aluno_id',
    ];

    public function poloRelacao(): BelongsTo
    {
        return $this->belongsTo(Polo::class, 'polo_id');
    }

    public function polo(): BelongsTo
    {
        return $this->belongsTo(Polo::class, 'polo_id');
    }

    public function padrinho()
{
    return $this->belongsTo(Aluno::class, 'padrinho_aluno_id')->withTrashed();
}
}