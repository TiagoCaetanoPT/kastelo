<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagamentos_mensais', function (Blueprint $table) {
            $table->string('numero_recibo', 60)->nullable()->after('metodo_pagamento');
            $table->string('recibo_pdf_path')->nullable()->after('numero_recibo');
            $table->unsignedBigInteger('moloni_document_id')->nullable()->after('recibo_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('pagamentos_mensais', function (Blueprint $table) {
            $table->dropColumn(['numero_recibo', 'recibo_pdf_path', 'moloni_document_id']);
        });
    }
};