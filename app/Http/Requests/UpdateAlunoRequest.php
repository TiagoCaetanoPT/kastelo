<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAlunoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'treinador', 'administrativo'], true);
    }

    public function rules(): array
    {
        if ($this->user()?->role === 'treinador') {
            return [
                'escalao'        => ['required', 'string'],
                'polo_id'        => ['required', 'integer', 'exists:polos,id'],
                'graduacao_id'   => ['required', 'integer', 'exists:graduacoes,id'],
                'apto_exame'     => ['boolean'],
                'notas'          => ['nullable', 'string'],
                'notas_tecnicas' => ['nullable', 'string'],
            ];
        }

        $aluno = $this->route('aluno');

        $rules = [
            'nome'                    => ['required', 'string', 'min:2', 'max:150'],
            'genero'                  => ['nullable', 'string', 'max:30'],
            'data_nascimento'         => ['nullable', 'date'],
            'num_identificacao'       => ['nullable', 'string', 'max:40'],
            'nif'                     => ['nullable', 'string', 'max:20'],
            'email'                   => ['nullable', 'email', 'max:150'],
            'telefone'                => ['required', 'string', 'min:9', 'max:30'],
            'encarregado'             => ['nullable', 'string', 'max:150'],
            'encarregado_parentesco'  => ['nullable', 'string', 'max:50'],
            'encarregado_email'       => ['nullable', 'email', 'max:150'],
            'encarregado_telefone'    => ['nullable', 'string', 'max:30'],
            'morada'                  => ['nullable', 'string', 'max:255'],
            'codigo_postal'           => ['nullable', 'string', 'max:20'],
            'localidade'              => ['nullable', 'string', 'max:100'],
            'faturacao_diferente'     => ['boolean'],
            'faturacao_nome'          => ['nullable', 'string', 'max:150'],
            'faturacao_nif'           => ['nullable', 'string', 'max:20'],
            'faturacao_morada'        => ['nullable', 'string', 'max:255'],
            'faturacao_codigo_postal' => ['nullable', 'string', 'max:20'],
            'faturacao_localidade'    => ['nullable', 'string', 'max:100'],
            'escalao'                 => ['required', 'string'],
            'polo_id'                 => ['required', 'integer', 'exists:polos,id'],
            'graduacao_id'            => ['required', 'integer', 'exists:graduacoes,id'],
            'mensalidade_valor'       => ['required', 'numeric', 'min:0'],
            'mensalidade_estado'      => ['required', 'in:Pago,Pendente,Isento'],
            'seguro_estado'           => ['required', 'in:Ativo,Por Renovar,Pendente'],
            'apto_exame'              => ['boolean'],
            'notas'                   => ['nullable', 'string'],
            'notas_administrativas'   => ['nullable', 'string'],
            'criar_acesso_email'      => ['nullable', 'email', 'unique:users,email,' . ($aluno?->user_id ?? 'NULL')],
            'criar_acesso_pass'       => ['nullable', 'string', 'min:8'],
        ];

        if ($this->user()?->role === 'diretor') {
            $rules['notas_tecnicas'] = ['nullable', 'string'];
        }

        return $rules;
    }
}