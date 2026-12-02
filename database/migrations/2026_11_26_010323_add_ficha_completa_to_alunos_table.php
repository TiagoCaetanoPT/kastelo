<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->string('genero', 30)->nullable()->after('nome');
            $table->string('num_identificacao', 40)->nullable()->after('data_nascimento');
            $table->string('email', 150)->nullable()->after('nif');

            // Dados detalhados do Encarregado de Educação (se menor)
            $table->string('encarregado_parentesco', 50)->nullable()->after('encarregado');
            $table->string('encarregado_email', 150)->nullable()->after('encarregado_parentesco');
            $table->string('encarregado_telefone', 30)->nullable()->after('encarregado_email');

            // Morada e Morada de Faturação
            $table->string('morada', 255)->nullable()->after('encarregado_telefone');
            $table->string('codigo_postal', 20)->nullable()->after('morada');
            $table->string('localidade', 100)->nullable()->after('codigo_postal');

            $table->boolean('faturacao_diferente')->default(false)->after('localidade');
            $table->string('faturacao_morada', 255)->nullable()->after('faturacao_diferente');
            $table->string('faturacao_codigo_postal', 20)->nullable()->after('faturacao_morada');
            $table->string('faturacao_localidade', 100)->nullable()->after('faturacao_codigo_postal');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn([
                'genero',
                'num_identificacao',
                'email',
                'encarregado_parentesco',
                'encarregado_email',
                'encarregado_telefone',
                'morada',
                'codigo_postal',
                'localidade',
                'faturacao_diferente',
                'faturacao_morada',
                'faturacao_codigo_postal',
                'faturacao_localidade',
            ]);
        });
    }
};