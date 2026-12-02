<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\PedidoExperimental;
use App\Models\Polo;
use App\Models\WhatsappGrupo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PoloController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $validated = $this->validatePolo($request);
        Polo::create($validated);

        return back(303)->with('success', 'Local de treino adicionado com sucesso!');
    }

    public function update(Request $request, Polo $polo)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);
        $polo->update($this->validatePolo($request, $polo->id));

        return back(303)->with('success', 'Local de treino atualizado em todo o sistema!');
    }

    public function destroy(Request $request, Polo $polo)
    {
        abort_unless($request->user()->role === 'diretor', 403);

        if ($polo->alunos()->exists()) {
            return back(303)->with('error', 'Existem praticantes associados a este local. Desative-o em vez de eliminar.');
        }

        $polo->delete();
        return back(303)->with('success', 'Local de treino removido.');
    }

    private function validatePolo(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:120', 'unique:polos,nome,' . ($ignoreId ?? 'NULL')],
            'morada' => ['nullable', 'string', 'max:255'],
            'codigo_postal' => ['nullable', 'string', 'max:20'],
            'localidade' => ['nullable', 'string', 'max:100'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'horario_resumo' => ['nullable', 'string', 'max:255'],
            'ativo' => ['boolean'],
            'ordem' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}