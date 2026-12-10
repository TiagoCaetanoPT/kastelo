<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoExperimentalRequest;
use App\Models\PedidoExperimental;
use App\Models\Polo;
use App\Services\EvolutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class PublicoController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Home', [
            'polos' => Polo::where('ativo', true)
                ->orderBy('ordem')
                ->orderBy('nome')
                ->get(),
        ]);
    }

    public function storeAulaExperimental(StorePedidoExperimentalRequest $request): JsonResponse
    {
        // Bloqueio silencioso de bots (honeypot)
        if ($request->filled('website')) {
            return response()->json([
                'success' => true,
                'message' => 'Pedido registado.',
            ]);
        }

        $validated = $request->validated();

        $poloNome = !empty($validated['polo_id'])
            ? (Polo::find($validated['polo_id'])?->nome ?? 'Leiria')
            : 'Indiferente / Aconselhamento';

        $pedido = PedidoExperimental::create([
            'nome' => $validated['name'],
            'escalao' => $validated['ageGroup'],
            'telefone' => $validated['phone'],
            'polo_id' => $validated['polo_id'] ?? null,
            'polo' => $poloNome,
            'mensagem' => $validated['message'] ?? null,
            'estado' => 'Novo',
            'ip_origem' => $request->ip(),
        ]);

        $this->notificarTreinadorWhatsapp($validated, $poloNome);

        return response()->json([
            'success' => true,
            'message' => 'Pedido de aula experimental registado com sucesso!',
            'id' => $pedido->id,
        ]);
    }

    private function notificarTreinadorWhatsapp(array $dados, string $poloNome): void
    {
        try {
            $telLimpo = preg_replace('/[^0-9]/', '', $dados['phone']);
            $telWa = (strlen($telLimpo) === 9 && str_starts_with($telLimpo, '9'))
                ? '351' . $telLimpo
                : $telLimpo;

            $texto = "🥋 *NOVO PEDIDO DE AULA EXPERIMENTAL*\n\n"
                . "*Praticante:* {$dados['name']}\n"
                . "*Escalão:* {$dados['ageGroup']}\n"
                . "*Polo:* {$poloNome}\n"
                . "*Telemóvel:* {$dados['phone']}\n"
                . (!empty($dados['message']) ? "*Nota:* {$dados['message']}\n" : '')
                . "\n👉 *Responder ao cliente:* https://wa.me/{$telWa}";

            $numeroTreinador = (string) env('TREINADOR_WHATSAPP', '351917271029');
            EvolutionService::sendText($numeroTreinador, $texto);
        } catch (\Throwable $e) {
            Log::error('Falha ao enviar WhatsApp de aula experimental: ' . $e->getMessage());
        }
    }

    public function scoreboard()
    {
        return \Inertia\Inertia::render('Scoreboard');
    }

    public function linksUteis()
    {
        return \Inertia\Inertia::render('LinksUteis');
    }

    public function cronometro()
    {
        return \Inertia\Inertia::render('CronometroDojo');
    }

    public function sorteador()
    {
        return \Inertia\Inertia::render('SorteadorChaves');
    }

    public function escaloes()
{
    return \Inertia\Inertia::render('EscaloesCompetitivos');
}
}