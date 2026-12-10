<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Evento;
use App\Models\Graduacao;
use App\Models\PedidoExperimental;
use App\Models\PlanoTreino;
use App\Models\Polo;
use App\Models\Presenca;
use App\Models\SessaoTreino;
use App\Models\WhatsappGrupo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DojoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->role;

        if ($role === 'aluno') {
            $relacoesAluno = [
                'user:id,email',
                'pagamentos',
                'poloRelacao',
                'graduacaoRelacao',
                'examesGraduacao.graduacao',
            ];

            if (Schema::hasColumn('alunos', 'indicado_por_aluno_id')) {
                $relacoesAluno[] = 'afilhados:id,indicado_por_aluno_id,nome,graduacao_id,polo_id,ativo,created_at';
                $relacoesAluno[] = 'afilhados.graduacaoRelacao:id,nome';
                $relacoesAluno[] = 'afilhados.poloRelacao:id,nome';
            }

            if (Schema::hasTable('convocatorias') && Schema::hasTable('eventos')) {
                $relacoesAluno['convocatorias'] = fn($q) => $q->whereHas('evento')
                    ->with('evento')
                    ->orderByDesc('id');
            }

            $meuPerfil = Aluno::with($relacoesAluno)
                ->withCount(['presencas as presencas_count' => fn($q) => $q->where('estado', 'Presente')])
                ->withCount('presencas as sessoes_registadas')
                ->where('user_id', $user->id)
                ->first();

            $convitesEnviados = [];
            if ($meuPerfil && Schema::hasColumn('pedido_experimentals', 'padrinho_aluno_id')) {
                $convitesEnviados = PedidoExperimental::with('poloRelacao:id,nome')
                    ->where('padrinho_aluno_id', $meuPerfil->id)
                    ->whereNotIn('estado', ['Convertido', 'Arquivado'])
                    ->orderByDesc('id')
                    ->get(['id', 'nome', 'polo_id', 'estado', 'created_at']);
            }

            if ($meuPerfil) {
                $meuPerfil->makeHidden(['notas_tecnicas', 'notas_administrativas']);
                $meuPerfil->setAttribute('convites_enviados', $convitesEnviados);
            }

            return Inertia::render('Dashboard', [
                'role' => 'aluno',
                'utilizador' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'meuPerfil' => $meuPerfil,
            ]);
        }

        $dataBruta = (string) $request->query('data', now()->toDateString());
        $dataFiltro = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataBruta)
            ? $dataBruta
            : now()->toDateString();

        $isDiretor = $role === 'diretor';
        $canAdmin = $isDiretor || $role === 'administrativo';
        $canTech = $isDiretor || $role === 'treinador';

        $camposOcultos = [];
        if (!$canTech) {
            $camposOcultos[] = 'notas_tecnicas';
        }
        if (!$canAdmin) {
            $camposOcultos[] = 'notas_administrativas';
        }

        $relacoesStaff = [
            'user:id,email',
            'pagamentos',
            'poloRelacao',
            'graduacaoRelacao',
            'examesGraduacao.graduacao',
        ];

        if (Schema::hasColumn('alunos', 'indicado_por_aluno_id')) {
            $relacoesStaff[] = 'padrinho:id,nome,telefone';
            $relacoesStaff[] = 'afilhados:id,indicado_por_aluno_id,nome,polo_id,graduacao_id,ativo,created_at';
            $relacoesStaff[] = 'afilhados.poloRelacao:id,nome';
            $relacoesStaff[] = 'afilhados.graduacaoRelacao:id,nome';
        }

        $alunos = Aluno::with($relacoesStaff)
            ->withCount(['presencas as presencas_count' => fn($q) => $q->where('estado', 'Presente')])
            ->withCount('presencas as sessoes_registadas')
            ->where('ativo', true)
            ->orderBy('nome')
            ->get()
            ->makeHidden($camposOcultos);

        $alunosInativos = [];
        $pedidos = [];
        if ($canAdmin) {
            $alunosInativos = Aluno::with(['user:id,email', 'pagamentos', 'poloRelacao', 'graduacaoRelacao', 'examesGraduacao.graduacao'])
                ->withCount(['presencas as presencas_count' => fn($q) => $q->where('estado', 'Presente')])
                ->where('ativo', false)
                ->orderByDesc('updated_at')
                ->get()
                ->makeHidden($camposOcultos);

            $relacoesPedidos = ['poloRelacao'];
            if (Schema::hasColumn('pedido_experimentals', 'padrinho_aluno_id')) {
                $relacoesPedidos[] = 'padrinho:id,nome';
            }

            $pedidos = PedidoExperimental::with($relacoesPedidos)
                ->whereNotIn('estado', ['Convertido', 'Arquivado'])
                ->orderByDesc('id')
                ->get();
        }

        $presencasDia = [];
        $sessoesMes = 0;
        $planos = [];
        $sessoesTreino = [];
        $presencasHistorico = [];
        $eventos = [];

        if ($canTech || $canAdmin) {
            $presencasDia = Presenca::whereDate('data_treino', $dataFiltro)
                ->pluck('estado', 'aluno_id')
                ->toArray();

            $mesAtual = substr($dataFiltro, 0, 7);
            $sessoesMes = Presenca::whereRaw("DATE_FORMAT(data_treino, '%Y-%m') = ?", [$mesAtual])
                ->distinct()
                ->count(DB::raw("CONCAT(data_treino, '-', COALESCE(polo_id, 0))"));

            $planos = PlanoTreino::orderByDesc('id')->get();
            $polosNomePorId = Polo::pluck('nome', 'id');

            if (Schema::hasTable('sessoes_treino')) {
                $sessoesTreino = SessaoTreino::with('poloRelacao:id,nome')
                    ->orderByDesc('data_treino')
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn($s) => [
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
            } else {
                $sessoesTreino = Presenca::select('data_treino', 'polo_id', 'plano_treino_id')
                    ->distinct()
                    ->orderByDesc('data_treino')
                    ->get()
                    ->map(fn($s) => [
                        'data_treino' => substr((string) $s->data_treino, 0, 10),
                        'polo_id' => $s->polo_id,
                        'polo' => $polosNomePorId[$s->polo_id] ?? '',
                        'escalao' => null,
                        'plano_treino_id' => $s->plano_treino_id,
                    ]);
            }

            $colunasPresencas = Schema::hasColumn('presencas', 'plano_treino_id')
                ? ['id', 'aluno_id', 'polo_id', 'plano_treino_id', 'data_treino', 'estado']
                : ['id', 'aluno_id', 'polo_id', 'data_treino', 'estado'];

            $presencasHistorico = Presenca::whereYear('data_treino', '>=', now()->subYear()->year)
                ->orderByDesc('data_treino')
                ->orderByDesc('id')
                ->get($colunasPresencas)
                ->map(fn($p) => [
                    'id' => $p->id,
                    'aluno_id' => $p->aluno_id,
                    'polo_id' => $p->polo_id,
                    'polo' => $polosNomePorId[$p->polo_id] ?? '',
                    'plano_treino_id' => $p->plano_treino_id ?? null,
                    'data_treino' => substr((string) $p->data_treino, 0, 10),
                    'estado' => $p->estado,
                ]);

            if (Schema::hasTable('eventos')) {
                $eventos = Evento::with(['convocatorias.aluno.graduacaoRelacao'])
                    ->orderByDesc('data_inicio')
                    ->get();
            }
        }

        return Inertia::render('Dashboard', [
            'role' => $role,
            'utilizador' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'alunos' => $alunos,
            'alunosInativos' => $alunosInativos,
            'presencasDia' => $presencasDia,
            'sessoesMes' => $sessoesMes,
            'planos' => $planos,
            'sessoesTreino' => $sessoesTreino,
            'presencasHistorico' => $presencasHistorico,
            'pedidos' => $pedidos,
            'eventos' => $eventos,
            'dataFiltro' => $dataFiltro,
            'whatsappGrupos' => WhatsappGrupo::orderBy('nome')->get(),
            'polos' => Polo::orderBy('ordem')->orderBy('nome')->get(),
            'graduacoes' => Graduacao::orderBy('ordem')->get(),
        ]);
    }

    public function indicarAmigo(Request $request)
    {
        $user = $request->user();
        $padrinho = Aluno::where('user_id', $user->id)->firstOrFail();

        $dados = $request->validate([
            'nome' => 'required|string|max:150',
            'telefone' => 'required|string|max:30',
            'idade' => 'nullable|integer|min:3|max:99',
            'polo_id' => 'nullable|exists:polos,id',
            'observacoes' => 'nullable|string|max:255',
        ]);

        // Determina o escalão pela idade do amigo (ou herda o do padrinho)
        $escalao = $padrinho->escalao ?? 'Formação';
        if (!empty($dados['idade'])) {
            $idade = (int) $dados['idade'];
            if ($idade <= 9) {
                $escalao = 'Infantil';
            } elseif ($idade <= 13) {
                $escalao = 'Juvenil';
            } elseif ($idade <= 17) {
                $escalao = 'Cadete / Júnior';
            } else {
                $escalao = 'Sénior / Adultos';
            }
        }

        $payload = [
            'nome' => $dados['nome'],
            'telefone' => $dados['telefone'],
            'idade' => $dados['idade'] ?? null,
            'escalao' => $escalao,
            'polo_id' => $dados['polo_id'] ?? $padrinho->polo_id,
            'estado' => 'Novo',
            'observacoes' => 'Indicado pelo aluno: ' . $padrinho->nome . (!empty($dados['observacoes']) ? ' — ' . $dados['observacoes'] : ''),
        ];

        if (Schema::hasColumn('pedido_experimentals', 'padrinho_aluno_id')) {
            $payload['padrinho_aluno_id'] = $padrinho->id;
        }

        PedidoExperimental::create($payload);

        return redirect()->route('dashboard', [], 303)
            ->with('success', 'Convite enviado! Assim que o teu amigo se inscrever, recebes 10% de desconto na mensalidade.');
    }

    public function exportCsv(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $alunos = Aluno::with(['pagamentos', 'poloRelacao', 'graduacaoRelacao'])
            ->where('ativo', true)
            ->withCount(['presencas as total_presencas' => fn($q) => $q->where('estado', 'Presente')])
            ->orderBy('nome')
            ->get();

        $filename = 'kastelo_alunos_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($alunos) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID',
                'Nome',
                'Género',
                'Data Nascimento',
                'Nº Identificação',
                'Escalão',
                'Polo',
                'Graduação',
                'NIF',
                'Morada',
                'Código Postal',
                'Localidade',
                'NIF Faturação',
                'Morada Faturação',
                'Encarregado',
                'Tel. Encarregado',
                'Telemóvel',
                'Mensalidade Base (€)',
                'Desconto (%)',
                'Mensalidade Final (€)',
                'Estado Mensalidade',
                'Seguro FNK-P',
                'Apto Exame',
                'Total Presenças',
                'Observações Públicas',
            ], ';');

            foreach ($alunos as $a) {
                $poloNome = $a->poloRelacao?->nome ?? $a->polo ?? '-';
                $graduacaoNome = $a->graduacaoRelacao?->nome ?? $a->graduacao ?? '-';
                $desconto = (float) ($a->desconto_calculado ?? $a->desconto_percentagem ?? 0);
                $mensalidadeFinal = (float) ($a->mensalidade_final ?? $a->mensalidade_valor);

                fputcsv($out, [
                    $a->id,
                    $a->nome,
                    $a->genero ?? '-',
                    $a->data_nascimento ?? '-',
                    $a->num_identificacao ?? '-',
                    $a->escalao,
                    $poloNome,
                    $graduacaoNome,
                    $a->nif ?? '-',
                    $a->morada ?? '-',
                    $a->codigo_postal ?? '-',
                    $a->localidade ?? '-',
                    $a->faturacao_diferente ? ($a->faturacao_nif ?? '-') : ($a->nif ?? '-'),
                    $a->faturacao_diferente ? trim("{$a->faturacao_morada}, {$a->faturacao_codigo_postal} {$a->faturacao_localidade}") : 'Igual à residência',
                    $a->encarregado ?? '-',
                    $a->encarregado_telefone ?? '-',
                    $a->telefone,
                    number_format((float) $a->mensalidade_valor, 2, ',', ''),
                    number_format($desconto, 0, ',', '') . '%',
                    number_format($mensalidadeFinal, 2, ',', ''),
                    $a->mensalidade_estado,
                    $a->seguro_estado,
                    $a->apto_exame ? 'Sim' : 'Não',
                    $a->total_presencas,
                    $a->notas ?? '',
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}