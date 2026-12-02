<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_grupos', function (Blueprint $table) {
            $table->id();
            $table->string('jid')->unique(); // Ex: 120363042819283@g.us
            $table->string('nome');
            $table->string('polo')->nullable(); // Associação opcional a um Polo do Dojo
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_grupos');
    }
};