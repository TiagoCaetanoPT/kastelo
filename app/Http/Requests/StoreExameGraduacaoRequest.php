<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExameGraduacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'treinador', 'administrativo'], true);
    }

    public function rules(): array
    {
        return [
            'graduacao_id' => ['required', 'integer', 'exists:graduacoes,id'],
            'data_exame' => ['required', 'date'],
            'resultado' => ['required', 'in:Aprovado,Aprovado com Mérito,Adiado'],
            'examinador' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'nova_data_prevista' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'graduacao_id.required' => 'Selecione a graduação do exame.',
            'graduacao_id.exists' => 'A graduação selecionada não é válida.',
            'data_exame.required' => 'Indique a data do exame.',
            'resultado.required' => 'Selecione o resultado do exame.',
            'resultado.in' => 'O resultado selecionado não é válido.',
        ];
    }
}