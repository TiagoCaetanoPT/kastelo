<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->string('faturacao_nome', 150)->nullable()->after('faturacao_diferente');
            $table->string('faturacao_nif', 20)->nullable()->after('faturacao_nome');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn(['faturacao_nome', 'faturacao_nif']);
        });
    }
};