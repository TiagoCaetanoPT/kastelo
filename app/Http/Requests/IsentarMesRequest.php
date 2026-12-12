<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IsentarMesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'administrativo'], true);
    }

    public function rules(): array
    {
        return [
            'ano' => ['required', 'integer', 'min:2020', 'max:2100'],
            'mes' => ['required', 'integer', 'min:1', 'max:12'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'ano.required' => 'Indique o ano da mensalidade.',
            'mes.required' => 'Indique o mês da mensalidade.',
            'mes.between' => 'O mês deve estar entre 1 e 12.',
        ];
    }
}