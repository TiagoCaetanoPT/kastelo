<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAlunoRequest;
use App\Http\Requests\UpdateAlunoRequest;
use App\Models\Aluno;
use App\Models\PedidoExperimental;
use App\Services\AlunoInscricaoService;
use App\Services\EvolutionService;
use App\Models\Graduacao;
use App\Models\PagamentoMensal;
use App\Models\Polo;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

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
        unset($data['mensalidade_estado'], $data['criar_acesso_pass']);

        $data['isento_mensalidade'] = ($estadoInicial === 'Isento');
        $data['user_id'] = $acesso['user']->id;
        $data['ativo'] = true;

        $aluno = Aluno::create($data);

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
        unset($data['mensalidade_estado'], $data['criar_acesso_email'], $data['criar_acesso_pass']);

        if ($estadoSelecionado !== null) {
            $data['isento_mensalidade'] = ($estadoSelecionado === 'Isento');
        }

        $aluno->update($data);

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

        Aluno::create([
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
        ]);

        $pedido->update(['estado' => 'Convertido']);

        return to_route('dashboard')->with(
            'success',
            "{$pedido->nome} inscrito! Login: {$acesso['email']} (Pass: {$acesso['password']})"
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
}