<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PerfilController extends Controller
{
    public function updateMeuPerfil(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'aluno') {
            $validatedStaff = $request->validate([
                'name'  => ['required', 'string', 'min:2', 'max:150'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            ]);

            $user->update($validatedStaff);

            return to_route('dashboard')->with('success', 'Os seus dados pessoais foram atualizados com sucesso.');
        }

        $validated = $request->validate([
            'foto'                    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remover_foto'            => ['nullable', 'boolean'],
            'email'                   => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'telefone'                => ['required', 'string', 'min:9', 'max:30'],
            'morada'                  => ['required', 'string', 'max:255'],
            'codigo_postal'           => ['nullable', 'string', 'max:20'],
            'localidade'              => ['required', 'string', 'max:100'],
            'faturacao_diferente'     => ['boolean'],
            'faturacao_nome'          => ['nullable', 'string', 'max:150'],
            'faturacao_nif'           => ['nullable', 'string', 'max:20'],
            'faturacao_morada'        => ['nullable', 'string', 'max:255'],
            'faturacao_codigo_postal' => ['nullable', 'string', 'max:20'],
            'faturacao_localidade'    => ['nullable', 'string', 'max:100'],
        ]);

        $user->update(['email' => $validated['email']]);

        if ($user->aluno) {
            $aluno = $user->aluno;

            if ($request->boolean('remover_foto') && $aluno->foto_path) {
                Storage::disk('public')->delete($aluno->foto_path);
                $validated['foto_path'] = null;
            }

            if ($request->hasFile('foto')) {
                if ($aluno->foto_path) {
                    Storage::disk('public')->delete($aluno->foto_path);
                }
                $validated['foto_path'] = $request->file('foto')->store('alunos/fotos', 'public');
            }

            unset($validated['foto'], $validated['remover_foto']);

            if (empty($validated['faturacao_diferente'])) {
                $validated['faturacao_diferente'] = false;
                $validated['faturacao_nome'] = null;
                $validated['faturacao_nif'] = null;
                $validated['faturacao_morada'] = null;
                $validated['faturacao_codigo_postal'] = null;
                $validated['faturacao_localidade'] = null;
            }

            $aluno->update($validated);
        }

        return to_route('dashboard')->with('success', 'Os seus dados e fotografia foram atualizados!');
    }

    public function updateMinhaPassword(Request $request)
    {
        $request->validate([
            'current_password'      => ['required', 'string'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'current_password.required' => 'Introduza a palavra-passe atual.',
            'password.required'         => 'Introduza a nova palavra-passe.',
            'password.min'              => 'A nova palavra-passe deve ter pelo menos 8 caracteres.',
            'password.confirmed'        => 'A confirmação da nova palavra-passe não coincide.',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'A palavra-passe atual está incorreta.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
        ])->save();

        return to_route('dashboard')->with('success', 'Palavra-passe alterada com sucesso!');
    }
}