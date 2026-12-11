<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\PagamentoOnline;
use App\Services\Payments\PagamentoOnlineService;
use Illuminate\Http\Request;

class PagamentoOnlineController extends Controller
{
    public function __construct(private readonly PagamentoOnlineService $service) {}

    public function store(Request $request, PagamentoOnlineService $service)
    {
        $validated = $request->validate([
            'metodo' => ['required', 'in:multibanco,mbway'],
            'telemovel' => ['nullable', 'string', 'max:30'],
            'aluno_id' => ['nullable', 'integer', 'exists:alunos,id'],
        ]);

        $user = $request->user();

        // Se for staff, pode indicar aluno_id; se for aluno, usa sempre a própria ficha
        if (in_array($user->role, ['diretor', 'administrativo']) && !empty($validated['aluno_id'])) {
            $aluno = Aluno::findOrFail($validated['aluno_id']);
        } else {
            $aluno = Aluno::where('user_id', $user->id)->firstOrFail();
        }

        if ($validated['metodo'] === 'mbway' && empty($validated['telemovel']) && empty($aluno->telefone)) {
            return back(303)->withErrors(['telemovel' => 'Indique o número de telemóvel para o pedido MB WAY.']);
        }

        try {
            $pagamento = $service->criarPedido($aluno, $validated['metodo'], [
                'telemovel' => $validated['telemovel'] ?? $aluno->telefone,
            ]);
        } catch (\Throwable $e) {
            return back(303)->with('error', $e->getMessage());
        }

        return back(303)->with('success', "Pedido de pagamento ({$pagamento->order_id}) gerado com sucesso.");
    }

    public function simularConfirmacao(Request $request, PagamentoOnline $pagamentoOnline)
    {
        abort_unless(config('pagamentos.permitir_simulacao'), 403, 'A simulação de pagamentos está desativada.');

        $user = $request->user();
        $autorizado = in_array($user->role, ['diretor', 'administrativo'])
            || ($pagamentoOnline->aluno && (int) $pagamentoOnline->aluno->user_id === (int) $user->id);

        abort_unless($autorizado, 403);

        $this->service->confirmarPagamento($pagamentoOnline, [
            'simulado_por_user_id' => $user->id,
            'simulado_em' => now()->toIso8601String(),
        ], $user->id);

        return back(303)->with('success', "Pagamento {$pagamentoOnline->order_id} confirmado em modo de simulação!");
    }

    public function webhook(Request $request, string $gateway)
    {
        // Ponto de entrada preparado para callbacks automáticos do IFTHENPAY ou EUPAGO
        $orderId = $request->input('order_id')
            ?? $request->input('pedido')
            ?? $request->input('identifier')
            ?? $request->input('referencia');

        if (!$orderId) {
            return response()->json(['ok' => false, 'message' => 'Identificador do pedido em falta.'], 422);
        }

        $pagamento = PagamentoOnline::where('gateway', $gateway)
            ->where(function ($q) use ($orderId) {
                $q->where('order_id', $orderId)->orWhere('referencia', $orderId);
            })
            ->first();

        if (!$pagamento) {
            return response()->json(['ok' => false, 'message' => 'Pedido não encontrado.'], 404);
        }

        $this->service->confirmarPagamento($pagamento, $request->all());

        return response()->json(['ok' => true]);
    }
}