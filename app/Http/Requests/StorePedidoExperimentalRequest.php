<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoExperimentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'website'  => ['nullable', 'string'], // Honeypot anti-spam
            'name'     => ['required', 'string', 'min:2', 'max:150'],
            'ageGroup' => ['required', 'string', 'max:100'],
            'phone'    => ['required', 'string', 'min:9', 'max:30'],
            'polo_id'  => ['nullable', 'integer', 'exists:polos,id'],
            'message'  => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Por favor, indique o nome do praticante.',
            'ageGroup.required' => 'Por favor, selecione o escalão ou idade.',
            'phone.required'    => 'Por favor, indique um número de telemóvel ou WhatsApp.',
            'phone.min'         => 'O número de telemóvel deve ter pelo menos 9 dígitos.',
            'polo_id.exists'    => 'O polo selecionado não é válido.',
        ];
    }
}