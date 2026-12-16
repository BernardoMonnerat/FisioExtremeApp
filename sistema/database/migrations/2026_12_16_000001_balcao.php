<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Recepção e direção: interessados, vendas, mensagens, fotos e avaliações. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('ajustes', function (Blueprint $t) { $t->string('chave', 40)->primary(); $t->text('valor')->nullable(); });
        Schema::create('interessados', function (Blueprint $t) {
            $t->id(); $t->string('nome', 120); $t->string('telefone', 30)->nullable(); $t->string('email', 160)->nullable();
            $t->foreignId('servico_id')->nullable()->constrained(); $t->string('canal', 20)->default('whatsapp'); $t->string('etapa', 12)->default('novo')->index(); // novo, contato, agendado, perdido
            $t->text('observacao')->nullable(); $t->string('motivo_perda', 60)->nullable(); $t->date('proximo_contato')->nullable();
            $t->foreignId('profissional_id')->nullable()->constrained('users'); $t->dateTime('inicio')->nullable()->index(); $t->dateTime('fim')->nullable(); // horário pedido, reservado enquanto estiver em aberto
            $t->foreignId('cliente_id')->nullable()->constrained(); $t->timestamps();
        });
        Schema::create('bloqueios', function (Blueprint $t) {
            $t->id(); $t->foreignId('profissional_id')->nullable()->constrained('users'); // vazio = clínica inteira
            $t->date('de'); $t->date('ate'); $t->string('motivo', 80)->nullable(); $t->timestamps();
        });
        Schema::create('mensagens', function (Blueprint $t) {
            $t->id(); $t->string('chave', 60)->unique(); $t->foreignId('cliente_id')->constrained(); $t->string('tipo', 20); $t->foreignId('user_id')->constrained(); $t->timestamps();
        });
        Schema::create('avaliacoes', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('agendamento_id')->unique()->constrained(); $t->unsignedTinyInteger('nota'); $t->text('comentario')->nullable(); $t->timestamps();
        });
        Schema::create('vendas', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->string('descricao', 80); $t->unsignedSmallInteger('sessoes')->default(0); $t->unsignedInteger('centavos');
            $t->date('vence_em'); $t->dateTime('pago_em')->nullable()->index(); $t->string('forma', 12)->nullable(); $t->foreignId('user_id')->constrained(); $t->timestamps();
        });
        Schema::create('fotos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->string('angulo', 12); $t->string('arquivo'); $t->foreignId('user_id')->constrained(); $t->timestamps();
        });
        Schema::table('agendamentos', function (Blueprint $t) { $t->dateTime('chamado_em')->nullable()->index(); $t->string('sala', 30)->nullable(); });
        Schema::table('clientes', fn (Blueprint $t) => $t->dateTime('fotos_em')->nullable()); // autorização para fotos
    }
    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $t) => $t->dropColumn('fotos_em')); Schema::table('agendamentos', fn (Blueprint $t) => $t->dropColumn(['chamado_em', 'sala']));
        foreach (['fotos', 'vendas', 'avaliacoes', 'mensagens', 'bloqueios', 'interessados', 'ajustes'] as $x) Schema::dropIfExists($x);
    }
};
