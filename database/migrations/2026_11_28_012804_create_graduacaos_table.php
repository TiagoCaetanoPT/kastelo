<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('graduacoes')) {
            Schema::create('graduacoes', function (Blueprint $table) {
                $table->id();
                $table->string('nome')->unique();          // Ex: Branco (10.º Kyu)
                $table->string('nivel')->nullable();       // Ex: 10.º Kyu, 1.º Dan
                $table->string('cor_hex', 20)->default('#FFFFFF');
                $table->unsignedInteger('ordem')->default(1);
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });

            $cintos = [
                ['nome' => 'Branco (10.º Kyu)',   'nivel' => '10.º Kyu', 'cor_hex' => '#F8FAFC', 'ordem' => 1],
                ['nome' => 'Amarelo (9.º Kyu)',   'nivel' => '9.º Kyu',  'cor_hex' => '#FACC15', 'ordem' => 2],
                ['nome' => 'Laranja (8.º Kyu)',   'nivel' => '8.º Kyu',  'cor_hex' => '#F97316', 'ordem' => 3],
                ['nome' => 'Verde (7.º Kyu)',     'nivel' => '7.º Kyu',  'cor_hex' => '#16A34A', 'ordem' => 4],
                ['nome' => 'Azul (6.º Kyu)',      'nivel' => '6.º Kyu',  'cor_hex' => '#2563EB', 'ordem' => 5],
                ['nome' => 'Roxo (5.º Kyu)',      'nivel' => '5.º Kyu',  'cor_hex' => '#7C3AED', 'ordem' => 6],
                ['nome' => 'Castanho (4.º Kyu)',  'nivel' => '4.º Kyu',  'cor_hex' => '#92400E', 'ordem' => 7],
                ['nome' => 'Castanho (3.º Kyu)',  'nivel' => '3.º Kyu',  'cor_hex' => '#78350F', 'ordem' => 8],
                ['nome' => 'Castanho (2.º Kyu)',  'nivel' => '2.º Kyu',  'cor_hex' => '#5C2B0B', 'ordem' => 9],
                ['nome' => 'Castanho (1.º Kyu)',  'nivel' => '1.º Kyu',  'cor_hex' => '#451A03', 'ordem' => 10],
                ['nome' => 'Negro (1.º Dan)',     'nivel' => '1.º Dan',  'cor_hex' => '#0F172A', 'ordem' => 11],
                ['nome' => 'Negro (2.º Dan)',     'nivel' => '2.º Dan',  'cor_hex' => '#0F172A', 'ordem' => 12],
                ['nome' => 'Negro (3.º Dan)',     'nivel' => '3.º Dan',  'cor_hex' => '#0F172A', 'ordem' => 13],
            ];

            foreach ($cintos as $c) {
                DB::table('graduacoes')->insert(array_merge($c, [
                    'ativo'      => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        if (Schema::hasTable('alunos') && ! Schema::hasColumn('alunos', 'graduacao_id')) {
            Schema::table('alunos', function (Blueprint $table) {
                $table->foreignId('graduacao_id')->nullable()->after('polo_id')->constrained('graduacoes')->restrictOnDelete();
            });
        }

        // Migra as graduações de texto existentes para graduacao_id
        $graduacoes = DB::table('graduacoes')->orderBy('ordem')->get();
        $defaultId = $graduacoes->first()?->id;

        if (Schema::hasTable('alunos') && Schema::hasColumn('alunos', 'graduacao')) {
            foreach ($graduacoes as $g) {
                DB::table('alunos')->where('graduacao', $g->nome)->update(['graduacao_id' => $g->id]);
            }

            if ($defaultId) {
                DB::table('alunos')->whereNull('graduacao_id')->update(['graduacao_id' => $defaultId]);
            }

            Schema::table('alunos', function (Blueprint $table) {
                $table->unsignedBigInteger('graduacao_id')->nullable(false)->change();
                $table->dropColumn('graduacao');
            });
        }
    }

    public function down(): void
    {
        //
    }
};