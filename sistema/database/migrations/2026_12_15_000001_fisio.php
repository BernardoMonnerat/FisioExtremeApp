<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('papel', 20)->default('cliente')->index(); // cliente, profissional, recepcao, dona
            $t->string('telefone', 30)->nullable();
            $t->string('registro', 60)->nullable(); // conselho profissional
            $t->boolean('ativo')->default(true);
        });
        Schema::create('servicos', function (Blueprint $t) {
            $t->id(); $t->string('nome'); $t->string('tipo', 20); // fisioterapia, pilates, estetica
            $t->unsignedSmallInteger('minutos')->default(60); $t->string('levar')->nullable(); $t->timestamps();
        });
        Schema::create('clientes', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('profissional_id')->nullable()->constrained('users');
            $t->foreignId('servico_id')->nullable()->constrained();
            $t->date('nascimento')->nullable();
            $t->string('emergencia_nome')->nullable(); $t->string('emergencia_telefone', 30)->nullable();
            $t->text('objetivo')->nullable(); $t->text('queixa')->nullable(); $t->text('restricoes')->nullable();
            $t->string('regiao', 40)->nullable();
            $t->string('pacote')->nullable(); $t->unsignedSmallInteger('sessoes_total')->default(0); $t->unsignedSmallInteger('sessoes_usadas')->default(0);
            $t->timestamp('consentiu_em')->nullable(); $t->string('consentimento_versao', 20)->nullable();
            $t->timestamps();
        });
        Schema::create('agendamentos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('profissional_id')->constrained('users'); $t->foreignId('servico_id')->constrained();
            $t->dateTime('inicio')->index(); $t->dateTime('fim');
            $t->string('estado', 20)->default('marcado')->index(); // marcado, confirmado, a_caminho, atrasado, concluido, faltou, desmarcado
            $t->timestamps();
        });
        Schema::create('pedidos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('agendamento_id')->nullable()->constrained(); // preenchido = remarcação
            $t->foreignId('profissional_id')->constrained('users'); $t->foreignId('servico_id')->constrained();
            $t->dateTime('inicio'); $t->dateTime('fim'); $t->string('estado', 20)->default('pendente')->index(); $t->timestamps();
        });
        Schema::create('esperas', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('servico_id')->constrained();
            $t->string('periodo', 10)->default('qualquer'); $t->boolean('ativa')->default(true); $t->timestamps();
        });
        Schema::create('vagas', function (Blueprint $t) {
            $t->id(); $t->foreignId('agendamento_id')->constrained(); $t->foreignId('profissional_id')->constrained('users'); $t->foreignId('servico_id')->constrained();
            $t->dateTime('inicio')->index(); $t->dateTime('fim'); $t->string('estado', 20)->default('aberta'); // aberta, reservada, preenchida
            $t->foreignId('cliente_id')->nullable()->constrained(); $t->timestamps();
        });
        Schema::create('ofertas', function (Blueprint $t) {
            $t->id(); $t->foreignId('vaga_id')->constrained()->cascadeOnDelete(); $t->foreignId('cliente_id')->constrained();
            $t->string('estado', 20)->default('oferecida'); // oferecida, aceita, recusada, encerrada, confirmada
            $t->timestamps(); $t->unique(['vaga_id', 'cliente_id']);
        });
        Schema::create('exercicios', function (Blueprint $t) {
            $t->id(); $t->string('nome'); $t->string('grupo', 40); $t->text('como'); $t->text('cuidado')->nullable();
            $t->string('desenho', 40)->nullable(); $t->string('video')->nullable(); $t->string('video_tipo', 60)->nullable();
            $t->foreignId('cliente_id')->nullable()->constrained(); // gravação exclusiva de um cliente
            $t->foreignId('criado_por')->nullable()->constrained('users'); $t->timestamps();
        });
        Schema::create('planos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('profissional_id')->constrained('users');
            $t->string('titulo'); $t->text('orientacoes')->nullable(); $t->boolean('ativo')->default(true); $t->timestamps();
        });
        Schema::create('plano_itens', function (Blueprint $t) {
            $t->id(); $t->foreignId('plano_id')->constrained()->cascadeOnDelete(); $t->foreignId('exercicio_id')->constrained();
            $t->unsignedTinyInteger('ordem'); $t->unsignedTinyInteger('series'); $t->unsignedTinyInteger('repeticoes')->default(0);
            $t->unsignedSmallInteger('segundos')->default(0); $t->unsignedSmallInteger('descanso')->default(30); $t->string('recado')->nullable();
        });
        Schema::create('treinos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('plano_id')->constrained();
            $t->unsignedTinyInteger('feitos'); $t->unsignedTinyInteger('total'); $t->unsignedSmallInteger('segundos')->default(0);
            $t->boolean('interrompido')->default(false); $t->text('duvida')->nullable(); $t->timestamp('duvida_vista_em')->nullable(); $t->timestamps();
        });
        Schema::create('dores', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->string('regiao', 40); $t->unsignedTinyInteger('nota');
            $t->string('momento', 20)->default('avulso'); // antes, durante, depois, avulso
            $t->timestamps(); $t->index(['cliente_id', 'regiao', 'created_at']);
        });
        Schema::create('alertas', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->string('regiao', 40)->nullable(); $t->unsignedTinyInteger('nota')->nullable();
            $t->text('motivo'); $t->timestamp('resolvido_em')->nullable(); $t->foreignId('resolvido_por')->nullable()->constrained('users');
            $t->text('conduta')->nullable(); $t->timestamps();
        });
        Schema::create('evolucoes', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('profissional_id')->constrained('users');
            $t->text('texto'); $t->text('orientacao')->nullable(); $t->string('assinatura'); $t->timestamps();
        });
        Schema::create('documentos', function (Blueprint $t) {
            $t->id(); $t->foreignId('cliente_id')->constrained(); $t->foreignId('enviado_por')->constrained('users');
            $t->string('nome'); $t->string('arquivo'); $t->timestamps();
        });
        Schema::create('acessos', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->foreignId('cliente_id')->constrained(); $t->string('acao', 60); $t->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void
    {
        foreach (['acessos','documentos','evolucoes','alertas','dores','treinos','plano_itens','planos','exercicios','ofertas','vagas','esperas','pedidos','agendamentos','clientes','servicos'] as $x) Schema::dropIfExists($x);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['papel','telefone','registro','ativo']));
    }
};
