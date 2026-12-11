<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagamentos_online', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('pagamento_mensal_id')->nullable()->constrained('pagamentos_mensais')->nullOnDelete();
            $table->unsignedSmallInteger('ano');
            $table->unsignedTinyInteger('mes');
            $table->string('gateway', 30)->default('simulador'); // simulador | ifthenpay | eupago
            $table->string('metodo', 30); // multibanco | mbway
            $table->string('order_id', 80)->unique();
            $table->decimal('valor', 8, 2);
            $table->string('entidade', 20)->nullable();
            $table->string('referencia', 40)->nullable();
            $table->string('telemovel', 30)->nullable();
            $table->string('estado', 20)->default('pendente'); // pendente | pago | expirado | cancelado
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('pago_em')->nullable();
            $table->json('payload_resposta')->nullable();
            $table->json('payload_webhook')->nullable();
            $table->timestamps();

            $table->index(['aluno_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos_online');
    }
};