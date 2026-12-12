<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndicarAmigoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],
            'telefone' => ['required', 'string', 'max:30'],
            'idade' => ['nullable', 'integer', 'min:3', 'max:99'],
            'polo_id' => ['nullable', 'integer', 'exists:polos,id'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Indique o nome do amigo.',
            'telefone.required' => 'Indique o número de telemóvel do amigo.',
            'polo_id.exists' => 'O polo selecionado não é válido.',
        ];
    }
}