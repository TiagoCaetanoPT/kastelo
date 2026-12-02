<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('presencas') && ! Schema::hasColumn('presencas', 'plano_treino_id')) {
            Schema::table('presencas', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('presencas', 'polo_id') ? 'polo_id' : 'aluno_id';

                $table->foreignId('plano_treino_id')
                    ->nullable()
                    ->after($afterCol)
                    ->constrained('plano_treinos')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presencas') && Schema::hasColumn('presencas', 'plano_treino_id')) {
            Schema::table('presencas', function (Blueprint $table) {
                $table->dropConstrainedForeignId('plano_treino_id');
            });
        }
    }
};