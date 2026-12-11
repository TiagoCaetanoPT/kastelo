<?php

namespace App\Contracts;

use App\Models\PagamentoOnline;

interface PaymentGatewayInterface
{
    /**
     * Gera o pedido/referência no gateway e devolve os campos a preencher no PagamentoOnline.
     */
    public function iniciarPagamento(PagamentoOnline $pagamento, array $dados = []): array;
}