<?php

namespace App\Http\Controllers;

use App\Models\Graduacao;
use Illuminate\Http\Request;

class GraduacaoController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        Graduacao::create($this->validateGraduacao($request));

        return back(303)->with('success', 'Graduação adicionada com sucesso!');
    }

    public function update(Request $request, Graduacao $graduacao)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $graduacao->update($this->validateGraduacao($request, $graduacao->id));

        return back(303)->with('success', 'Graduação atualizada em todo o sistema!');
    }

    public function destroy(Request $request, Graduacao $graduacao)
    {
        abort_unless($request->user()->role === 'diretor', 403);

        if ($graduacao->alunos()->exists()) {
            return back(303)->with('error', 'Existem praticantes com esta graduação. Desative-a em vez de eliminar.');
        }

        $graduacao->delete();

        return back(303)->with('success', 'Graduação removida.');
    }

    private function validateGraduacao(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nome'    => ['required', 'string', 'max:100', 'unique:graduacoes,nome,' . ($ignoreId ?? 'NULL')],
            'nivel'   => ['nullable', 'string', 'max:40'],
            'cor_hex' => ['required', 'string', 'max:20'],
            'ordem'   => ['required', 'integer', 'min:1'],
            'ativo'   => ['boolean'],
        ]);
    }
}