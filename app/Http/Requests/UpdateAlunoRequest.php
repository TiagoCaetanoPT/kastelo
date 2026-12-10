<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAlunoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'administrativo', 'treinador']);
    }

    public function rules(): array
    {
        $role = $this->user()?->role;
        $aluno = $this->route('aluno');

        // Se vierem 3 ou menos campos (ex: duplo clique na Ficha 360º ou checkbox Apto Exame),
        // trata como atualização parcial sem exigir os restantes campos da ficha.
        $isParcial = count($this->except(['_method', '_token', 'foto', 'remover_foto'])) <= 3
            && ! $this->hasFile('foto')
            && ! $this->boolean('remover_foto');

        $req = $isParcial ? ['sometimes', 'required'] : ['required'];
        $opt = ['sometimes', 'nullable'];

        if ($role === 'treinador') {
            return [
                'foto'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
                'remover_foto'   => ['nullable', 'boolean'],
                'escalao'        => [...$req, 'string', 'max:80'],
                'polo_id'        => [...$req, 'integer', 'exists:polos,id'],
                'graduacao_id'   => [...$req, 'integer', 'exists:graduacoes,id'],
                'apto_exame'     => ['sometimes', 'boolean'],
                'notas'          => [...$opt, 'string'],
                'notas_tecnicas' => [...$opt, 'string'],
            ];
        }

        $rules = [
            'foto'                    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remover_foto'            => ['nullable', 'boolean'],
            'nome'                    => [...$req, 'string', 'min:2', 'max:150'],
            'genero'                  => [...$opt, 'string', 'max:30'],
            'data_nascimento'         => [...$opt, 'date'],
            'num_identificacao'       => [...$opt, 'string', 'max:40'],
            'nif'                     => [...$opt, 'string', 'max:20'],
            'email'                   => [...$opt, 'email', 'max:150'],
            'telefone'                => [...$req, 'string', 'min:9', 'max:30'],
            'encarregado'             => [...$opt, 'string', 'max:150'],
            'encarregado_parentesco'  => [...$opt, 'string', 'max:50'],
            'encarregado_email'       => [...$opt, 'email', 'max:150'],
            'encarregado_telefone'    => [...$opt, 'string', 'max:30'],
            'morada'                  => [...$opt, 'string', 'max:255'],
            'codigo_postal'           => [...$opt, 'string', 'max:20'],
            'localidade'              => [...$opt, 'string', 'max:100'],
            'faturacao_diferente'     => ['sometimes', 'boolean'],
            'faturacao_nome'          => [...$opt, 'string', 'max:150'],
            'faturacao_nif'           => [...$opt, 'string', 'max:20'],
            'faturacao_morada'        => [...$opt, 'string', 'max:255'],
            'faturacao_codigo_postal' => [...$opt, 'string', 'max:20'],
            'faturacao_localidade'    => [...$opt, 'string', 'max:100'],
            'escalao'                 => [...$req, 'string', 'max:80'],
            'polo_id'                 => [...$req, 'integer', 'exists:polos,id'],
            'graduacao_id'            => [...$req, 'integer', 'exists:graduacoes,id'],
            'mensalidade_valor'       => [...$req, 'numeric', 'min:0'],
            'mensalidade_estado'      => [...$req, 'in:Pago,Pendente,Isento'],
            'seguro_estado'           => [...$req, 'in:Ativo,Por Renovar,Pendente'],
            'apto_exame'              => ['sometimes', 'boolean'],
            'notas'                   => [...$opt, 'string'],
            'notas_administrativas'   => [...$opt, 'string'],
            'criar_acesso_email'      => [...$opt, 'email', 'unique:users,email,' . ($aluno?->user_id ?? 'NULL')],
            'criar_acesso_pass'       => [...$opt, 'string', 'min:8'],
            'proximo_exame_previsto' => ['nullable', 'date'],
        ];

        if ($role === 'diretor') {
            $rules['notas_tecnicas'] = [...$opt, 'string'];
        }

        return $rules;
    }
}