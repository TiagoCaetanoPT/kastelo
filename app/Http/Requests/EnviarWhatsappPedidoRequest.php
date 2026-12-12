<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnviarWhatsappPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'administrativo', 'treinador'], true);
    }

    public function rules(): array
    {
        return [
            'mensagem' => ['required', 'string', 'min:2', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mensagem.required' => 'Escreva uma mensagem antes de enviar.',
            'mensagem.min' => 'A mensagem deve ter pelo menos 2 caracteres.',
            'mensagem.max' => 'A mensagem não pode exceder 2000 caracteres.',
        ];
    }
}