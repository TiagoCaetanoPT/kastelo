<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\PagamentoMensal;
use App\Services\Faturacao\FaturacaoService;
use App\Http\Requests\IsentarMesRequest;
use App\Http\Requests\UploadReciboPdfRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FinanceiroController extends Controller
{
    public function __construct(
        private readonly FaturacaoService $faturacaoService
    ) {
    }

    private function obterValorMensalidadeComDesconto(Aluno $aluno): float
    {
        if (isset($aluno->mensalidade_final)) {
            return round((float) $aluno->mensalidade_final, 2);
        }

        $base = (float) ($aluno->mensalidade_valor ?? 0);
        $desconto = (float) ($aluno->desconto_calculado ?? 0);

        return round(max(0, $base * (1 - ($desconto / 100))), 2);
    }

    private function montarObservacoesDesconto(Aluno $aluno, float $valorLiquidado, ?string $obsExistente = null): ?string
    {
        $desconto = (float) ($aluno->desconto_calculado ?? 0);
        $base = (float) ($aluno->mensalidade_valor ?? 0);

        if ($desconto <= 0) {
            return $obsExistente;
        }

        $nota = sprintf(
            'Desconto -%s%% aplicado (Base: %s € -> Pago: %s €)',
            number_format($desconto, 0, ',', ''),
            number_format($base, 2, ',', ''),
            number_format($valorLiquidado, 2, ',', '')
        );

        return $obsExistente ? "{$obsExistente} | {$nota}" : $nota;
    }

    private function guardarOuRestaurarPagamento(Aluno $aluno, int $ano, int $mes, array $atributos): PagamentoMensal
    {
        return DB::transaction(function () use ($aluno, $ano, $mes, $atributos) {
            $pagamento = PagamentoMensal::withTrashed()
                ->where('aluno_id', $aluno->id)
                ->where('ano', $ano)
                ->where('mes', $mes)
                ->first();

            if ($pagamento) {
                if ($pagamento->trashed()) {
                    $pagamento->restore();
                }
                $pagamento->update($atributos);

                return $pagamento->fresh();
            }

            return PagamentoMensal::create(array_merge([
                'aluno_id' => $aluno->id,
                'ano' => $ano,
                'mes' => $mes,
            ], $atributos));
        });
    }

    private function emitirReciboEEnviarEmail(PagamentoMensal $pagamento): void
    {
        try {
            $this->faturacaoService->gerarReciboSeNecessario($pagamento);
        } catch (\Throwable $e) {
            Log::error('Falha ao gerar ou enviar recibo após liquidação na secretaria.', [
                'pagamento_mensal_id' => $pagamento->id,
                'aluno_id' => $pagamento->aluno_id,
                'erro' => $e->getMessage(),
            ]);
        }
    }

    public function toggleMensalidade(Request $request, Aluno $aluno)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        if ($aluno->isento_mensalidade) {
            return redirect()->route('dashboard', [], 303)
                ->with('error', "{$aluno->nome} está isento de mensalidade.");
        }

        $valorLiquidar = $this->obterValorMensalidadeComDesconto($aluno);
        $metodo = $request->input('metodo_pagamento', 'Numerário / Balcão');
        $obs = $this->montarObservacoesDesconto($aluno, $valorLiquidar, $request->input('observacoes'));

        if ($request->filled(['ano', 'mes'])) {
            $anoAlvo = (int) $request->input('ano');
            $mesAlvo = (int) $request->input('mes');
            $label = sprintf('%02d/%04d', $mesAlvo, $anoAlvo);

            $pagamentoMensal = $this->guardarOuRestaurarPagamento($aluno, $anoAlvo, $mesAlvo, [
                'valor' => $valorLiquidar,
                'estado' => 'Pago',
                'metodo_pagamento' => $metodo,
                'pago_em' => now(),
                'registado_por' => $request->user()?->id,
                'observacoes' => $obs,
            ]);

            $this->emitirReciboEEnviarEmail($pagamentoMensal);

            return redirect()->route('dashboard', [], 303)
                ->with('success', "Mensalidade de {$label} liquidada para {$aluno->nome} (" . number_format($valorLiquidar, 2, ',', '') . " €)!");
        }

        $pendentes = $aluno->obterMesesPendentes();

        if (count($pendentes) > 0) {
            $alvo = $pendentes[0];

            $pagamentoMensal = $this->guardarOuRestaurarPagamento($aluno, (int) $alvo['ano'], (int) $alvo['mes'], [
                'valor' => $valorLiquidar,
                'estado' => 'Pago',
                'metodo_pagamento' => $metodo,
                'pago_em' => now(),
                'registado_por' => $request->user()?->id,
                'observacoes' => $obs,
            ]);

            $this->emitirReciboEEnviarEmail($pagamentoMensal);

            $restantes = count($pendentes) - 1;
            $valorFormatado = number_format($valorLiquidar, 2, ',', '');
            $msg = $restantes > 0
                ? "Mensalidade de {$alvo['label']} liquidada ({$valorFormatado} €) para {$aluno->nome}. Ainda resta(m) {$restantes} mês(es) em dívida."
                : "Mensalidade de {$alvo['label']} liquidada ({$valorFormatado} €)! Conta de {$aluno->nome} totalmente regularizada.";

            return redirect()->route('dashboard', [], 303)->with('success', $msg);
        }

        PagamentoMensal::withTrashed()
            ->where('aluno_id', $aluno->id)
            ->where('ano', now()->year)
            ->where('mes', now()->month)
            ->forceDelete();

        return redirect()->route('dashboard', [], 303)
            ->with('success', "Pagamento do mês corrente revertido para Pendente ({$aluno->nome}).");
    }

    public function isentarMes(IsentarMesRequest $request, Aluno $aluno)
    {
        $validated = $request->validated();

        $label = sprintf('%02d/%04d', $validated['mes'], $validated['ano']);

        $this->guardarOuRestaurarPagamento($aluno, (int) $validated['ano'], (int) $validated['mes'], [
            'valor' => 0.00,
            'estado' => 'Isento',
            'metodo_pagamento' => null,
            'pago_em' => now(),
            'registado_por' => $request->user()?->id,
            'observacoes' => !empty($validated['observacoes'])
                ? $validated['observacoes']
                : 'Isenção / Perdão de mensalidade',
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', "Mensalidade de {$label} de {$aluno->nome} marcada como Isenta.");
    }

    public function uploadReciboPdf(UploadReciboPdfRequest $request, PagamentoMensal $pagamento)
    {
        $validated = $request->validated();

        if ($pagamento->recibo_pdf_path && Storage::disk('local')->exists($pagamento->recibo_pdf_path)) {
            Storage::disk('local')->delete($pagamento->recibo_pdf_path);
        }

        $pasta = "recibos/{$pagamento->ano}/aluno_{$pagamento->aluno_id}";
        $nomeFicheiro = sprintf('recibo_%04d_%02d_%s.pdf', $pagamento->ano, $pagamento->mes, Str::random(8));
        $caminho = $request->file('recibo_pdf')->storeAs($pasta, $nomeFicheiro, 'local');

        $pagamento->update([
            'recibo_pdf_path' => $caminho,
            'numero_recibo' => $validated['numero_recibo'] ?? $pagamento->numero_recibo,
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', 'Recibo PDF anexado com sucesso!');
    }

    public function downloadReciboPdf(Request $request, PagamentoMensal $pagamento)
    {
        $user = $request->user();

        $autorizado = in_array($user->role, ['diretor', 'administrativo'])
            || ($user->role === 'aluno' && $pagamento->aluno && (int) $pagamento->aluno->user_id === (int) $user->id);

        abort_unless($autorizado, 403, 'Sem permissão para aceder a este recibo.');

        $caminho = $pagamento->recibo_pdf_path ?? $pagamento->recibo_path;

        abort_unless($caminho && Storage::disk('local')->exists($caminho), 404, 'Ficheiro PDF não encontrado.');

        $nomeFicheiro = sprintf(
            'Fatura_Recibo_Kastelo_%02d_%04d_%s.pdf',
            $pagamento->mes,
            $pagamento->ano,
            Str::slug($pagamento->aluno->nome ?? 'atleta')
        );

        return Storage::disk('local')->response($caminho, $nomeFicheiro, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}