<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PagamentoMensal extends Model
{
    use SoftDeletes;

    protected $table = 'pagamentos_mensais';

    protected $fillable = [
        'aluno_id',
        'mes',
        'ano',
        'valor',
        'estado',
        'metodo_pagamento',
        'numero_recibo',
        'recibo_pdf_path',
        'recibo_simulado',
        'enviado_email_em',
        'moloni_document_id',
        'moloni_document_set_id',
        'moloni_numero',
        'moloni_pdf_url',
        'pago_em',
        'registado_por',
        'observacoes',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'recibo_simulado' => 'boolean',
        'pago_em' => 'datetime',
        'enviado_email_em' => 'datetime',
    ];

    protected $appends = ['tem_recibo'];

    protected function temRecibo(): Attribute
    {
        return Attribute::get(fn () => ! empty($this->recibo_pdf_path));
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    public function registadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registado_por');
    }
}