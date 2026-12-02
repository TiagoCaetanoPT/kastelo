<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Garantir flag isento_mensalidade em alunos e remover mensalidade_estado redundante
        if (Schema::hasTable('alunos') && ! Schema::hasColumn('alunos', 'isento_mensalidade')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->boolean('isento_mensalidade')->default(false)->after('mensalidade_valor');
            });
        }

        if (Schema::hasTable('alunos') && Schema::hasColumn('alunos', 'mensalidade_estado')) {
            $mesAtual = now()->month;
            $anoAtual = now()->year;

            DB::table('alunos')->orderBy('id')->chunk(100, function ($alunos) use ($mesAtual, $anoAtual) {
                foreach ($alunos as $aluno) {
                    if ($aluno->mensalidade_estado === 'Isento') {
                        DB::table('alunos')
                            ->where('id', $aluno->id)
                            ->update(['isento_mensalidade' => true]);
                    } elseif ($aluno->mensalidade_estado === 'Pago' && Schema::hasTable('pagamentos_mensais')) {
                        DB::table('pagamentos_mensais')->updateOrInsert(
                            [
                                'aluno_id' => $aluno->id,
                                'ano'      => $anoAtual,
                                'mes'      => $mesAtual,
                            ],
                            [
                                'valor'       => $aluno->mensalidade_valor,
                                'estado'      => 'Pago',
                                'pago_em'     => now(),
                                'observacoes' => 'Normalização de mensalidades',
                                'created_at'  => now(),
                                'updated_at'  => now(),
                            ]
                        );
                    }
                }
            });

            Schema::table('alunos', function (Blueprint $table) {
                $table->dropColumn('mensalidade_estado');
            });
        }

        // 2. Garantir FK polo_id em alunos, presencas e pedidos_experimentais
        if (Schema::hasTable('polos') && Schema::hasTable('alunos')) {
            if (! Schema::hasColumn('alunos', 'polo_id')) {
                Schema::table('alunos', function (Blueprint $table) {
                    $table->foreignId('polo_id')->nullable()->after('escalao')->constrained('polos')->restrictOnDelete();
                });
            }

            $polos = DB::table('polos')->orderBy('ordem')->get();
            $defaultPoloId = $polos->first()?->id;

            if (Schema::hasColumn('alunos', 'polo')) {
                foreach ($polos as $polo) {
                    DB::table('alunos')->where('polo', $polo->nome)->update(['polo_id' => $polo->id]);
                }
                if ($defaultPoloId) {
                    DB::table('alunos')->whereNull('polo_id')->update(['polo_id' => $defaultPoloId]);
                }
                Schema::table('alunos', function (Blueprint $table) {
                    $table->dropColumn('polo');
                });
            }
        }

        if (Schema::hasTable('polos') && Schema::hasTable('presencas')) {
            if (! Schema::hasColumn('presencas', 'polo_id')) {
                Schema::table('presencas', function (Blueprint $table) {
                    $table->foreignId('polo_id')->nullable()->after('aluno_id')->constrained('polos')->restrictOnDelete();
                });
            }

            $polos = DB::table('polos')->orderBy('ordem')->get();
            $defaultPoloId = $polos->first()?->id;

            if (Schema::hasColumn('presencas', 'polo')) {
                foreach ($polos as $polo) {
                    DB::table('presencas')->where('polo', $polo->nome)->update(['polo_id' => $polo->id]);
                }
                if ($defaultPoloId) {
                    DB::table('presencas')->whereNull('polo_id')->update(['polo_id' => $defaultPoloId]);
                }
                Schema::table('presencas', function (Blueprint $table) {
                    $table->dropColumn('polo');
                });
            }
        }

        if (Schema::hasTable('polos') && Schema::hasTable('pedidos_experimentais')) {
            if (! Schema::hasColumn('pedidos_experimentais', 'polo_id')) {
                Schema::table('pedidos_experimentais', function (Blueprint $table) {
                    $table->foreignId('polo_id')->nullable()->after('escalao')->constrained('polos')->nullOnDelete();
                });
            }

            if (Schema::hasColumn('pedidos_experimentais', 'polo')) {
                foreach (DB::table('polos')->get() as $polo) {
                    DB::table('pedidos_experimentais')
                        ->where('polo', 'like', "%{$polo->nome}%")
                        ->whereNull('polo_id')
                        ->update(['polo_id' => $polo->id]);
                }
                Schema::table('pedidos_experimentais', function (Blueprint $table) {
                    $table->dropColumn('polo');
                });
            }
        }

        // 3. Garantir FK graduacao_id em alunos
        if (Schema::hasTable('graduacoes') && Schema::hasTable('alunos')) {
            if (! Schema::hasColumn('alunos', 'graduacao_id')) {
                Schema::table('alunos', function (Blueprint $table) {
                    $table->foreignId('graduacao_id')->nullable()->after('polo_id')->constrained('graduacoes')->restrictOnDelete();
                });
            }

            $graduacoes = DB::table('graduacoes')->orderBy('ordem')->get();
            $defaultGradId = $graduacoes->first()?->id;

            if (Schema::hasColumn('alunos', 'graduacao')) {
                foreach ($graduacoes as $g) {
                    DB::table('alunos')->where('graduacao', $g->nome)->update(['graduacao_id' => $g->id]);
                }
                if ($defaultGradId) {
                    DB::table('alunos')->whereNull('graduacao_id')->update(['graduacao_id' => $defaultGradId]);
                }
                Schema::table('alunos', function (Blueprint $table) {
                    $table->dropColumn('graduacao');
                });
            }
        }
    }

    public function down(): void
    {
        // Migração de normalização irreversível sem perda de integridade relacional
    }
};