<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Graduacao;
use App\Models\PagamentoMensal;
use App\Models\PedidoExperimental;
use App\Models\Polo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AlunoController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $rules = [
            'nome' => ['required', 'string', 'min:2', 'max:150'],
            'genero' => ['nullable', 'string', 'max:30'],
            'data_nascimento' => ['nullable', 'date'],
            'num_identificacao' => ['nullable', 'string', 'max:40'],
            'nif' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'telefone' => ['required', 'string', 'min:9', 'max:30'],
            'encarregado' => ['nullable', 'string', 'max:150'],
            'encarregado_parentesco' => ['nullable', 'string', 'max:50'],
            'encarregado_email' => ['nullable', 'email', 'max:150'],
            'encarregado_telefone' => ['nullable', 'string', 'max:30'],
            'morada' => ['nullable', 'string', 'max:255'],
            'codigo_postal' => ['nullable', 'string', 'max:20'],
            'localidade' => ['nullable', 'string', 'max:100'],
            'faturacao_diferente' => ['boolean'],
            'faturacao_nome' => ['nullable', 'string', 'max:150'],
            'faturacao_nif' => ['nullable', 'string', 'max:20'],
            'faturacao_morada' => ['nullable', 'string', 'max:255'],
            'faturacao_codigo_postal' => ['nullable', 'string', 'max:20'],
            'faturacao_localidade' => ['nullable', 'string', 'max:100'],
            'escalao' => ['required', 'string'],
            'polo_id' => ['required', 'integer', 'exists:polos,id'],
            'graduacao_id' => ['required', 'integer', 'exists:graduacoes,id'],
            'mensalidade_valor' => ['required', 'numeric', 'min:0'],
            'mensalidade_estado' => ['required', 'in:Pago,Pendente,Isento'],
            'seguro_estado' => ['required', 'in:Ativo,Por Renovar,Pendente'],
            'apto_exame' => ['boolean'],
            'notas' => ['nullable', 'string'],
            'notas_administrativas' => ['nullable', 'string'],
            'criar_acesso_pass' => ['nullable', 'string', 'min:8'],
        ];

        if ($request->user()->role === 'diretor') {
            $rules['notas_tecnicas'] = ['nullable', 'string'];
        }

        $data = $request->validate($rules);

        if (empty($data['faturacao_diferente'])) {
            $data['faturacao_diferente'] = false;
            $data['faturacao_nome'] = null;
            $data['faturacao_nif'] = null;
            $data['faturacao_morada'] = null;
            $data['faturacao_codigo_postal'] = null;
            $data['faturacao_localidade'] = null;
        }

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
                'data_inicio_cobranca' => now()->startOfMonth()->toDateString(),
            ]);
        }

        return to_route('dashboard')->with(
            'success',
            "Praticante inscrito! Login: {$acesso['email']} (Pass: {$acesso['password']})"
        );
    }

    public function update(Request $request, Aluno $aluno)
    {
        if ($request->user()->role === 'treinador') {
            $data = $request->validate([
                'escalao' => ['sometimes', 'required', 'string'],
                'polo_id' => ['sometimes', 'required', 'integer', 'exists:polos,id'],
                'graduacao_id' => ['sometimes', 'required', 'integer', 'exists:graduacoes,id'],
                'apto_exame' => ['sometimes', 'boolean'],
                'notas' => ['sometimes', 'nullable', 'string'],
                'notas_tecnicas' => ['sometimes', 'nullable', 'string'],
            ]);

            $aluno->update($data);

            return back(303)->with('success', 'Avaliação técnica atualizada.');
        }

        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $rules = [
            'nome' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'genero' => ['sometimes', 'nullable', 'string', 'max:30'],
            'data_nascimento' => ['sometimes', 'nullable', 'date'],
            'num_identificacao' => ['sometimes', 'nullable', 'string', 'max:40'],
            'nif' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'telefone' => ['sometimes', 'required', 'string', 'min:9', 'max:30'],
            'encarregado' => ['sometimes', 'nullable', 'string', 'max:150'],
            'encarregado_parentesco' => ['sometimes', 'nullable', 'string', 'max:50'],
            'encarregado_email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'encarregado_telefone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'morada' => ['sometimes', 'nullable', 'string', 'max:255'],
            'codigo_postal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'localidade' => ['sometimes', 'nullable', 'string', 'max:100'],
            'faturacao_diferente' => ['sometimes', 'boolean'],
            'faturacao_nome' => ['sometimes', 'nullable', 'string', 'max:150'],
            'faturacao_nif' => ['sometimes', 'nullable', 'string', 'max:20'],
            'faturacao_morada' => ['sometimes', 'nullable', 'string', 'max:255'],
            'faturacao_codigo_postal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'faturacao_localidade' => ['sometimes', 'nullable', 'string', 'max:100'],
            'escalao' => ['sometimes', 'required', 'string'],
            'polo_id' => ['sometimes', 'required', 'integer', 'exists:polos,id'],
            'graduacao_id' => ['sometimes', 'required', 'integer', 'exists:graduacoes,id'],
            'mensalidade_valor' => ['sometimes', 'required', 'numeric', 'min:0'],
            'mensalidade_estado' => ['sometimes', 'required', 'in:Pago,Pendente,Isento'],
            'seguro_estado' => ['sometimes', 'required', 'in:Ativo,Por Renovar,Pendente'],
            'apto_exame' => ['sometimes', 'boolean'],
            'notas' => ['sometimes', 'nullable', 'string'],
            'notas_administrativas' => ['sometimes', 'nullable', 'string'],
            'criar_acesso_email' => ['sometimes', 'nullable', 'email', 'unique:users,email,' . ($aluno->user_id ?? 'NULL')],
            'criar_acesso_pass' => ['sometimes', 'nullable', 'string', 'min:8'],
        ];

        if ($request->user()->role === 'diretor') {
            $rules['notas_tecnicas'] = ['sometimes', 'nullable', 'string'];
        }

        $data = $request->validate($rules);

        if (array_key_exists('faturacao_diferente', $data) && empty($data['faturacao_diferente'])) {
            $data['faturacao_diferente'] = false;
            $data['faturacao_nome'] = null;
            $data['faturacao_nif'] = null;
            $data['faturacao_morada'] = null;
            $data['faturacao_codigo_postal'] = null;
            $data['faturacao_localidade'] = null;
        }

        if ($aluno->user) {
            $updateUser = [];
            if (!empty($data['nome'])) {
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

        if (!empty($data)) {
            $aluno->update($data);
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
            } elseif ($estadoSelecionado === 'Pendente') {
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
            'notas_administrativas' => $aluno->notas_administrativas ? $aluno->notas_administrativas . ' | ' . $notaSaida : $notaSaida,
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
            'notas_administrativas' => $aluno->notas_administrativas ? $aluno->notas_administrativas . ' | ' . $notaReingresso : $notaReingresso,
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
}