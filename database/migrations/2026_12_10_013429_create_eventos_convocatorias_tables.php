<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->enum('tipo', ['Competição', 'Estágio', 'Exame', 'Torneio Interno'])->default('Competição');
            $table->date('data_inicio');
            $table->date('data_fim')->nullable();
            $table->time('hora_concentracao')->nullable();
            $table->string('local');
            $table->date('data_limite_resposta')->nullable();
            $table->decimal('valor_inscricao', 8, 2)->default(0);
            $table->text('descricao')->nullable();
            $table->enum('estado', ['Aberto', 'Fechado', 'Concluído'])->default('Aberto');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('convocatorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->enum('estado', ['Pendente', 'Confirmado', 'Recusado'])->default('Pendente');
            $table->json('provas')->nullable(); // ex: ["Kata", "Kumite"]
            $table->decimal('peso_atual', 5, 2)->nullable();
            $table->string('categoria_peso')->nullable(); // ex: "-55 kg", "+68 kg"
            $table->boolean('taxa_paga')->default(false);
            $table->string('observacoes_atleta')->nullable();
            $table->string('resultado_obtido')->nullable(); // ex: "1.º Lugar - Ouro"
            $table->timestamp('respondido_em')->nullable();
            $table->timestamps();

            $table->unique(['evento_id', 'aluno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convocatorias');
        Schema::dropIfExists('eventos');
    }
};