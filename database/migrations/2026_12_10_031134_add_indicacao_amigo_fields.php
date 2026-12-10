<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Registar quem indicou nos pedidos experimentais e na ficha do novo aluno
        Schema::table('pedido_experimentals', function (Blueprint $table) {
            $table->foreignId('padrinho_aluno_id')->nullable()->after('id')->constrained('alunos')->nullOnDelete();
        });

        Schema::table('alunos', function (Blueprint $table) {
            $table->foreignId('indicado_por_aluno_id')->nullable()->after('id')->constrained('alunos')->nullOnDelete();
            $table->decimal('desconto_percentagem', 5, 2)->default(0)->after('mensalidade_valor');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('indicado_por_aluno_id');
            $table->dropColumn('desconto_percentagem');
        });

        Schema::table('pedido_experimentals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('padrinho_aluno_id');
        });
    }
};