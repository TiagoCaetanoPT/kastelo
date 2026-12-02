<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sessoes_treino')) {
            Schema::create('sessoes_treino', function (Blueprint $table) {
                $table->id();
                $table->foreignId('polo_id')->constrained('polos')->restrictOnDelete();
                $table->foreignId('plano_treino_id')->nullable()->constrained('plano_treinos')->nullOnDelete();
                $table->foreignId('treinador_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('escalao', 80);
                $table->date('data_treino');
                $table->time('hora_inicio')->nullable();
                $table->unsignedSmallInteger('duracao_min')->default(45);
                $table->enum('estado', ['planeada', 'concluida', 'cancelada'])->default('planeada');
                $table->text('observacoes_pos_treino')->nullable();
                $table->timestamps();

                $table->index(['data_treino', 'polo_id', 'escalao'], 'idx_sessoes_data_polo_escalao');
            });
        }

        if (Schema::hasTable('presencas') && ! Schema::hasColumn('presencas', 'sessao_treino_id')) {
            Schema::table('presencas', function (Blueprint $table) {
                $table->foreignId('sessao_treino_id')
                    ->nullable()
                    ->after('aluno_id')
                    ->constrained('sessoes_treino')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presencas') && Schema::hasColumn('presencas', 'sessao_treino_id')) {
            Schema::table('presencas', function (Blueprint $table) {
                $table->dropForeign(['sessao_treino_id']);
                $table->dropColumn('sessao_treino_id');
            });
        }

        Schema::dropIfExists('sessoes_treino');
    }
};