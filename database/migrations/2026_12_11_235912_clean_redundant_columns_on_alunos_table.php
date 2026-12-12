<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserva o conteúdo de `notas` em `notas_administrativas` quando esta estiver vazia
        if (Schema::hasColumn('alunos', 'notas') && Schema::hasColumn('alunos', 'notas_administrativas')) {
            DB::table('alunos')
                ->whereNotNull('notas')
                ->where('notas', '!=', '')
                ->where(function ($q) {
                    $q->whereNull('notas_administrativas')->orWhere('notas_administrativas', '');
                })
                ->update([
                    'notas_administrativas' => DB::raw('notas'),
                ]);
        }

        if (Schema::hasColumn('alunos', 'parceria_id')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->dropForeign(['parceria_id']);
                $table->dropColumn('parceria_id');
            });
        }

        $colunasRemover = array_values(array_filter([
            'desconto_percentagem',
            'desconto_parceria_percentagem',
            'notas',
        ], fn (string $coluna) => Schema::hasColumn('alunos', $coluna)));

        if (! empty($colunasRemover)) {
            Schema::table('alunos', function (Blueprint $table) use ($colunasRemover) {
                $table->dropColumn($colunasRemover);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('alunos', 'parceria_id')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->foreignId('parceria_id')
                    ->nullable()
                    ->after('polo_id')
                    ->constrained('parcerias')
                    ->nullOnDelete();
            });
        }

        Schema::table('alunos', function (Blueprint $table) {
            if (! Schema::hasColumn('alunos', 'desconto_percentagem')) {
                $table->decimal('desconto_percentagem', 5, 2)->default(0.00)->after('mensalidade_valor');
            }
            if (! Schema::hasColumn('alunos', 'desconto_parceria_percentagem')) {
                $table->decimal('desconto_parceria_percentagem', 5, 2)->default(0.00)->after('desconto_percentagem');
            }
            if (! Schema::hasColumn('alunos', 'notas')) {
                $table->text('notas')->nullable()->after('apto_exame');
            }
        });
    }
};