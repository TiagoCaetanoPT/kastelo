<?php

use App\Models\PedidoExperimental;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tabelaPedidos = (new PedidoExperimental())->getTable();

        // 1. Adiciona polo_id apenas se a tabela existir e ainda não tiver a coluna
        if (Schema::hasTable('alunos') && ! Schema::hasColumn('alunos', 'polo_id')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->foreignId('polo_id')->nullable()->after('escalao')->constrained('polos')->restrictOnDelete();
            });
        }

        if (Schema::hasTable('presencas') && ! Schema::hasColumn('presencas', 'polo_id')) {
            Schema::table('presencas', function (Blueprint $table) {
                $table->foreignId('polo_id')->nullable()->after('aluno_id')->constrained('polos')->restrictOnDelete();
            });
        }

        if (Schema::hasTable($tabelaPedidos) && ! Schema::hasColumn($tabelaPedidos, 'polo_id')) {
            Schema::table($tabelaPedidos, function (Blueprint $table) {
                $table->foreignId('polo_id')->nullable()->after('escalao')->constrained('polos')->nullOnDelete();
            });
        }

        if (Schema::hasTable('whatsapp_grupos') && ! Schema::hasColumn('whatsapp_grupos', 'polo_id')) {
            Schema::table('whatsapp_grupos', function (Blueprint $table) {
                $table->foreignId('polo_id')->nullable()->after('nome')->constrained('polos')->nullOnDelete();
            });
        }

        // 2. Migra os dados existentes (apenas se as colunas de texto 'polo' ainda existirem)
        $polos = DB::table('polos')->get();
        $poloDefaultId = $polos->first()?->id;

        foreach ($polos as $polo) {
            if (Schema::hasTable('alunos') && Schema::hasColumn('alunos', 'polo')) {
                DB::table('alunos')->where('polo', $polo->nome)->update(['polo_id' => $polo->id]);
            }
            if (Schema::hasTable('presencas') && Schema::hasColumn('presencas', 'polo')) {
                DB::table('presencas')->where('polo', $polo->nome)->update(['polo_id' => $polo->id]);
            }
            if (Schema::hasTable($tabelaPedidos) && Schema::hasColumn($tabelaPedidos, 'polo')) {
                DB::table($tabelaPedidos)->where('polo', 'like', "%{$polo->nome}%")->update(['polo_id' => $polo->id]);
            }
            if (Schema::hasTable('whatsapp_grupos') && Schema::hasColumn('whatsapp_grupos', 'polo')) {
                DB::table('whatsapp_grupos')->where('polo', $polo->nome)->update(['polo_id' => $polo->id]);
            }
        }

        if ($poloDefaultId) {
            if (Schema::hasTable('alunos')) {
                DB::table('alunos')->whereNull('polo_id')->update(['polo_id' => $poloDefaultId]);
            }
            if (Schema::hasTable('presencas')) {
                DB::table('presencas')->whereNull('polo_id')->update(['polo_id' => $poloDefaultId]);
            }
        }

        // 3. Torna polo_id obrigatório em alunos e presencas e remove as colunas de texto antigas
        if (Schema::hasTable('alunos')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->unsignedBigInteger('polo_id')->nullable(false)->change();
                if (Schema::hasColumn('alunos', 'polo')) {
                    $table->dropColumn('polo');
                }
            });
        }

        if (Schema::hasTable('presencas')) {
            Schema::table('presencas', function (Blueprint $table) {
                $table->unsignedBigInteger('polo_id')->nullable(false)->change();
                if (Schema::hasColumn('presencas', 'polo')) {
                    $table->dropColumn('polo');
                }
            });
        }

        if (Schema::hasTable($tabelaPedidos) && Schema::hasColumn($tabelaPedidos, 'polo')) {
            Schema::table($tabelaPedidos, function (Blueprint $table) {
                $table->dropColumn('polo');
            });
        }

        if (Schema::hasTable('whatsapp_grupos') && Schema::hasColumn('whatsapp_grupos', 'polo')) {
            Schema::table('whatsapp_grupos', function (Blueprint $table) {
                $table->dropColumn('polo');
            });
        }
    }

    public function down(): void
    {
        //
    }
};