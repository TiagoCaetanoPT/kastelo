<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pedido_experimentals', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('escalao', 100);
            $table->string('telefone', 30);
            $table->string('polo', 100);
            $table->text('mensagem')->nullable();
            $table->enum('estado', ['Novo', 'Contactado', 'Convertido', 'Arquivado'])->default('Novo');
            $table->string('ip_origem', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_experimentals');
    }
};