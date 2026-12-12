<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadReciboPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'administrativo'], true);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->hasFile('recibo_pdf') && $this->hasFile('recibo')) {
            $this->merge([
                'recibo_pdf' => $this->file('recibo'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'recibo_pdf' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'numero_recibo' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'recibo_pdf.required' => 'Selecione um ficheiro PDF.',
            'recibo_pdf.mimes' => 'O recibo tem de estar em formato PDF.',
            'recibo_pdf.max' => 'O ficheiro não pode exceder 5 MB.',
        ];
    }
}