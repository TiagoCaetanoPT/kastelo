<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlanoTreinoRequest;
use App\Http\Requests\StorePresencaRequest;
use App\Models\PlanoTreino;
use App\Models\Polo;
use App\Models\Presenca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreinoController extends Controller
{
    public function savePresencas(StorePresencaRequest $request)
    {
        $validated = $request->validated();
        $polosPorNome = Polo::pluck('id', 'nome');
        $planoId = $validated['plano_treino_id'] ?? null;

        DB::transaction(function () use ($validated, $polosPorNome, $planoId) {
            foreach ($validated['registos'] as $reg) {
                $poloId = $reg['polo_id']
                    ?? ($reg['polo'] ? ($polosPorNome[$reg['polo']] ?? null) : null);

                if (! $poloId) {
                    continue;
                }

                Presenca::updateOrCreate(
                    [
                        'aluno_id'    => $reg['aluno_id'],
                        'data_treino' => $validated['data_treino'],
                    ],
                    [
                        'polo_id'         => $poloId,
                        'plano_treino_id' => $planoId,
                        'estado'          => $reg['estado'],
                    ]
                );
            }
        });

        return back(303)->with('success', 'Folha de chamada gravada!');
    }

    public function storePlano(StorePlanoTreinoRequest $request)
    {
        $data = $request->validated();

        if (! empty($data['blocos'])) {
            $data['conteudo'] = collect($data['blocos'])->map(function ($b, $idx) {
                $num = $idx + 1;
                $int = ! empty($b['intensidade']) ? " [{$b['intensidade']}]" : '';

                return "{$num}. {$b['fase']} ({$b['duracao']} min){$int}:\n{$b['descricao']}";
            })->implode("\n\n");
        } elseif (empty(trim((string) ($data['conteudo'] ?? '')))) {
            return back()->withErrors([
                'conteudo' => 'Adicione pelo menos um bloco de treino ou preencha a estrutura da sessão.',
            ]);
        }

        $data['intensidade'] = $data['intensidade'] ?? 'Moderada';
        $campos = collect($data)->except('id')->toArray();

        if (! empty($data['id'])) {
            PlanoTreino::findOrFail($data['id'])->update($campos);
            $msg = 'Plano técnico atualizado!';
        } else {
            PlanoTreino::create($campos);
            $msg = 'Plano técnico guardado!';
        }

        return back(303)->with('success', $msg);
    }

    public function duplicarPlano(Request $request, PlanoTreino $plano)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);

        $copia = $plano->replicate();
        $copia->titulo = "{$plano->titulo} (Cópia)";
        $copia->save();

        return back(303)->with('success', 'Plano técnico duplicado! Já podes editá-lo.');
    }

    public function destroyPlano(Request $request, PlanoTreino $plano)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);

        $plano->delete();

        return back(303)->with('success', 'Plano técnico removido.');
    }
}