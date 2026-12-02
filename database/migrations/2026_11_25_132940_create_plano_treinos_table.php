<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('plano_treinos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 180);
            $table->string('escalao', 80);
            $table->unsignedInteger('duracao_min')->default(45);
            $table->enum('foco', ['Kihon', 'Kata', 'Kumite', 'Psicomotricidade', 'Preparação Física'])->default('Kihon');
            $table->text('conteudo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plano_treinos');
    }
};