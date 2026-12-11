<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aluno_parceria')) {
            Schema::create('aluno_parceria', function (Blueprint $table) {
                $table->id();
                $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
                $table->foreignId('parceria_id')->constrained('parcerias')->cascadeOnDelete();
                $table->decimal('desconto_percentagem', 5, 2)->nullable();
                $table->timestamps();

                $table->unique(['aluno_id', 'parceria_id']);
            });
        }

        // Migra associações antigas de alunos.parceria_id caso existam
        if (Schema::hasTable('alunos') && Schema::hasColumn('alunos', 'parceria_id')) {
            $registosAntigos = DB::table('alunos')
                ->whereNotNull('parceria_id')
                ->select('id as aluno_id', 'parceria_id', 'desconto_parceria_percentagem')
                ->get();

            foreach ($registosAntigos as $row) {
                DB::table('aluno_parceria')->updateOrInsert(
                    [
                        'aluno_id' => $row->aluno_id,
                        'parceria_id' => $row->parceria_id,
                    ],
                    [
                        'desconto_percentagem' => $row->desconto_parceria_percentagem,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aluno_parceria');
    }
};