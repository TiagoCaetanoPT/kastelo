<?php

namespace App\Services;

use App\Models\Aluno;
use App\Models\Graduacao;
use App\Models\PagamentoMensal;
use App\Models\PedidoExperimental;
use App\Models\Polo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AlunoInscricaoService
{
    /**
     * Inscreve um novo praticante, cria automaticamente o utilizador associado
     * e regista a mensalidade inicial se o estado for 'Pago'.
     *
     * @return array{aluno: Aluno, email: string, password: string}
     */
    public function inscrever(array $data, ?int $registadoPorId = null): array
    {
        return DB::transaction(function () use ($data, $registadoPorId) {
            $data = $this->normalizarFaturacao($data);

            $emailPreferencial = $data['email'] ?? ($data['encarregado_email'] ?? null);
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
                    'registado_por' => $registadoPorId,
                ]);
            }

            return [
                'aluno' => $aluno,
                'email' => $acesso['email'],
                'password' => $acesso['password'],
            ];
        });
    }

    /**
     * Atualiza os dados completos do praticante, credenciais de acesso e estado mensal.
     */
    public function atualizarCompleto(Aluno $aluno, array $data, ?int $registadoPorId = null): Aluno
    {
        return DB::transaction(function () use ($aluno, $data, $registadoPorId) {
            $data = $this->normalizarFaturacao($data);

            if ($aluno->user) {
                $updateUser = ['name' => $data['nome']];
                if (!empty($data['criar_acesso_email'])) {
                    $updateUser['email'] = $data['criar_acesso_email'];
                }
                if (!empty($data['criar_acesso_pass'])) {
                    $updateUser['password'] = Hash::make($data['criar_acesso_pass']);
                }
                $aluno->user->update($updateUser);
            }

            $estadoSelecionado = $data['mensalidade_estado'];
            unset($data['mensalidade_estado'], $data['criar_acesso_email'], $data['criar_acesso_pass']);

            $data['isento_mensalidade'] = ($estadoSelecionado === 'Isento');
            $aluno->update($data);

            $mesAtual = now()->month;
            $anoAtual = now()->year;

            if ($estadoSelecionado === 'Pago') {
                PagamentoMensal::updateOrCreate(
                    ['aluno_id' => $aluno->id, 'ano' => $anoAtual, 'mes' => $mesAtual],
                    [
                        'valor' => $aluno->mensalidade_valor,
                        'estado' => 'Pago',
                        'pago_em' => now(),
                        'registado_por' => $registadoPorId,
                    ]
                );
            } else {
                PagamentoMensal::where('aluno_id', $aluno->id)
                    ->where('ano', $anoAtual)
                    ->where('mes', $mesAtual)
                    ->delete();
            }

            return $aluno->fresh();
        });
    }

    /**
     * Converte um pedido de aula experimental em praticante ativo com conta criada.
     *
     * @return array{aluno: Aluno, email: string, password: string}
     */
    public function converterPedido(PedidoExperimental $pedido): array
    {
        return DB::transaction(function () use ($pedido) {
            $acesso = $this->criarUtilizadorParaAluno($pedido->nome);

            $escalaoNormalizado = match (true) {
                str_contains($pedido->escalao ?? '', '4') || str_contains($pedido->escalao ?? '', 'Infantil') => 'Infantil (4-6)',
                str_contains($pedido->escalao ?? '', '7') || str_contains($pedido->escalao ?? '', 'Jovem') => 'Jovem (7-13)',
                str_contains($pedido->escalao ?? '', '14') || str_contains($pedido->escalao ?? '', 'Adulto') => 'Adultos (+14)',
                str_contains($pedido->escalao ?? '', 'Competi') => 'Competição',
                str_contains($pedido->escalao ?? '', 'Escola') || str_contains($pedido->escalao ?? '', 'ATL') => 'Escolas / ATL',
                default => 'Jovem (7-13)',
            };

            $aluno = Aluno::create([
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

            return [
                'aluno' => $aluno,
                'email' => $acesso['email'],
                'password' => $acesso['password'],
            ];
        });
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