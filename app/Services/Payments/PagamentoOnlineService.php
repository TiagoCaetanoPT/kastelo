<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Aluno;
use App\Models\PagamentoMensal;
use App\Models\PagamentoOnline;
use App\Services\Faturacao\FaturacaoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PagamentoOnlineService
{
    public function __construct(
        private readonly ?FaturacaoService $faturacaoService = null
    ) {}

    public function resolverGateway(?string $nome = null): PaymentGatewayInterface
    {
        $driver = $nome ?: config('pagamentos.driver', 'simulador');

        return match ($driver) {
            'simulador' => new SimuladorPaymentGateway(),
            // 'ifthenpay' => app(IfthenpayPaymentGateway::class),
            // 'eupago' => app(EupagoPaymentGateway::class),
            default => throw new InvalidArgumentException("Gateway de pagamento não suportado: {$driver}"),
        };
    }

    public function criarPedido(Aluno $aluno, string $metodo, array $dados = []): PagamentoOnline
    {
        if ($aluno->isento_mensalidade) {
            throw new InvalidArgumentException('O praticante encontra-se isento de mensalidade.');
        }

        // Determina o mês/ano alvo (mais antigo em atraso) e bloqueia se não houver pagamentos pendentes
        $pendentes = method_exists($aluno, 'obterMesesPendentes') ? $aluno->obterMesesPendentes() : [];
        $temPendente = count($pendentes) > 0
            || (($aluno->mensalidade_estado ?? null) === 'Pendente')
            || ((float) ($aluno->divida_acumulada ?? 0) > 0);

        if (! $temPendente) {
            throw new InvalidArgumentException('Não existem pagamentos pendentes para gerar referência.');
        }

        $alvo = $pendentes[0] ?? [
            'ano' => (int) now()->year,
            'mes' => (int) now()->month,
        ];

        $valorFinal = isset($aluno->mensalidade_final)
            ? (float) $aluno->mensalidade_final
            : (float) $aluno->mensalidade_valor;

        $driver = config('pagamentos.driver', 'simulador');
        $gateway = $this->resolverGateway($driver);

        $pagamento = PagamentoOnline::create([
            'aluno_id' => $aluno->id,
            'ano' => (int) $alvo['ano'],
            'mes' => (int) $alvo['mes'],
            'gateway' => $driver,
            'metodo' => $metodo,
            'order_id' => 'KST-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
            'valor' => round(max(0, $valorFinal), 2),
            'estado' => 'pendente',
        ]);

        $resultado = $gateway->iniciarPagamento($pagamento, $dados);

        $pagamento->update($resultado);

        return $pagamento->fresh();
    }

    public function confirmarPagamento(PagamentoOnline $pagamento, array $payloadWebhook = [], ?int $userId = null): PagamentoOnline
    {
        $confirmado = DB::transaction(function () use ($pagamento, $payloadWebhook, $userId) {
            $registo = PagamentoOnline::whereKey($pagamento->id)->lockForUpdate()->firstOrFail();

            if ($registo->estado === 'pago') {
                return [
                    'pagamento' => $registo->fresh(),
                    'pagamentoMensal' => $registo->pagamentoMensal,
                ];
            }

            $aluno = $registo->aluno;

            $metodoLabel = match ($registo->metodo) {
                'multibanco' => $registo->gateway === 'simulador' ? 'Multibanco (Simulado)' : 'Multibanco',
                'mbway' => $registo->gateway === 'simulador' ? 'MB WAY (Simulado)' : 'MB WAY',
                default => strtoupper($registo->metodo),
            };

            // Lock explícito na chave única (aluno_id, ano, mes) para evitar 1062 Duplicate entry
            $pagamentoMensal = PagamentoMensal::where('aluno_id', $registo->aluno_id)
                ->where('ano', $registo->ano)
                ->where('mes', $registo->mes)
                ->lockForUpdate()
                ->first();

            $atributosPagamento = [
                'valor' => $registo->valor,
                'estado' => 'Pago',
                'metodo_pagamento' => $metodoLabel,
                'pago_em' => now(),
                'registado_por' => $userId,
            ];

            if ($pagamentoMensal) {
                $pagamentoMensal->update($atributosPagamento);
                $pagamentoMensal->refresh();
            } else {
                $pagamentoMensal = PagamentoMensal::create(array_merge([
                    'aluno_id' => $registo->aluno_id,
                    'ano' => $registo->ano,
                    'mes' => $registo->mes,
                ], $atributosPagamento));
            }

            $registo->update([
                'pagamento_mensal_id' => $pagamentoMensal->id,
                'estado' => 'pago',
                'pago_em' => now(),
                'payload_webhook' => ! empty($payloadWebhook) ? $payloadWebhook : $registo->payload_webhook,
            ]);

            if ($aluno) {
                $aluno->touch();
            }

            return [
                'pagamento' => $registo->fresh(),
                'pagamentoMensal' => $pagamentoMensal,
            ];
        });

        if ($confirmado['pagamentoMensal']) {
            try {
                $faturacao = $this->faturacaoService ?? app(FaturacaoService::class);
                $faturacao->gerarReciboSeNecessario($confirmado['pagamentoMensal']);
            } catch (\Throwable $e) {
                Log::error('Falha ao gerar ou enviar recibo após confirmação de pagamento online.', [
                    'pagamento_online_id' => $confirmado['pagamento']->id,
                    'pagamento_mensal_id' => $confirmado['pagamentoMensal']->id,
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        return $confirmado['pagamento'];
    }
}