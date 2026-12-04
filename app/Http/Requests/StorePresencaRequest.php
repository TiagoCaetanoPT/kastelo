<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePresencaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'treinador'], true);
    }

    public function rules(): array
    {
        return [
            'data_treino'         => ['required', 'date', 'before_or_equal:today'],
            'plano_treino_id'     => ['nullable', 'integer', 'exists:plano_treinos,id'],
            'registos'            => ['required', 'array', 'min:1'],
            'registos.*.aluno_id' => ['required', 'integer', 'exists:alunos,id'],
            'registos.*.polo_id'  => ['nullable', 'integer', 'exists:polos,id'],
            'registos.*.polo'     => ['nullable', 'string'],
            'registos.*.estado'   => ['required', 'in:Presente,Falta,Justificada'],
        ];
    }

    public function messages(): array
    {
        return [
            'data_treino.before_or_equal' => 'Não é possível registar presenças em datas futuras.',
        ];
    }
}