<?php

namespace App\Services\Faturacao;

use App\Contracts\ReciboEmissorInterface;
use App\Mail\ReciboPagamentoMail;
use App\Models\PagamentoMensal;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class FaturacaoService
{
    public function resolverEmissor(?string $driver = null): ReciboEmissorInterface
    {
        $ativo = $driver ?: config('faturacao.driver', 'simulador');

        return match ($ativo) {
            'simulador' => app(SimuladorReciboService::class),
            // 'moloni' => app(MoloniReciboService::class),
            default => throw new InvalidArgumentException("Driver de faturação não suportado: {$ativo}"),
        };
    }

    public function gerarReciboSeNecessario(PagamentoMensal $pagamento, bool $forcar = false, bool $enviarEmail = true): PagamentoMensal
    {
        if ($pagamento->estado !== 'Pago') {
            return $pagamento;
        }

        $jaTemRecibo = ! empty($pagamento->numero_recibo) && ! empty($pagamento->recibo_pdf_path);

        if ($forcar || ! $jaTemRecibo) {
            $emissor = $this->resolverEmissor();
            $dados = $emissor->emitirParaPagamento($pagamento);

            $pagamento->update($dados);
            $pagamento = $pagamento->fresh();
        }

        if ($enviarEmail) {
            $this->enviarReciboPorEmailSeNecessario($pagamento, $forcar);
        }

        return $pagamento;
    }

    public function enviarReciboPorEmailSeNecessario(PagamentoMensal $pagamento, bool $forcar = false): bool
    {
        if ($pagamento->estado !== 'Pago') {
            return false;
        }

        $temColunaEnviado = Schema::hasColumn($pagamento->getTable(), 'enviado_email_em');

        if (! $forcar && $temColunaEnviado && ! empty($pagamento->enviado_email_em)) {
            return false;
        }

        $pagamento->loadMissing(['aluno.user']);
        $destinatario = $this->resolverDestinatarioEmail($pagamento);

        if (! $destinatario) {
            Log::warning('Recibo de pagamento não enviado: sem e-mail válido associado.', [
                'pagamento_id' => $pagamento->id,
                'aluno_id' => $pagamento->aluno_id,
            ]);

            return false;
        }

        $caminhoPdf = $pagamento->recibo_pdf_path ?? $pagamento->recibo_path ?? null;

        Mail::to($destinatario)->send(new ReciboPagamentoMail($pagamento, $caminhoPdf));

        if ($temColunaEnviado) {
            $pagamento->update([
                'enviado_email_em' => now(),
            ]);
        }

        return true;
    }

    private function resolverDestinatarioEmail(PagamentoMensal $pagamento): ?string
    {
        $aluno = $pagamento->aluno;
        if (! $aluno) {
            return null;
        }

        $candidatos = [
            $aluno->encarregado_email ?? null,
            $aluno->user?->email ?? null,
            $aluno->email ?? null,
        ];

        foreach ($candidatos as $email) {
            $limpo = is_string($email) ? trim($email) : '';
            if ($limpo !== '' && filter_var($limpo, FILTER_VALIDATE_EMAIL)) {
                return $limpo;
            }
        }

        return null;
    }
}