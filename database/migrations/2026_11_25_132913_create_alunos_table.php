<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('alunos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->date('data_nascimento')->nullable();
            $table->enum('escalao', ['Infantil (4-6)', 'Jovem (7-13)', 'Adultos (+14)', 'Competição', 'Escolas / ATL'])->default('Jovem (7-13)');
            $table->enum('polo', ['Leiria Centro (Andrinos)', 'Polo Maceira', 'Escolas / ATL'])->default('Leiria Centro (Andrinos)');
            $table->string('graduacao', 60)->default('Branco (10.º Kyu)');
            $table->string('nif', 20)->nullable()->index();
            $table->string('encarregado', 150)->nullable();
            $table->string('telefone', 30);
            $table->decimal('mensalidade_valor', 8, 2)->default(30.00);
            $table->enum('mensalidade_estado', ['Pago', 'Pendente', 'Isento'])->default('Pago');
            $table->enum('seguro_estado', ['Ativo', 'Por Renovar', 'Pendente'])->default('Ativo');
            $table->boolean('apto_exame')->default(false);
            $table->text('notas')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alunos');
    }
};