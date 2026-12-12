<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Graduacao;
use App\Models\Parceria;
use App\Models\PedidoExperimental;
use App\Models\Polo;
use App\Models\WhatsappGrupo;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\IndicarAmigoRequest;
use App\Services\Dashboard\DashboardAlunoService;
use App\Services\Dashboard\DashboardStaffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DojoController extends Controller
{
    public function __construct(
        private readonly DashboardAlunoService $dashboardAlunoService,
        private readonly DashboardStaffService $dashboardStaffService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $temParcerias = Schema::hasTable('parcerias');
        $temPivotParcerias = $temParcerias && Schema::hasTable('aluno_parceria');

        $parcerias = $temParcerias
            ? Parceria::withCount('alunos')->orderBy('nome')->get()
            : collect();

        $propsComuns = [
            'role' => $user->role,
            'utilizador' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'parcerias' => $parcerias,
            'podeSimularPagamento' => (bool) config('pagamentos.permitir_simulacao', false),
        ];

        if ($user->role === 'aluno') {
            return Inertia::render('Dashboard', [
                ...$propsComuns,
                ...$this->dashboardAlunoService->montarDados($user, $temPivotParcerias),
            ]);
        }

        $dataBruta = (string) $request->query('data', now()->toDateString());
        $dataFiltro = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataBruta)
            ? $dataBruta
            : now()->toDateString();

        return Inertia::render('Dashboard', [
            ...$propsComuns,
            ...$this->dashboardStaffService->montarDados($user, $dataFiltro, $temPivotParcerias),
            'dataFiltro' => $dataFiltro,
            'whatsappGrupos' => WhatsappGrupo::orderBy('nome')->get(),
            'polos' => Polo::orderBy('ordem')->orderBy('nome')->get(),
            'graduacoes' => Graduacao::orderBy('ordem')->get(),
        ]);
    }

    public function indicarAmigo(IndicarAmigoRequest $request): RedirectResponse
    {
        $user = $request->user();
        $padrinho = Aluno::where('user_id', $user->id)->firstOrFail();

        $dados = $request->validated();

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

        PedidoExperimental::create([
            'padrinho_aluno_id' => $padrinho->id,
            'nome' => $dados['nome'],
            'telefone' => $dados['telefone'],
            'idade' => $dados['idade'] ?? null,
            'escalao' => $escalao,
            'polo_id' => $dados['polo_id'] ?? $padrinho->polo_id,
            'estado' => 'Novo',
            'observacoes' => 'Indicado pelo aluno: ' . $padrinho->nome . (!empty($dados['observacoes']) ? ' — ' . $dados['observacoes'] : ''),
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', 'Convite enviado! Assim que o teu amigo se inscrever, recebes 10% de desconto na mensalidade.');
    }

    public function exportCsv(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $alunos = Aluno::with(['pagamentos', 'poloRelacao', 'graduacaoRelacao', 'parcerias', 'afilhados'])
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
                'Observações Administrativas',
            ], ';');

            foreach ($alunos as $a) {
                $poloNome = $a->poloRelacao?->nome ?? $a->polo ?? '-';
                $graduacaoNome = $a->graduacaoRelacao?->nome ?? $a->graduacao ?? '-';
                $desconto = (float) ($a->desconto_calculado ?? 0);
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
                    $a->notas_administrativas ?? '',
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}