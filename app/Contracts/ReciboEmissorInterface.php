<?php

namespace App\Contracts;

use App\Models\PagamentoMensal;

interface ReciboEmissorInterface
{
    /**
     * Emite/gera o recibo para uma mensalidade paga e devolve os campos a persistir
     * em PagamentoMensal (numero_recibo, recibo_pdf_path, recibo_simulado, moloni_*).
     */
    public function emitirParaPagamento(PagamentoMensal $pagamento): array;
}