<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Adiciona flag de isenção (atributo do aluno, não do pagamento)
        Schema::table('alunos', function (Blueprint $table) {
            $table->boolean('isento_mensalidade')->default(false)->after('mensalidade_valor');
        });

        // 2. Migra dados atuais antes de apagar a coluna redundante
        $mesAtual = now()->month;
        $anoAtual = now()->year;

        DB::table('alunos')->orderBy('id')->chunk(100, function ($alunos) use ($mesAtual, $anoAtual) {
            foreach ($alunos as $aluno) {
                if ($aluno->mensalidade_estado === 'Isento') {
                    DB::table('alunos')
                        ->where('id', $aluno->id)
                        ->update(['isento_mensalidade' => true]);
                } elseif ($aluno->mensalidade_estado === 'Pago') {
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
                            'observacoes' => 'Migrado automaticamente na normalização',
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]
                    );
                }
            }
        });

        // 3. Remove a coluna redundante
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn('mensalidade_estado');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->enum('mensalidade_estado', ['Pago', 'Pendente', 'Isento'])->default('Pendente')->after('mensalidade_valor');
        });

        $mesAtual = now()->month;
        $anoAtual = now()->year;

        DB::table('alunos')->orderBy('id')->chunk(100, function ($alunos) use ($mesAtual, $anoAtual) {
            foreach ($alunos as $aluno) {
                $pago = DB::table('pagamentos_mensais')
                    ->where('aluno_id', $aluno->id)
                    ->where('ano', $anoAtual)
                    ->where('mes', $mesAtual)
                    ->where('estado', 'Pago')
                    ->exists();

                $estado = $aluno->isento_mensalidade ? 'Isento' : ($pago ? 'Pago' : 'Pendente');

                DB::table('alunos')->where('id', $aluno->id)->update(['mensalidade_estado' => $estado]);
            }
        });

        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn('isento_mensalidade');
        });
    }
};