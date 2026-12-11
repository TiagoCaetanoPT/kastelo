<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Parceria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ParceriaController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'codigo' => ['nullable', 'string', 'max:50'],
            'desconto_percentagem' => ['required', 'numeric', 'min:0', 'max:100'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        Parceria::create([
            'nome' => $validated['nome'],
            'codigo' => $validated['codigo'] ?? null,
            'desconto_percentagem' => round((float) $validated['desconto_percentagem'], 2),
            'observacoes' => $validated['observacoes'] ?? null,
            'ativo' => $validated['ativo'] ?? true,
        ]);

        return redirect()->route('dashboard', [], 303)
            ->with('success', "Instituição parceira '{$validated['nome']}' registada com sucesso!");
    }

    public function update(Request $request, Parceria $parceria)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'codigo' => ['nullable', 'string', 'max:50'],
            'desconto_percentagem' => ['required', 'numeric', 'min:0', 'max:100'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $novoDesconto = round((float) $validated['desconto_percentagem'], 2);
        $ativo = array_key_exists('ativo', $validated) ? (bool) $validated['ativo'] : $parceria->ativo;

        $parceria->update([
            'nome' => $validated['nome'],
            'codigo' => $validated['codigo'] ?? null,
            'desconto_percentagem' => $novoDesconto,
            'observacoes' => $validated['observacoes'] ?? null,
            'ativo' => $ativo,
        ]);

        if (Schema::hasColumn('alunos', 'parceria_id') && Schema::hasColumn('alunos', 'desconto_parceria_percentagem')) {
            Aluno::where('parceria_id', $parceria->id)->update([
                'desconto_parceria_percentagem' => $ativo ? $novoDesconto : 0,
            ]);
        }

        return redirect()->route('dashboard', [], 303)
            ->with('success', "Parceria '{$parceria->nome}' atualizada ({$novoDesconto}%).");
    }

    public function destroy(Request $request, Parceria $parceria)
    {
        abort_unless(in_array($request->user()->role, ['diretor', 'administrativo']), 403);

        $nome = $parceria->nome;
        $parceria->delete();

        return redirect()->route('dashboard', [], 303)
            ->with('success', "Parceria '{$nome}' removida.");
    }
}