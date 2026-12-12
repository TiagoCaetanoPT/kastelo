<?php

namespace App\Services\Dashboard;

use App\Models\Aluno;
use App\Models\PagamentoOnline;
use App\Models\PedidoExperimental;
use App\Models\User;

class DashboardAlunoService
{
    public function montarDados(User $user, bool $temPivotParcerias): array
    {
        $relacoes = [
            'user:id,email',
            'pagamentos',
            'poloRelacao',
            'graduacaoRelacao',
            'examesGraduacao.graduacao',
            'afilhados:id,indicado_por_aluno_id,nome,graduacao_id,polo_id,ativo,created_at',
            'afilhados.graduacaoRelacao:id,nome',
            'afilhados.poloRelacao:id,nome',
            'convocatorias' => fn ($q) => $q->whereHas('evento')
                ->with('evento')
                ->orderByDesc('id'),
        ];

        if ($temPivotParcerias) {
            $relacoes[] = 'parcerias:id,nome,codigo,desconto_percentagem,ativo';
        }

        $meuPerfil = Aluno::with($relacoes)
            ->withCount(['presencas as presencas_count' => fn ($q) => $q->where('estado', 'Presente')])
            ->withCount('presencas as sessoes_registadas')
            ->where('user_id', $user->id)
            ->first();

        $convitesEnviados = collect();
        $pagamentosOnline = collect();

        if ($meuPerfil) {
            $convitesEnviados = PedidoExperimental::with('poloRelacao:id,nome')
                ->where('padrinho_aluno_id', $meuPerfil->id)
                ->whereNotIn('estado', ['Convertido', 'Arquivado'])
                ->orderByDesc('id')
                ->get(['id', 'nome', 'polo_id', 'estado', 'created_at']);

            $pagamentosOnline = PagamentoOnline::where('aluno_id', $meuPerfil->id)
                ->orderByDesc('id')
                ->take(10)
                ->get();

            $meuPerfil->makeHidden(['notas_tecnicas', 'notas_administrativas']);
            $meuPerfil->setAttribute('convites_enviados', $convitesEnviados);
            $meuPerfil->setAttribute('pagamentos_online', $pagamentosOnline);
        }

        return [
            'meuPerfil' => $meuPerfil,
        ];
    }
}