<?php

namespace App\Http\Controllers;

use App\Models\WhatsappGrupo;
use App\Services\EvolutionService;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    public function sincronizar(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $gruposApi = EvolutionService::fetchAllGroups();
        $importados = 0;

        foreach ($gruposApi as $g) {
            $jid = $g['id'] ?? $g['jid'] ?? $g['remoteJid'] ?? null;
            $nome = $g['subject'] ?? $g['name'] ?? null;

            if ($jid && str_ends_with($jid, '@g.us')) {
                WhatsappGrupo::updateOrCreate(
                    ['jid' => $jid],
                    ['nome' => $nome ?: 'Grupo WhatsApp (' . substr($jid, 0, 10) . ')']
                );
                $importados++;
            }
        }

        if ($importados === 0) {
            return back(303)->with('error', 'Nenhum grupo encontrado. Verifique se a Evolution API está ativa, ligada por QR Code e com a API Key correta no .env.');
        }

        return back(303)->with('success', "{$importados} grupo(s) sincronizado(s) com o WhatsApp!");
    }

    public function toggle(Request $request, WhatsappGrupo $grupo)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $grupo->update(['ativo' => ! $grupo->ativo]);

        return back(303)->with('success', "Grupo {$grupo->nome} atualizado.");
    }

    public function listarParticipantes(Request $request, WhatsappGrupo $grupo)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $participantes = EvolutionService::fetchGroupParticipants($grupo->jid);

        return response()->json(['participantes' => $participantes]);
    }

    public function gerirParticipante(Request $request, WhatsappGrupo $grupo)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $validated = $request->validate([
            'action'   => ['required', 'in:add,remove'],
            'telefone' => ['required', 'string', 'min:9'],
        ]);

        $resultado = EvolutionService::updateGroupParticipants(
            $grupo->jid,
            $validated['action'],
            [$validated['telefone']]
        );

        if (! $resultado['success']) {
            return back(303)->with('error', $resultado['message'] ?? 'Não foi possível atualizar o participante.');
        }

        $acaoTexto = $validated['action'] === 'add' ? 'adicionado ao' : 'removido do';

        return back(303)->with('success', "Contacto {$acaoTexto} grupo {$grupo->nome}!");
    }

    public function enviarMensagem(Request $request, WhatsappGrupo $grupo)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $validated = $request->validate([
            'mensagem' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        EvolutionService::sendGroupText($grupo->jid, $validated['mensagem']);

        return back(303)->with('success', "Comunicado enviado para o grupo {$grupo->nome}!");
    }
}