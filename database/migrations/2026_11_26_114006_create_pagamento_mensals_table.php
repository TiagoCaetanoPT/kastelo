<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagamentos_mensais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->unsignedTinyInteger('mes');       // 1 a 12
            $table->unsignedSmallInteger('ano');      // ex: 2026
            $table->decimal('valor', 8, 2);
            $table->string('estado', 30)->default('Pago'); // 'Pago' | 'Isento'
            $table->string('metodo_pagamento', 50)->nullable(); // 'Numerário', 'MB Way', 'Transferência', etc.
            $table->timestamp('pago_em')->nullable();
            $table->foreignId('registado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            // Evita duplicar o recibo do mesmo mês/ano para o mesmo atleta
            $table->unique(['aluno_id', 'ano', 'mes']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos_mensais');
    }
};