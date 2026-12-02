<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('polos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();          // Ex: Leiria Centro (Andrinos)
            $table->string('morada')->nullable();      // Ex: Rua dos Andrinos, Leiria
            $table->string('codigo_postal')->nullable();
            $table->string('localidade')->default('Leiria');
            $table->string('maps_url')->nullable();    // Link Google Maps
            $table->string('horario_resumo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('ordem')->default(1);
            $table->timestamps();
        });

        // Pré-carrega os polos existentes para manter compatibilidade imediata
        DB::table('polos')->insert([
            [
                'nome' => 'Leiria Centro (Andrinos)',
                'morada' => 'Andrinos, Leiria',
                'localidade' => 'Leiria',
                'maps_url' => null,
                'horario_resumo' => 'Segundas, Quartas e Sextas',
                'ativo' => true,
                'ordem' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Polo Maceira',
                'morada' => 'Maceira, Leiria',
                'localidade' => 'Maceira',
                'maps_url' => null,
                'horario_resumo' => 'Terças e Quintas',
                'ativo' => true,
                'ordem' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nome' => 'Escolas / ATL',
                'morada' => 'Parcerias Escolares Leiria',
                'localidade' => 'Leiria',
                'maps_url' => null,
                'horario_resumo' => 'Horário Escolar / AEC',
                'ativo' => true,
                'ordem' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('polos');
    }
};