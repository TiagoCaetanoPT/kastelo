<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use App\Models\Evento;
use Illuminate\Http\Request;

class EventoController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);

        $dados = $request->validate([
            'titulo' => 'required|string|max:180',
            'tipo' => 'required|in:Competição,Estágio,Exame,Torneio Interno',
            'data_inicio' => 'required|date',
            'data_fim' => 'nullable|date|after_or_equal:data_inicio',
            'hora_concentracao' => 'nullable|string|max:10',
            'local' => 'required|string|max:180',
            'data_limite_resposta' => 'nullable|date',
            'valor_inscricao' => 'nullable|numeric|min:0',
            'descricao' => 'nullable|string',
        ]);

        Evento::create($dados);

        return redirect()->route('dashboard', [], 303)->with('success', 'Evento criado com sucesso!');
    }

    public function update(Request $request, Evento $evento)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);

        $dados = $request->validate([
            'titulo' => 'sometimes|required|string|max:180',
            'tipo' => 'sometimes|required|in:Competição,Estágio,Exame,Torneio Interno',
            'data_inicio' => 'sometimes|required|date',
            'data_fim' => 'nullable|date',
            'hora_concentracao' => 'nullable|string|max:10',
            'local' => 'sometimes|required|string|max:180',
            'data_limite_resposta' => 'nullable|date',
            'valor_inscricao' => 'nullable|numeric|min:0',
            'descricao' => 'nullable|string',
            'estado' => 'sometimes|required|in:Aberto,Fechado,Concluído',
        ]);

        $evento->update($dados);

        return redirect()->route('dashboard', [], 303)->with('success', 'Evento atualizado!');
    }

    public function destroy(Request $request, Evento $evento)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);
        $evento->delete();

        return redirect()->route('dashboard', [], 303)->with('success', 'Evento arquivado.');
    }

    public function convocarAlunos(Request $request, Evento $evento)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);

        $dados = $request->validate([
            'aluno_ids' => 'required|array|min:1',
            'aluno_ids.*' => 'exists:alunos,id',
            'provas_padrao' => 'nullable|array',
        ]);

        foreach ($dados['aluno_ids'] as $alunoId) {
            Convocatoria::firstOrCreate(
                ['evento_id' => $evento->id, 'aluno_id' => $alunoId],
                [
                    'estado' => 'Pendente',
                    'provas' => $dados['provas_padrao'] ?? ($evento->tipo === 'Competição' ? ['Kata', 'Kumite'] : []),
                ]
            );
        }

        return redirect()->route('dashboard', [], 303)->with('success', 'Convocatórias enviadas para o portal dos atletas!');
    }

    public function atualizarConvocatoria(Request $request, Convocatoria $convocatoria)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);

        $dados = $request->validate([
            'estado' => 'sometimes|in:Pendente,Confirmado,Recusado',
            'provas' => 'nullable|array',
            'peso_atual' => 'nullable|numeric|min:10|max:200',
            'categoria_peso' => 'nullable|string|max:50',
            'taxa_paga' => 'sometimes|boolean',
            'resultado_obtido' => 'nullable|string|max:100',
        ]);

        $convocatoria->update($dados);

        return redirect()->route('dashboard', [], 303)->with('success', 'Inscrição atualizada.');
    }

    public function removerConvocatoria(Request $request, Convocatoria $convocatoria)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador']), 403);
        $convocatoria->delete();

        return redirect()->route('dashboard', [], 303)->with('success', 'Atleta removido da convocatória.');
    }

    public function responderAtleta(Request $request, Convocatoria $convocatoria)
    {
        $user = $request->user();
        abort_unless($convocatoria->aluno && $convocatoria->aluno->user_id === $user->id, 403);
        abort_if($convocatoria->evento->estado !== 'Aberto', 403, 'As inscrições para este evento já encerraram.');

        $dados = $request->validate([
            'estado' => 'required|in:Confirmado,Recusado',
            'provas' => 'nullable|array',
            'peso_atual' => 'nullable|numeric|min:10|max:200',
            'observacoes_atleta' => 'nullable|string|max:255',
        ]);

        $convocatoria->update([
            'estado' => $dados['estado'],
            'provas' => $dados['estado'] === 'Confirmado' ? ($dados['provas'] ?? $convocatoria->provas) : [],
            'peso_atual' => $dados['peso_atual'] ?? $convocatoria->peso_atual,
            'observacoes_atleta' => $dados['observacoes_atleta'] ?? null,
            'respondido_em' => now(),
        ]);

        return redirect()->route('dashboard', [], 303)->with('success', $dados['estado'] === 'Confirmado'
            ? 'Participação confirmada com sucesso!'
            : 'Resposta registada.');
    }

    public function exportarFnkp(Request $request, Evento $evento)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'treinador', 'administrativo']), 403);

        $confirmados = $evento->convocatorias()
            ->with(['aluno.graduacaoRelacao', 'aluno.poloRelacao'])
            ->where('estado', 'Confirmado')
            ->get();

        $nomeFicheiro = 'Inscricoes_FNKP_' . str($evento->titulo)->slug('_') . '.csv';

        return response()->streamDownload(function () use ($confirmados) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'Nome Completo',
                'Data Nascimento',
                'Género',
                'Licença FNK-P',
                'NIF',
                'Polo',
                'Graduação',
                'Escalão FNK-P 26/27',
                'Provas',
                'Peso (kg)',
                'Categoria Peso',
                'Seguro FNK-P',
                'Taxa Paga',
            ], ';');

            foreach ($confirmados as $c) {
                $a = $c->aluno;
                fputcsv($out, [
                    $a->nome,
                    $a->data_nascimento ? $a->data_nascimento->format('d/m/Y') : '',
                    $a->genero ?? '',
                    $a->licenca_fnkp ?? 'Sem licença',
                    $a->nif ?? '',
                    $a->polo,
                    $a->graduacao,
                    $a->escalao_fnkp,
                    is_array($c->provas) ? implode(' + ', $c->provas) : '',
                    $c->peso_atual ? number_format((float) $c->peso_atual, 1, ',', '') : '',
                    $c->categoria_peso ?? '',
                    $a->seguro_estado,
                    $c->taxa_paga ? 'Sim' : 'Não',
                ], ';');
            }

            fclose($out);
        }, $nomeFicheiro, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}