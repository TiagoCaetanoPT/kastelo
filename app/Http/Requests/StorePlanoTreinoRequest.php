<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlanoTreinoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['diretor', 'treinador'], true);
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:plano_treinos,id'],
            'titulo' => ['required', 'string', 'min:3', 'max:180'],
            'escalao' => ['required', 'string', 'max:80'],
            'nivel_graduacao' => ['nullable', 'string', 'max:100'],
            'duracao_min' => ['required', 'integer', 'min:15', 'max:240'],
            'intensidade' => ['nullable', 'in:Baixa,Moderada,Alta,Variável'],
            'foco' => ['required', 'string', 'max:80'],
            'objetivo_principal' => ['nullable', 'string', 'max:255'],
            'material_necessario' => ['nullable', 'string', 'max:255'],
            'conteudo' => ['nullable', 'string'],
            'blocos' => ['nullable', 'array'],
            'blocos.*.fase' => ['required_with:blocos', 'string', 'max:80'],
            'blocos.*.duracao' => ['required_with:blocos', 'integer', 'min:1', 'max:180'],
            'blocos.*.intensidade' => ['nullable', 'string', 'max:40'],
            'blocos.*.descricao' => ['required_with:blocos', 'string'],
            'adaptacoes' => ['nullable', 'string'],
        ];
    }
}