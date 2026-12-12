<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('alunos', 'isento_mensalidade')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->boolean('isento_mensalidade')->default(false)->after('mensalidade_valor');
            });
        }

        if (! Schema::hasColumn('alunos', 'data_inicio_cobranca')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->date('data_inicio_cobranca')->nullable()->after('mensalidade_valor');
            });
        }

        $mesAtual = (int) now()->month;
        $anoAtual = (int) now()->year;
        $inicioPadrao = now()->startOfMonth()->toDateString();

        DB::table('alunos')->orderBy('id')->chunk(100, function ($alunos) use ($mesAtual, $anoAtual, $inicioPadrao) {
            foreach ($alunos as $aluno) {
                $updates = [];

                if (empty($aluno->data_inicio_cobranca)) {
                    $dataBase = ! empty($aluno->created_at)
                        ? \Illuminate\Support\Carbon::parse($aluno->created_at)->startOfMonth()->toDateString()
                        : $inicioPadrao;
                    $updates['data_inicio_cobranca'] = $dataBase;
                }

                if (Schema::hasColumn('alunos', 'mensalidade_estado')) {
                    if ($aluno->mensalidade_estado === 'Isento') {
                        $updates['isento_mensalidade'] = true;
                    } elseif ($aluno->mensalidade_estado === 'Pago') {
                        DB::table('pagamentos_mensais')->updateOrInsert(
                            [
                                'aluno_id' => $aluno->id,
                                'ano' => $anoAtual,
                                'mes' => $mesAtual,
                            ],
                            [
                                'valor' => $aluno->mensalidade_valor ?? 0,
                                'estado' => 'Pago',
                                'pago_em' => now(),
                                'observacoes' => 'Migrado automaticamente na normalização',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }

                if (! empty($updates)) {
                    DB::table('alunos')->where('id', $aluno->id)->update($updates);
                }
            }
        });

        if (Schema::hasColumn('alunos', 'mensalidade_estado')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->dropColumn('mensalidade_estado');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('alunos', 'mensalidade_estado')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->string('mensalidade_estado', 20)->default('Pendente')->after('mensalidade_valor');
            });
        }

        $mesAtual = (int) now()->month;
        $anoAtual = (int) now()->year;

        DB::table('alunos')->orderBy('id')->chunk(100, function ($alunos) use ($mesAtual, $anoAtual) {
            foreach ($alunos as $aluno) {
                $pago = DB::table('pagamentos_mensais')
                    ->where('aluno_id', $aluno->id)
                    ->where('ano', $anoAtual)
                    ->where('mes', $mesAtual)
                    ->where('estado', 'Pago')
                    ->exists();

                $isento = (bool) ($aluno->isento_mensalidade ?? false);
                $estado = $isento ? 'Isento' : ($pago ? 'Pago' : 'Pendente');

                DB::table('alunos')->where('id', $aluno->id)->update(['mensalidade_estado' => $estado]);
            }
        });

        Schema::table('alunos', function (Blueprint $table) {
            if (Schema::hasColumn('alunos', 'isento_mensalidade')) {
                $table->dropColumn('isento_mensalidade');
            }
            if (Schema::hasColumn('alunos', 'data_inicio_cobranca')) {
                $table->dropColumn('data_inicio_cobranca');
            }
        });
    }
};