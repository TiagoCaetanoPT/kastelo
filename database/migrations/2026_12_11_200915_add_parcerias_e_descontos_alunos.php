<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('parcerias')) {
            Schema::create('parcerias', function (Blueprint $table) {
                $table->id();
                $table->string('nome', 150);
                $table->string('codigo', 50)->nullable();
                $table->decimal('desconto_percentagem', 5, 2)->default(0);
                $table->text('observacoes')->nullable();
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('alunos')) {
            Schema::table('alunos', function (Blueprint $table) {
                if (!Schema::hasColumn('alunos', 'parceria_id')) {
                    $table->foreignId('parceria_id')
                        ->nullable()
                        ->after('polo_id')
                        ->constrained('parcerias')
                        ->nullOnDelete();
                }

                if (!Schema::hasColumn('alunos', 'desconto_parceria_percentagem')) {
                    $table->decimal('desconto_parceria_percentagem', 5, 2)
                        ->default(0)
                        ->after('desconto_percentagem');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('alunos')) {
            Schema::table('alunos', function (Blueprint $table) {
                if (Schema::hasColumn('alunos', 'parceria_id')) {
                    $table->dropConstrainedForeignId('parceria_id');
                }

                if (Schema::hasColumn('alunos', 'desconto_parceria_percentagem')) {
                    $table->dropColumn('desconto_parceria_percentagem');
                }
            });
        }

        Schema::dropIfExists('parcerias');
    }
};