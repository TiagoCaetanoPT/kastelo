<?php

namespace App\Services\Faturacao;

use App\Contracts\ReciboEmissorInterface;
use App\Models\PagamentoMensal;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SimuladorReciboService implements ReciboEmissorInterface
{
    public function emitirParaPagamento(PagamentoMensal $pagamento): array
    {
        $pagamento->loadMissing(['aluno.poloRelacao']);
        $aluno = $pagamento->aluno;

        $numeroRecibo = sprintf(
            'SIM-%04d-%06d',
            (int) $pagamento->ano,
            (int) $pagamento->id
        );

        $dadosFiscais = $this->resolverDadosFiscais($aluno);

        $pasta = "recibos/{$pagamento->ano}/aluno_{$pagamento->aluno_id}";
        $nomeFicheiro = sprintf(
            'recibo_simulado_%04d_%02d_%s.pdf',
            $pagamento->ano,
            $pagamento->mes,
            Str::random(8)
        );
        $caminho = "{$pasta}/{$nomeFicheiro}";

        $dadosRecibo = [
            'numero_recibo' => $numeroRecibo,
            'simulado' => true,
            'emissor' => config('faturacao.emissor'),
            'cliente' => $dadosFiscais,
            'pagamento' => $pagamento,
            'aluno' => $aluno,
            'emitido_em' => now(),
        ];

        // Se barryvdh/laravel-dompdf estiver instalado, renderiza view Blade em PDF
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $conteudoPdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('recibos.simulado', $dadosRecibo)
                ->setPaper('a4', 'portrait')
                ->output();

            Storage::disk('local')->put($caminho, $conteudoPdf);
        } else {
            // Fallback para não falhar antes de instalar o pacote PDF
            $html = view('recibos.simulado', $dadosRecibo)->render();
            Storage::disk('local')->put($caminho, $html);
        }

        return [
            'numero_recibo' => $numeroRecibo,
            'recibo_pdf_path' => $caminho,
            'recibo_simulado' => true,
        ];
    }

    private function resolverDadosFiscais($aluno): array
    {
        if (! $aluno) {
            return [
                'nome' => 'Praticante',
                'nif' => '999999990',
                'morada' => '',
                'codigo_postal' => '',
                'localidade' => '',
            ];
        }

        if (! empty($aluno->faturacao_diferente)) {
            return [
                'nome' => $aluno->faturacao_nome ?: $aluno->nome,
                'nif' => $aluno->faturacao_nif ?: ($aluno->nif ?: '999999990'),
                'morada' => $aluno->faturacao_morada ?: ($aluno->morada ?: ''),
                'codigo_postal' => $aluno->faturacao_codigo_postal ?: ($aluno->codigo_postal ?: ''),
                'localidade' => $aluno->faturacao_localidade ?: ($aluno->localidade ?: ''),
            ];
        }

        return [
            'nome' => $aluno->nome,
            'nif' => $aluno->nif ?: '999999990',
            'morada' => $aluno->morada ?: '',
            'codigo_postal' => $aluno->codigo_postal ?: '',
            'localidade' => $aluno->localidade ?: '',
        ];
    }
}