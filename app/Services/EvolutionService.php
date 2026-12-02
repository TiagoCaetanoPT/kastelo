<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionService
{
    public static function sendText(string $numeroDestino, string $mensagem): bool
    {
        if (!filter_var(env('EVO_ATIVO', false), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $limpo = preg_replace('/[^0-9]/', '', $numeroDestino);
        if (strlen($limpo) === 9 && str_starts_with($limpo, '9')) {
            $limpo = '351' . $limpo;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['apikey' => env('EVO_API_KEY')])
                ->post(env('EVO_URL'), [
                    'number' => $limpo,
                    'text' => $mensagem,
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Erro Evolution API: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Lista todos os grupos onde a instância WhatsApp está inserida.
     */
    public static function fetchAllGroups(): array
    {
        if (env('EVOLUTION_MOCK', false)) {
            return [
                ['id' => '120363431143579816@g.us', 'subject' => 'teste Kastelo'],
                // ['id' => '120363000000002@g.us', 'subject' => 'Pais - Polo Maceira'],
                // ['id' => '120363000000003@g.us', 'subject' => 'Equipa Competição K\'astelo'],
            ];
        }

        $baseUrl = rtrim(env('EVOLUTION_API_URL', ''), '/');
        $instance = env('EVOLUTION_INSTANCE', '');
        $apiKey = env('EVOLUTION_API_KEY', '');

        if (!$baseUrl || !$instance || !$apiKey) {
            return [];
        }

        $response = \Illuminate\Support\Facades\Http::withHeaders(['apikey' => $apiKey])
            ->timeout(20)
            ->get("{$baseUrl}/group/fetchAllGroups/{$instance}", [
                'getParticipants' => 'false',
            ]);

        if (!$response->successful()) {
            \Illuminate\Support\Facades\Log::error('Erro Evolution fetchAllGroups', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return [];
        }

        $dados = $response->json();

        // Suporta tanto array direto como respostas embrulhadas em 'data' ou 'groups'
        if (isset($dados['data']) && is_array($dados['data'])) {
            return $dados['data'];
        }
        if (isset($dados['groups']) && is_array($dados['groups'])) {
            return $dados['groups'];
        }

        return is_array($dados) ? $dados : [];
    }

    /**
     * Obtém os detalhes e a lista de participantes (JIDs) de um grupo específico.
     */
    public static function fetchGroupParticipants(string $groupJid): array
    {
        if (env('EVOLUTION_MOCK', false)) {
            return [
                ['id' => '351917271029@s.whatsapp.net'],
                // ['id' => '351919876543@s.whatsapp.net'],
            ];
        }

        $baseUrl = rtrim((string) config('services.evolution.url', env('EVOLUTION_API_URL', '')), '/');
        $instance = (string) config('services.evolution.instance', env('EVOLUTION_INSTANCE', ''));
        $apiKey = (string) config('services.evolution.key', env('EVOLUTION_API_KEY', ''));

        if (!$baseUrl || !$instance || !$apiKey) {
            return [];
        }

        $response = \Illuminate\Support\Facades\Http::withHeaders(['apikey' => $apiKey])
            ->timeout(20)
            ->get("{$baseUrl}/group/participants/{$instance}", [
                'groupJid' => $groupJid,
            ]);

        if (!$response->successful()) {
            $response = \Illuminate\Support\Facades\Http::withHeaders(['apikey' => $apiKey])
                ->timeout(20)
                ->get("{$baseUrl}/group/findGroupInfos/{$instance}", [
                    'groupJid' => $groupJid,
                ]);
        }

        if (!$response->successful()) {
            \Illuminate\Support\Facades\Log::error('Evolution fetchGroupParticipants falhou', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return [];
        }

        $dados = $response->json();

        if (isset($dados['participants']) && is_array($dados['participants'])) {
            return $dados['participants'];
        }
        if (isset($dados['data']['participants']) && is_array($dados['data']['participants'])) {
            return $dados['data']['participants'];
        }

        return is_array($dados) ? $dados : [];
    }

    public static function updateGroupParticipants(string $groupJid, string $action, array $numeros): array
    {
        if (env('EVOLUTION_MOCK', false)) {
            return ['success' => true, 'data' => ['mock' => true]];
        }

        $baseUrl = rtrim((string) config('services.evolution.url', env('EVOLUTION_API_URL', '')), '/');
        $instance = (string) config('services.evolution.instance', env('EVOLUTION_INSTANCE', ''));
        $apiKey = (string) config('services.evolution.key', env('EVOLUTION_API_KEY', ''));

        $participantesFormatados = array_values(array_filter(array_map(function ($tel) {
            $limpo = preg_replace('/[^0-9]/', '', (string) $tel);
            if (! $limpo) return null;
            if (strlen($limpo) === 9 && str_starts_with($limpo, '9')) {
                $limpo = '351' . $limpo;
            }
            return $limpo;
        }, $numeros)));

        if (empty($participantesFormatados)) {
            return ['success' => false, 'message' => 'Número de telemóvel inválido.'];
        }

        $url = "{$baseUrl}/group/updateParticipant/{$instance}?groupJid=" . urlencode($groupJid);

        $response = \Illuminate\Support\Facades\Http::withHeaders(['apikey' => $apiKey])
            ->timeout(20)
            ->post($url, [
                'action'       => $action,
                'participants' => $participantesFormatados,
            ]);

        $body = $response->json();

        \Illuminate\Support\Facades\Log::info('Evolution updateParticipant resposta', [
            'status' => $response->status(),
            'body'   => $body ?? $response->body(),
        ]);

        if (! $response->successful()) {
            return [
                'success' => false,
                'message' => 'A Evolution API recusou o pedido (HTTP ' . $response->status() . ').',
            ];
        }

        // Verifica o status devolvido pelo próprio WhatsApp para o participante
        $primeiroItem = $body['updateParticipants'][0] ?? $body[0] ?? null;
        $statusWhatsapp = (string) ($primeiroItem['status'] ?? '200');

        if ($statusWhatsapp === '403') {
            return [
                'success' => false,
                'message' => 'Permissão negada: o número do Dojo tem de ser Administrador deste grupo WhatsApp.',
            ];
        }

        if ($statusWhatsapp === '408' || $statusWhatsapp === '409') {
            return [
                'success' => false,
                'message' => 'O contacto tem a privacidade do WhatsApp restrita e não permite ser adicionado automaticamente a grupos.',
            ];
        }

        if ($statusWhatsapp !== '200' && $statusWhatsapp !== '201') {
            return [
                'success' => false,
                'message' => "O WhatsApp não concluiu a operação (código {$statusWhatsapp}). Verifique se o número tem WhatsApp ativo.",
            ];
        }

        return [
            'success' => true,
            'data'    => $body,
        ];
    }

    /**
     * Envia uma mensagem de texto para um grupo WhatsApp (JID).
     */
    public static function sendGroupText(string $groupJid, string $text): bool
    {
        return self::sendText($groupJid, $text);
    }
}