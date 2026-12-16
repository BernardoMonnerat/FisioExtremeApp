<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exercicios', function (Blueprint $t) {
            $t->unsignedTinyInteger('nivel')->default(1); $t->string('posicao', 20)->nullable();
            $t->unsignedSmallInteger('segundos')->default(0); // exercício de segurar a posição: tempo sugerido
            $t->boolean('pausa')->default(false);             // entra na pausa de 3 minutos
        });
        Schema::table('treinos', fn (Blueprint $t) => $t->string('esforco', 10)->nullable()); // facil, bom, dificil
        Schema::create('marcos', function (Blueprint $t) { // o que a pessoa percebeu de melhora; marcante = ela guardou como marco
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('treino_id')->nullable()->constrained(); $t->string('area', 12);
            $t->text('texto'); $t->boolean('marcante')->default(false); $t->timestamps(); $t->index(['cliente_id', 'created_at']);
        });
        Schema::create('metas', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->text('texto'); $t->timestamp('alcancada_em')->nullable(); $t->timestamps();
        });
        Schema::create('meta_notas', function (Blueprint $t) { $t->id(); $t->foreignId('meta_id')->constrained('metas')->cascadeOnDelete(); $t->unsignedTinyInteger('nota'); $t->timestamps(); });
        Schema::create('medalhas', function (Blueprint $t) { $t->id(); $t->foreignId('cliente_id')->constrained(); $t->string('chave', 40); $t->timestamps(); $t->unique(['cliente_id', 'chave']); });
        Schema::create('pausas', function (Blueprint $t) { $t->id(); $t->foreignId('cliente_id')->constrained(); $t->unsignedSmallInteger('segundos'); $t->timestamps(); });
        Schema::create('duvida_videos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('exercicio_id')->constrained(); $t->string('arquivo')->nullable(); $t->string('tipo', 60)->nullable(); $t->text('texto')->nullable();
            $t->string('veredito', 10)->nullable(); $t->text('resposta')->nullable(); $t->foreignId('respondido_por')->nullable()->constrained('users'); $t->timestamp('respondido_em')->nullable(); $t->timestamp('visto_em')->nullable(); $t->timestamps();
        });
        Schema::create('dicas', function (Blueprint $t) {
            $t->id(); $t->string('titulo', 80); $t->string('texto', 400); $t->string('icone', 30)->default('info'); $t->timestamp('aprovada_em')->nullable(); $t->foreignId('aprovada_por')->nullable()->constrained('users'); $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['dicas', 'duvida_videos', 'pausas', 'medalhas', 'meta_notas', 'metas', 'marcos'] as $x) Schema::dropIfExists($x);
        Schema::table('treinos', fn (Blueprint $t) => $t->dropColumn('esforco'));
        Schema::table('exercicios', fn (Blueprint $t) => $t->dropColumn(['nivel', 'posicao', 'segundos', 'pausa']));
    }
};
