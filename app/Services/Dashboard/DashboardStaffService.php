<?php

namespace App\Services\Dashboard;

use App\Models\Aluno;
use App\Models\Evento;
use App\Models\PedidoExperimental;
use App\Models\PlanoTreino;
use App\Models\Polo;
use App\Models\Presenca;
use App\Models\SessaoTreino;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardStaffService
{
    public function montarDados(User $user, string $dataFiltro, bool $temPivotParcerias): array
    {
        $role = $user->role;
        $isDiretor = $role === 'diretor';
        $canAdmin = $isDiretor || $role === 'administrativo';
        $canTech = $isDiretor || $role === 'treinador';

        $camposOcultos = [];
        if (! $canTech) {
            $camposOcultos[] = 'notas_tecnicas';
        }
        if (! $canAdmin) {
            $camposOcultos[] = 'notas_administrativas';
        }

        $relacoesStaff = [
            'user:id,email',
            'pagamentos',
            'poloRelacao',
            'graduacaoRelacao',
            'examesGraduacao.graduacao',
            'padrinho:id,nome,telefone',
            'afilhados:id,indicado_por_aluno_id,nome,polo_id,graduacao_id,ativo,created_at',
            'afilhados.poloRelacao:id,nome',
            'afilhados.graduacaoRelacao:id,nome',
        ];

        if ($temPivotParcerias) {
            $relacoesStaff[] = 'parcerias:id,nome,codigo,desconto_percentagem,ativo';
        }

        $alunos = Aluno::with($relacoesStaff)
            ->withCount(['presencas as presencas_count' => fn ($q) => $q->where('estado', 'Presente')])
            ->withCount('presencas as sessoes_registadas')
            ->where('ativo', true)
            ->orderBy('nome')
            ->get()
            ->makeHidden($camposOcultos);

        $alunosInativos = collect();
        $pedidos = collect();

        if ($canAdmin) {
            $alunosInativos = Aluno::with($relacoesStaff)
                ->withCount(['presencas as presencas_count' => fn ($q) => $q->where('estado', 'Presente')])
                ->where('ativo', false)
                ->orderByDesc('updated_at')
                ->get()
                ->makeHidden($camposOcultos);

            $pedidos = PedidoExperimental::with(['poloRelacao', 'padrinho:id,nome'])
                ->whereNotIn('estado', ['Convertido', 'Arquivado'])
                ->orderByDesc('id')
                ->get();
        }

        $presencasDia = [];
        $sessoesMes = 0;
        $planos = collect();
        $sessoesTreino = collect();
        $presencasHistorico = collect();
        $eventos = collect();

        if ($canTech || $canAdmin) {
            $presencasDia = Presenca::whereDate('data_treino', $dataFiltro)
                ->pluck('estado', 'aluno_id')
                ->toArray();

            $dataRef = Carbon::parse($dataFiltro);
            $inicioMes = $dataRef->copy()->startOfMonth()->toDateString();
            $fimMes = $dataRef->copy()->endOfMonth()->toDateString();

            $sessoesMes = Presenca::whereBetween('data_treino', [$inicioMes, $fimMes])
                ->distinct()
                ->count(DB::raw("CONCAT(data_treino, '-', COALESCE(polo_id, 0))"));

            $planos = PlanoTreino::orderByDesc('id')->get();
            $polosNomePorId = Polo::pluck('nome', 'id');

            $sessoesTreino = SessaoTreino::with('poloRelacao:id,nome')
                ->orderByDesc('data_treino')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'data_treino' => optional($s->data_treino)->format('Y-m-d') ?? substr((string) $s->data_treino, 0, 10),
                    'polo_id' => $s->polo_id,
                    'polo' => $s->poloRelacao?->nome ?? ($polosNomePorId[$s->polo_id] ?? ''),
                    'escalao' => $s->escalao,
                    'plano_treino_id' => $s->plano_treino_id,
                    'hora_inicio' => $s->hora_inicio,
                    'duracao_min' => $s->duracao_min,
                    'estado' => $s->estado,
                    'observacoes_pos_treino' => $s->observacoes_pos_treino,
                ]);

            $presencasHistorico = Presenca::whereDate('data_treino', '>=', now()->subMonths(6)->startOfDay())
                ->orderByDesc('data_treino')
                ->orderByDesc('id')
                ->get(['id', 'aluno_id', 'polo_id', 'plano_treino_id', 'data_treino', 'estado'])
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'aluno_id' => $p->aluno_id,
                    'polo_id' => $p->polo_id,
                    'polo' => $polosNomePorId[$p->polo_id] ?? '',
                    'plano_treino_id' => $p->plano_treino_id,
                    'data_treino' => substr((string) $p->data_treino, 0, 10),
                    'estado' => $p->estado,
                ]);

            $eventos = Evento::with(['convocatorias.aluno.graduacaoRelacao'])
                ->orderByDesc('data_inicio')
                ->get();
        }

        return [
            'alunos' => $alunos,
            'alunosInativos' => $alunosInativos,
            'presencasDia' => $presencasDia,
            'sessoesMes' => $sessoesMes,
            'planos' => $planos,
            'sessoesTreino' => $sessoesTreino,
            'presencasHistorico' => $presencasHistorico,
            'pedidos' => $pedidos,
            'eventos' => $eventos,
        ];
    }
}