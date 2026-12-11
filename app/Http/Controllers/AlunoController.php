<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAlunoRequest;
use App\Http\Requests\UpdateAlunoRequest;
use App\Models\Aluno;
use App\Models\ExameGraduacao;
use App\Models\Graduacao;
use App\Models\PagamentoMensal;
use App\Models\Parceria;
use App\Models\PedidoExperimental;
use App\Models\Polo;
use App\Models\User;
use App\Services\AlunoInscricaoService;
use App\Services\EvolutionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AlunoController extends Controller
{
    public function __construct(
        private readonly AlunoInscricaoService $inscricaoService
    ) {
    }

    public function store(StoreAlunoRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto_path'] = $request->file('foto')->store('alunos/fotos', 'public');
        }
        unset($data['foto']);

        $data = $this->normalizarFaturacao($data);

        $emailPreferencial = $data['email'] ?: ($data['encarregado_email'] ?? null);
        if ($emailPreferencial && User::where('email', $emailPreferencial)->exists()) {
            $emailPreferencial = null;
        }

        $acesso = $this->criarUtilizadorParaAluno(
            $data['nome'],
            $emailPreferencial,
            $data['criar_acesso_pass'] ?? null
        );

        $estadoInicial = $data['mensalidade_estado'];
        $parceriaIds = $data['parceria_ids'] ?? null;
        unset($data['mensalidade_estado'], $data['criar_acesso_pass'], $data['parceria_ids']);

        $data['isento_mensalidade'] = ($estadoInicial === 'Isento');
        $data['user_id'] = $acesso['user']->id;
        $data['ativo'] = true;

        $aluno = Aluno::create($data);

        if (in_array($request->user()?->role, ['diretor', 'administrativo']) && $parceriaIds !== null) {
            $this->sincronizarParceriasAluno($aluno, (array) $parceriaIds);
        }

        if ($estadoInicial === 'Pago') {
            PagamentoMensal::create([
                'aluno_id' => $aluno->id,
                'ano' => now()->year,
                'mes' => now()->month,
                'valor' => $aluno->mensalidade_valor,
                'estado' => 'Pago',
                'pago_em' => now(),
                'registado_por' => $request->user()?->id,
            ]);
        }

        return to_route('dashboard')->with(
            'success',
            "Praticante inscrito! Login: {$acesso['email']} (Pass: {$acesso['password']})"
        );
    }

    public function update(UpdateAlunoRequest $request, Aluno $aluno)
    {
        $data = $request->validated();
        $data = $this->processarFotoAluno($request, $aluno, $data);

        if ($request->user()->role === 'treinador') {
            $aluno->update($data);

            return back(303)->with('success', 'Avaliação técnica atualizada.');
        }

        if (array_key_exists('faturacao_diferente', $data)) {
            $data = $this->normalizarFaturacao($data);
        }

        if ($aluno->user && (isset($data['nome']) || !empty($data['criar_acesso_email']) || !empty($data['criar_acesso_pass']))) {
            $updateUser = [];
            if (isset($data['nome'])) {
                $updateUser['name'] = $data['nome'];
            }
            if (!empty($data['criar_acesso_email'])) {
                $updateUser['email'] = $data['criar_acesso_email'];
            }
            if (!empty($data['criar_acesso_pass'])) {
                $updateUser['password'] = Hash::make($data['criar_acesso_pass']);
            }
            if (!empty($updateUser)) {
                $aluno->user->update($updateUser);
            }
        }

        $estadoSelecionado = $data['mensalidade_estado'] ?? null;
        $temParceriaIds = array_key_exists('parceria_ids', $data);
        $parceriaIds = $data['parceria_ids'] ?? [];
        unset($data['mensalidade_estado'], $data['criar_acesso_email'], $data['criar_acesso_pass'], $data['parceria_ids']);

        if ($estadoSelecionado !== null) {
            $data['isento_mensalidade'] = ($estadoSelecionado === 'Isento');
        }

        $aluno->update($data);

        if (in_array($request->user()?->role, ['diretor', 'administrativo']) && $temParceriaIds) {
            $this->sincronizarParceriasAluno($aluno, (array) $parceriaIds);
        }

        if ($estadoSelecionado !== null) {
            $mesAtual = now()->month;
            $anoAtual = now()->year;

            if ($estadoSelecionado === 'Pago') {
                PagamentoMensal::updateOrCreate(
                    ['aluno_id' => $aluno->id, 'ano' => $anoAtual, 'mes' => $mesAtual],
                    [
                        'valor' => $aluno->mensalidade_valor,
                        'estado' => 'Pago',
                        'pago_em' => now(),
                        'registado_por' => $request->user()?->id,
                    ]
                );
            } else {
                PagamentoMensal::where('aluno_id', $aluno->id)
                    ->where('ano', $anoAtual)
                    ->where('mes', $mesAtual)
                    ->delete();
            }
        }

        return back(303)->with('success', 'Ficha do atleta atualizada.');
    }

    private function sincronizarParceriasAluno(Aluno $aluno, array $parceriaIds): void
    {
        if (! Schema::hasTable('aluno_parceria') || ! Schema::hasTable('parcerias')) {
            return;
        }

        if (! method_exists($aluno, 'parcerias')) {
            return;
        }

        $idsLimpos = collect($parceriaIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $syncData = [];
        if ($idsLimpos->isNotEmpty()) {
            $parceriasValidas = Parceria::whereIn('id', $idsLimpos)
                ->where('ativo', true)
                ->get();

            foreach ($parceriasValidas as $parceria) {
                $syncData[$parceria->id] = [
                    'desconto_percentagem' => round((float) $parceria->desconto_percentagem, 2),
                ];
            }
        }

        $aluno->parcerias()->sync($syncData);

        if (Schema::hasColumn('alunos', 'desconto_parceria_percentagem')) {
            $totalDesconto = collect($syncData)->sum(fn ($pivot) => (float) ($pivot['desconto_percentagem'] ?? 0));
            $aluno->update([
                'desconto_parceria_percentagem' => min(50, round($totalDesconto, 2)),
            ]);
        }
    }

    public function destroy(Request $request, Aluno $aluno)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $notaSaida = 'Inativo desde ' . now()->format('d/m/Y');
        $aluno->update([
            'ativo' => false,
            'notas_administrativas' => $aluno->notas_administrativas ? "{$aluno->notas_administrativas} | {$notaSaida}" : $notaSaida,
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', "{$aluno->nome} foi movido para a lista de ex-alunos.");
    }

    public function reativar(Request $request, Aluno $aluno)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $notaReingresso = 'Reingresso em ' . now()->format('d/m/Y');
        $aluno->update([
            'ativo' => true,
            'isento_mensalidade' => false,
            'seguro_estado' => 'Por Renovar',
            'notas_administrativas' => $aluno->notas_administrativas ? "{$aluno->notas_administrativas} | {$notaReingresso}" : $notaReingresso,
            'data_inicio_cobranca' => now()->startOfMonth()->toDateString(),
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', "{$aluno->nome} voltou a ser inscrito como praticante ativo!");
    }

    public function converterPedido(Request $request, PedidoExperimental $pedido)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $acesso = $this->criarUtilizadorParaAluno($pedido->nome);

        $escalaoNormalizado = match (true) {
            str_contains($pedido->escalao ?? '', '4') || str_contains($pedido->escalao ?? '', 'Infantil') => 'Infantil (4-6)',
            str_contains($pedido->escalao ?? '', '7') || str_contains($pedido->escalao ?? '', 'Jovem') => 'Jovem (7-13)',
            str_contains($pedido->escalao ?? '', '14') || str_contains($pedido->escalao ?? '', 'Adulto') => 'Adultos (+14)',
            str_contains($pedido->escalao ?? '', 'Competi') => 'Competição',
            str_contains($pedido->escalao ?? '', 'Escola') || str_contains($pedido->escalao ?? '', 'ATL') => 'Escolas / ATL',
            default => 'Jovem (7-13)',
        };

        $dadosAluno = [
            'user_id' => $acesso['user']->id,
            'nome' => $pedido->nome,
            'escalao' => $escalaoNormalizado,
            'polo_id' => $pedido->polo_id ?? Polo::where('ativo', true)->orderBy('ordem')->value('id'),
            'graduacao_id' => Graduacao::where('ativo', true)->orderBy('ordem')->value('id') ?? 1,
            'telefone' => $pedido->telefone,
            'mensalidade_valor' => 30.00,
            'isento_mensalidade' => false,
            'seguro_estado' => 'Pendente',
            'apto_exame' => false,
            'ativo' => true,
            'notas' => 'Convertido a partir de pedido de aula experimental.',
            'data_inicio_cobranca' => now()->startOfMonth()->toDateString(),
        ];

        if (Schema::hasColumn('alunos', 'indicado_por_aluno_id')) {
            $dadosAluno['indicado_por_aluno_id'] = $pedido->padrinho_aluno_id ?? null;
        }

        Aluno::create($dadosAluno);

        $pedido->update(['estado' => 'Convertido']);

        $msgDesconto = '';
        if (!empty($pedido->padrinho_aluno_id) && Schema::hasColumn('alunos', 'indicado_por_aluno_id')) {
            $padrinho = Aluno::find($pedido->padrinho_aluno_id);
            if ($padrinho) {
                $ativos = $padrinho->afilhados()->where('ativo', true)->count();
                $novoDesconto = min(30, $ativos * 10);

                if (Schema::hasColumn('alunos', 'desconto_percentagem')) {
                    $padrinho->update(['desconto_percentagem' => max((float) $padrinho->desconto_percentagem, (float) $novoDesconto)]);
                }

                $msgDesconto = " | Desconto de {$novoDesconto}% atribuído ao padrinho {$padrinho->nome}!";
            }
        }

        return redirect()->route('dashboard', [], 303)->with(
            'success',
            "{$pedido->nome} inscrito! Login: {$acesso['email']} (Pass: {$acesso['password']}){$msgDesconto}"
        );
    }

    public function arquivarPedido(Request $request, PedidoExperimental $pedido)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $pedido->update(['estado' => 'Arquivado']);

        return back()->with('success', 'Pedido arquivado.');
    }

    private function normalizarFaturacao(array $data): array
    {
        if (empty($data['faturacao_diferente'])) {
            $data['faturacao_diferente'] = false;
            $data['faturacao_nome'] = null;
            $data['faturacao_nif'] = null;
            $data['faturacao_morada'] = null;
            $data['faturacao_codigo_postal'] = null;
            $data['faturacao_localidade'] = null;
        }

        return $data;
    }

    private function processarFotoAluno(Request $request, Aluno $aluno, array $data): array
    {
        if ($request->boolean('remover_foto') && $aluno->foto_path) {
            Storage::disk('public')->delete($aluno->foto_path);
            $data['foto_path'] = null;
        }

        if ($request->hasFile('foto')) {
            if ($aluno->foto_path) {
                Storage::disk('public')->delete($aluno->foto_path);
            }
            $data['foto_path'] = $request->file('foto')->store('alunos/fotos', 'public');
        }

        unset($data['foto'], $data['remover_foto']);

        return $data;
    }

    private function criarUtilizadorParaAluno(string $nome, ?string $emailPersonalizado = null, ?string $passwordPersonalizada = null): array
    {
        $password = !empty($passwordPersonalizada) ? $passwordPersonalizada : 'KasteloKarate';

        if (!empty($emailPersonalizado)) {
            $email = strtolower(trim($emailPersonalizado));
        } else {
            $baseSlug = Str::slug($nome, '.') ?: 'atleta';
            $email = "{$baseSlug}@kastelo.pt";
            $contador = 2;

            while (User::where('email', $email)->exists()) {
                $email = "{$baseSlug}{$contador}@kastelo.pt";
                $contador++;
            }
        }

        $user = User::create([
            'name' => $nome,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'aluno',
            'email_verified_at' => now(),
        ]);

        return [
            'user' => $user,
            'email' => $email,
            'password' => $password,
        ];
    }

    public function enviarWhatsappPedido(Request $request, PedidoExperimental $pedido)
    {
        $validated = $request->validate([
            'mensagem' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        if (empty($pedido->telefone)) {
            return back(303)->with('error', 'Este pedido não tem número de telemóvel associado.');
        }

        $enviado = EvolutionService::sendText($pedido->telefone, $validated['mensagem']);

        if (!$enviado) {
            return back(303)->with('error', 'Falha ao enviar mensagem via WhatsApp. Verifique a ligação à Evolution API.');
        }

        if ($pedido->estado === 'Novo') {
            $pedido->update(['estado' => 'Contactado']);
        }

        return back(303)->with('success', "Mensagem enviada para {$pedido->nome}!");
    }

    public function storeExame(Request $request, Aluno $aluno)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);

        $validated = $request->validate([
            'graduacao_id' => ['required', 'integer', 'exists:graduacoes,id'],
            'data_exame' => ['required', 'date'],
            'resultado' => ['required', 'in:Aprovado,Aprovado com Mérito,Adiado'],
            'examinador' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string'],
            'nova_data_prevista' => ['nullable', 'date'],
        ]);

        $aluno->examesGraduacao()->create([
            'graduacao_id' => $validated['graduacao_id'],
            'data_exame' => $validated['data_exame'],
            'resultado' => $validated['resultado'],
            'examinador' => $validated['examinador'] ?? null,
            'observacoes' => $validated['observacoes'] ?? null,
        ]);

        if (in_array($validated['resultado'], ['Aprovado', 'Aprovado com Mérito'])) {
            $aluno->update([
                'graduacao_id' => $validated['graduacao_id'],
                'proximo_exame_previsto' => $validated['nova_data_prevista'] ?? null,
            ]);
        }

        return back(303)->with('success', 'Exame registado e graduação do praticante atualizada!');
    }

    public function destroyExame(Request $request, Aluno $aluno, ExameGraduacao $exame)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);
        abort_unless($exame->aluno_id === $aluno->id, 404);

        $exame->delete();

        return back(303)->with('success', 'Registo de exame eliminado do histórico.');
    }

    public function diplomaExame(Request $request, Aluno $aluno, ExameGraduacao $exame)
    {
        abort_unless($exame->aluno_id === $aluno->id, 404);
        abort_if($exame->resultado === 'Adiado', 403, 'Apenas exames aprovados emitem diploma.');

        $user = $request->user();
        $isStaff = in_array($user->role, ['diretor', 'treinador', 'administrativo']);
        $isProprioAluno = $aluno->user_id === $user->id;

        abort_unless($isStaff || $isProprioAluno, 403);

        $exame->load('graduacao');
        $aluno->load('poloRelacao');

        $pdf = Pdf::loadView('pdf.diploma-graduacao', [
            'aluno' => $aluno,
            'exame' => $exame,
        ])->setPaper('a4', 'landscape');

        $nomeFicheiro = 'Diploma_' . str($aluno->nome)->slug('_') . '_' . str($exame->graduacao->nome)->slug('_') . '.pdf';

        return $pdf->stream($nomeFicheiro);
    }
}