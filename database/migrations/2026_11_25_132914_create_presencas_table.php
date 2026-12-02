<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->date('data_treino');
            $table->string('polo', 100);
            $table->enum('estado', ['Presente', 'Falta', 'Justificada'])->default('Presente');
            $table->timestamps();

            $table->unique(['aluno_id', 'data_treino']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presencas');
    }
};