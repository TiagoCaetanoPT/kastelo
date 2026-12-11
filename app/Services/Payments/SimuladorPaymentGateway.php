<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\PagamentoOnline;

class SimuladorPaymentGateway implements PaymentGatewayInterface
{
    public function iniciarPagamento(PagamentoOnline $pagamento, array $dados = []): array
    {
        if ($pagamento->metodo === 'multibanco') {
            $referencia = str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);

            return [
                'entidade' => '12345',
                'referencia' => $referencia,
                'telemovel' => null,
                'estado' => 'pendente',
                'expires_at' => now()->addDays(3),
                'payload_resposta' => [
                    'simulado' => true,
                    'metodo' => 'multibanco',
                    'entidade' => '12345',
                    'referencia' => $referencia,
                ],
            ];
        }

        $telemovelLimpo = preg_replace('/\D+/', '', (string) ($dados['telemovel'] ?? ''));

        return [
            'entidade' => null,
            'referencia' => null,
            'telemovel' => $telemovelLimpo ?: null,
            'estado' => 'pendente',
            'expires_at' => now()->addMinutes(5),
            'payload_resposta' => [
                'simulado' => true,
                'metodo' => 'mbway',
                'telemovel' => $telemovelLimpo,
            ],
        ];
    }
}