<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            if (!Schema::hasColumn('alunos', 'proximo_exame_previsto')) {
                $table->date('proximo_exame_previsto')->nullable()->after('graduacao_id');
            }
        });

        Schema::create('exames_graduacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('graduacao_id')->constrained('graduacoes')->restrictOnDelete();
            $table->date('data_exame');
            $table->enum('resultado', ['Aprovado', 'Aprovado com Mérito', 'Adiado'])->default('Aprovado');
            $table->string('examinador')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exames_graduacao');

        Schema::table('alunos', function (Blueprint $table) {
            if (Schema::hasColumn('alunos', 'proximo_exame_previsto')) {
                $table->dropColumn('proximo_exame_previsto');
            }
        });
    }
};