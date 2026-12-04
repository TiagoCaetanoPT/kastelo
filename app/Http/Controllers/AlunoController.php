<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAlunoRequest;
use App\Http\Requests\UpdateAlunoRequest;
use App\Models\Aluno;
use App\Models\PedidoExperimental;
use App\Services\AlunoInscricaoService;
use App\Services\EvolutionService;
use Illuminate\Http\Request;

class AlunoController extends Controller
{
    public function __construct(
        private readonly AlunoInscricaoService $inscricaoService
    ) {
    }

    public function store(StoreAlunoRequest $request)
    {
        $resultado = $this->inscricaoService->inscrever(
            $request->validated(),
            $request->user()?->id
        );

        return to_route('dashboard')->with(
            'success',
            "Praticante inscrito! Login: {$resultado['email']} (Pass: {$resultado['password']})"
        );
    }

    public function update(Request $request, Aluno $aluno)
    {
        $isParcial = count($request->except(['_method', '_token'])) <= 3;
        $req = $isParcial ? ['sometimes', 'required'] : ['required'];
        $opt = ['sometimes', 'nullable'];

        if ($request->user()->role === 'treinador') {
            $data = $request->validate([
                'escalao' => [...$req, 'string', 'max:80'],
                'polo_id' => [...$req, 'integer', 'exists:polos,id'],
                'graduacao_id' => [...$req, 'integer', 'exists:graduacoes,id'],
                'apto_exame' => ['sometimes', 'boolean'],
                'notas' => [...$opt, 'string'],
                'notas_tecnicas' => [...$opt, 'string'],
            ]);

            $aluno->update($data);

            return back(303)->with('success', 'Avaliação técnica atualizada.');
        }

        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $rules = [
            'nome' => [...$req, 'string', 'min:2', 'max:150'],
            'genero' => [...$req, 'string', 'max:30'],
            'data_nascimento' => [...$req, 'date'],
            'num_identificacao' => [...$opt, 'string', 'max:40'],
            'nif' => [...$opt, 'string', 'max:20'],
            'email' => [...$opt, 'email', 'max:150'],
            'telefone' => [...$req, 'string', 'min:9', 'max:30'],
            'encarregado' => [...$opt, 'string', 'max:150'],
            'encarregado_parentesco' => [...$opt, 'string', 'max:50'],
            'encarregado_email' => [...$opt, 'email', 'max:150'],
            'encarregado_telefone' => [...$opt, 'string', 'max:30'],
            'morada' => [...$req, 'string', 'max:255'],
            'codigo_postal' => [...$opt, 'string', 'max:20'],
            'localidade' => [...$req, 'string', 'max:100'],
            'faturacao_diferente' => ['sometimes', 'boolean'],
            'faturacao_nome' => [...$opt, 'string', 'max:150'],
            'faturacao_nif' => [...$opt, 'string', 'max:20'],
            'faturacao_morada' => [...$opt, 'string', 'max:255'],
            'faturacao_codigo_postal' => [...$opt, 'string', 'max:20'],
            'faturacao_localidade' => [...$opt, 'string', 'max:100'],
            'escalao' => [...$req, 'string', 'max:80'],
            'polo_id' => [...$req, 'integer', 'exists:polos,id'],
            'graduacao_id' => [...$req, 'integer', 'exists:graduacoes,id'],
            'mensalidade_valor' => [...$req, 'numeric', 'min:0'],
            'seguro_estado' => [...$req, 'in:Ativo,Por Renovar,Pendente'],
            'apto_exame' => ['sometimes', 'boolean'],
            'notas' => [...$opt, 'string'],
            'notas_administrativas' => [...$opt, 'string'],
        ];

        if ($request->user()->role === 'diretor') {
            $rules['notas_tecnicas'] = [...$opt, 'string'];
        }

        $data = $request->validate($rules);
        $aluno->update($data);

        return back(303)->with('success', 'Ficha do atleta atualizada.');
    }

    public function destroy(Request $request, Aluno $aluno)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $notaSaida = 'Inativo desde ' . now()->format('d/m/Y');
        $aluno->update([
            'ativo' => false,
            'notas_administrativas' => $aluno->notas_administrativas
                ? "{$aluno->notas_administrativas} | {$notaSaida}"
                : $notaSaida,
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
            'notas_administrativas' => $aluno->notas_administrativas
                ? "{$aluno->notas_administrativas} | {$notaReingresso}"
                : $notaReingresso,
            'data_inicio_cobranca' => now()->startOfMonth()->toDateString(),
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', "{$aluno->nome} voltou a ser inscrito como praticante ativo!");
    }

    public function converterPedido(Request $request, PedidoExperimental $pedido)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $resultado = $this->inscricaoService->converterPedido($pedido);

        return to_route('dashboard')->with(
            'success',
            "{$pedido->nome} inscrito! Login: {$resultado['email']} (Pass: {$resultado['password']})"
        );
    }

    public function arquivarPedido(Request $request, PedidoExperimental $pedido)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $pedido->update(['estado' => 'Arquivado']);

        return back()->with('success', 'Pedido arquivado.');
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