<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->date('data_inicio_cobranca')->nullable()->after('mensalidade_valor');
        });

        // Inicializa os alunos existentes no 1.º dia do mês atual (ou created_at)
        DB::table('alunos')
            ->whereNull('data_inicio_cobranca')
            ->update(['data_inicio_cobranca' => now()->startOfMonth()->toDateString()]);
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn('data_inicio_cobranca');
        });
    }
};