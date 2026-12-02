<?php

namespace App\Console\Commands;

use App\Models\Aluno;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ResetMensalidadesMensais extends Command
{
    protected $signature = 'dojo:reset-mensalidades {--force : Força a execução mesmo que já tenha corrido este mês}';

    protected $description = 'Coloca as mensalidades dos praticantes ativos em Pendente no dia 1 de cada mês (exceto Isentos).';

    public function handle(): int
    {
        $chaveMes = 'mensalidades_reset_' . now()->format('Y_m');

        if (! $this->option('force') && Cache::has($chaveMes)) {
            $this->info('As mensalidades deste mês já foram atualizadas.');
            return self::SUCCESS;
        }

        $mesAnterior = now()->subMonth();

        // Salvaguarda: garante que todos os alunos ativos marcados como 'Pago' têm recibo do mês anterior
        $alunosPagos = Aluno::where('ativo', true)
            ->where('mensalidade_estado', 'Pago')
            ->get();

        foreach ($alunosPagos as $aluno) {
            \App\Models\PagamentoMensal::firstOrCreate(
                [
                    'aluno_id' => $aluno->id,
                    'ano'      => $mesAnterior->year,
                    'mes'      => $mesAnterior->month,
                ],
                [
                    'valor'       => $aluno->mensalidade_valor,
                    'estado'      => 'Pago',
                    'pago_em'     => $mesAnterior->endOfMonth(),
                    'observacoes' => 'Fecho automático mensal',
                ]
            );
        }

        // Repõe para Pendente todos os ativos que não sejam Isentos
        $afetados = Aluno::where('ativo', true)
            ->where('mensalidade_estado', '!=', 'Isento')
            ->where('mensalidade_estado', '!=', 'Pendente')
            ->update([
                'mensalidade_estado' => 'Pendente',
            ]);

        Cache::forever($chaveMes, now()->toDateTimeString());

        $this->info("Histórico salvaguardado e mensalidades repostas para Pendente: {$afetados} praticante(s).");

        return self::SUCCESS;
    }
}