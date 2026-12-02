<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plano_treinos')) {
            return;
        }

        Schema::table('plano_treinos', function (Blueprint $table) {
            if (! Schema::hasColumn('plano_treinos', 'objetivo_principal')) {
                $table->string('objetivo_principal', 255)->nullable()->after('foco');
            }
            if (! Schema::hasColumn('plano_treinos', 'intensidade')) {
                $table->enum('intensidade', ['Baixa', 'Moderada', 'Alta', 'Variável'])->default('Moderada')->after('duracao_min');
            }
            if (! Schema::hasColumn('plano_treinos', 'nivel_graduacao')) {
                $table->string('nivel_graduacao', 100)->nullable()->after('escalao');
            }
            if (! Schema::hasColumn('plano_treinos', 'material_necessario')) {
                $table->string('material_necessario', 255)->nullable()->after('objetivo_principal');
            }
            if (! Schema::hasColumn('plano_treinos', 'blocos')) {
                $table->json('blocos')->nullable()->after('conteudo');
            }
            if (! Schema::hasColumn('plano_treinos', 'adaptacoes')) {
                $table->text('adaptacoes')->nullable()->after('blocos');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('plano_treinos')) {
            return;
        }

        Schema::table('plano_treinos', function (Blueprint $table) {
            foreach ([
                'objetivo_principal',
                'intensidade',
                'nivel_graduacao',
                'material_necessario',
                'blocos',
                'adaptacoes',
            ] as $col) {
                if (Schema::hasColumn('plano_treinos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};