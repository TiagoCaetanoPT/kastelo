<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->text('notas_tecnicas')->nullable()->after('notas');
            $table->text('notas_administrativas')->nullable()->after('notas_tecnicas');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn(['notas_tecnicas', 'notas_administrativas']);
        });
    }
};