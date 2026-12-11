<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagamentoOnline extends Model
{
    protected $table = 'pagamentos_online';

    protected $fillable = [
        'aluno_id',
        'pagamento_mensal_id',
        'ano',
        'mes',
        'gateway',
        'metodo',
        'order_id',
        'valor',
        'entidade',
        'referencia',
        'telemovel',
        'estado',
        'expires_at',
        'pago_em',
        'payload_resposta',
        'payload_webhook',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'expires_at' => 'datetime',
        'pago_em' => 'datetime',
        'payload_resposta' => 'array',
        'payload_webhook' => 'array',
    ];

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function pagamentoMensal(): BelongsTo
    {
        return $this->belongsTo(PagamentoMensal::class, 'pagamento_mensal_id');
    }
}