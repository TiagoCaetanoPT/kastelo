<?php

namespace App\Http\Controllers;

use App\Models\PlanoTreino;
use App\Models\Presenca;
use App\Models\SessaoTreino;
use App\Models\Polo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreinoController extends Controller
{
    public function savePresencas(Request $request)
{
    abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);

    $validated = $request->validate([
        'data_treino'         => ['required', 'date', 'before_or_equal:today'],
        'plano_treino_id'     => ['nullable', 'integer', 'exists:plano_treinos,id'],
        'registos'            => ['required', 'array', 'min:1'],
        'registos.*.aluno_id' => ['required', 'integer', 'exists:alunos,id'],
        'registos.*.polo_id'  => ['nullable', 'integer', 'exists:polos,id'],
        'registos.*.polo'     => ['nullable', 'string'],
        'registos.*.estado'   => ['required', 'in:Presente,Falta,Justificada'],
    ], [
        'data_treino.before_or_equal' => 'Não é possível registar presenças em datas futuras.',
    ]);

    $polosPorNome = Polo::pluck('id', 'nome');
    $planoId = !empty($validated['plano_treino_id']) ? (int) $validated['plano_treino_id'] : null;

    DB::transaction(function () use ($validated, $polosPorNome, $planoId) {
        foreach ($validated['registos'] as $reg) {
            $poloId = $reg['polo_id']
                ?? (!empty($reg['polo']) ? ($polosPorNome[$reg['polo']] ?? null) : null);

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

    return back()->with('success', 'Folha de chamada e plano técnico gravados!');
}

    public function updateSessao(Request $request, SessaoTreino $sessao)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);

        $validated = $request->validate([
            'plano_treino_id' => ['nullable', 'integer', 'exists:plano_treinos,id'],
            'hora_inicio' => ['nullable', 'date_format:H:i'],
            'duracao_min' => ['required', 'integer', 'min:10', 'max:240'],
            'estado' => ['required', 'in:planeada,concluida,cancelada'],
            'observacoes_pos_treino' => ['nullable', 'string'],
        ]);

        $sessao->update($validated);

        return back(303)->with('success', 'Sessão de treino atualizada!');
    }

    public function storePlano(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);

        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:plano_treinos,id'],
            'titulo' => ['required', 'string', 'min:3', 'max:180'],
            'escalao' => ['required', 'string', 'max:80'],
            'nivel_graduacao' => ['nullable', 'string', 'max:100'],
            'duracao_min' => ['required', 'integer', 'min:10', 'max:240'],
            'intensidade' => ['nullable', 'string', 'max:40'],
            'foco' => ['required', 'string', 'max:60'],
            'objetivo_principal' => ['nullable', 'string', 'max:255'],
            'material_necessario' => ['nullable', 'string', 'max:255'],
            'conteudo' => ['nullable', 'string', 'required_without:blocos'],
            'blocos' => ['nullable', 'array', 'required_without:conteudo'],
            'blocos.*.fase' => ['required_with:blocos', 'string', 'max:120'],
            'blocos.*.duracao' => ['required_with:blocos', 'integer', 'min:1', 'max:180'],
            'blocos.*.intensidade' => ['nullable', 'string', 'max:40'],
            'blocos.*.descricao' => ['required_with:blocos', 'string'],
            'adaptacoes' => ['nullable', 'string'],
        ]);

        // Preenche conteudo automaticamente a partir dos blocos caso a coluna NOT NULL exista na BD
        if (!empty($data['blocos']) && empty($data['conteudo'])) {
            $data['conteudo'] = collect($data['blocos'])
                ->map(fn($b, $i) => ($i + 1) . ". {$b['fase']} ({$b['duracao']} min): {$b['descricao']}")
                ->implode("\n");
        }

        if (!empty($data['id'])) {
            $plano = PlanoTreino::findOrFail($data['id']);
            $plano->update($data);
            $msg = 'Plano técnico atualizado!';
        } else {
            PlanoTreino::create($data);
            $msg = 'Plano técnico guardado!';
        }

        return back()->with('success', $msg);
    }

    public function duplicarPlano(Request $request, PlanoTreino $plano)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);

        $copia = $plano->replicate();
        $copia->titulo = $plano->titulo . ' (Cópia)';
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