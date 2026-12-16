<?php
namespace Database\Seeders;

use App\Models\{Acesso, Agendamento, Ajuste, Avaliacao, Bloqueio, Cliente, Dica, DuvidaVideo, Espera, Exercicio, Interessado, Servico, User};
use App\Regras\{Horarios, Medalhas, SinalDoCorpo};
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Crypt, DB, Schema, Storage};
use Illuminate\Support\Str;

/** Dados fictícios da demonstração. Apaga tudo antes: nunca roda com DEMO desligado. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('clinica.demo')) throw new \RuntimeException('Só com DEMO=true: este comando apaga os dados.');
        Schema::disableForeignKeyConstraints();
        foreach (['dicas', 'duvida_videos', 'pausas', 'medalhas', 'meta_notas', 'metas', 'marcos', 'fotos', 'vendas', 'avaliacoes', 'mensagens', 'bloqueios', 'interessados', 'ajustes', 'medidas', 'acessos', 'documentos', 'evolucoes', 'alertas', 'dores', 'treinos', 'plano_itens', 'planos', 'exercicios', 'ofertas', 'vagas', 'esperas', 'pedidos', 'agendamentos', 'clientes', 'servicos', 'users'] as $t) DB::table($t)->delete();
        Schema::enableForeignKeyConstraints();
        Storage::disk('local')->deleteDirectory('videos'); Storage::disk('local')->deleteDirectory('documentos'); Storage::disk('local')->deleteDirectory('fotos'); Storage::disk('local')->deleteDirectory('duvidas');

        $senha = env('DEMO_SENHA') ?: Str::random(24); // sem DEMO_SENHA, só os botões da demonstração entram
        $gente = fn ($nome, $papel, $usuario, $reg = null, $tel = null) => User::create(['name' => $nome, 'email' => "$usuario@exemplo.test", 'password' => $senha, 'papel' => $papel, 'registro' => $reg, 'telefone' => $tel]);
        $inglid = $gente('Inglid Nicolau', 'dona', 'inglid', 'registro profissional a preencher');
        $rafael = $gente('Rafael Prado', 'profissional', 'rafael', 'registro fictício');
        $gente('Bia Lemos', 'recepcao', 'bia');

        $s = [];
        foreach ([['Fisioterapia', 'fisioterapia', 'Roupa confortável e seus exames, se tiver.'], ['Pilates', 'pilates', 'Roupa flexível, meia antiderrapante e água.'], ['RPG', 'fisioterapia', 'Roupa confortável. Evite refeição pesada antes.'], ['Drenagem linfática', 'estetica', 'Venha hidratada e com roupa fácil de trocar.'], ['Nutrição', 'estetica', 'Exames recentes e uma lista do que come no dia.']] as [$n, $t, $l]) $s[$n] = Servico::create(['nome' => $n, 'tipo' => $t, 'levar' => $l, 'minutos' => 60]);

        Exercicio::importar(); $x = Exercicio::whereNotNull('desenho')->get()->keyBy('desenho');

        $pessoas = [
            'lucia' => ['Lúcia Andrade', $inglid, 'Fisioterapia', '1958-04-12', 'Subir a escada de casa sem dor.', 'Dor no joelho direito ao subir escada, há 4 meses.', 'Pressão alta controlada. Evitar agachamento profundo.', 'joelho_d', 10, 6],
            'marcos' => ['Marcos Teles', $rafael, 'RPG', '1985-09-03', 'Trabalhar sentado sem dor.', 'Dor lombar no fim do expediente.', 'Evitar carga acima da cabeça.', 'lombar', 10, 8],
            'renata' => ['Renata Couto', $inglid, 'Pilates', '1993-01-22', 'Chegar bem ao fim da gestação.', 'Cansaço nas costas.', 'Gestante. Seguir a liberação do obstetra.', 'lombar', 12, 3],
            'osvaldo' => ['Osvaldo Brito', $rafael, 'Fisioterapia', '1954-07-30', 'Voltar a pentear o cabelo com o braço esquerdo.', 'Ombro esquerdo preso depois de uma queda.', 'Usa marca-passo: não usar eletroterapia.', 'ombro_e', 20, 11],
            'camila' => ['Camila Freitas', $inglid, 'Drenagem linfática', '1997-11-08', 'Diminuir o inchaço nas pernas.', 'Inchaço no fim do dia.', null, null, 6, 2],
            'paulo' => ['Paulo Menezes', $inglid, 'Pilates', '1970-02-17', 'Ganhar mobilidade para o futebol.', 'Encurtamento atrás das coxas.', null, 'posterior_d', 12, 11],
            'sonia' => ['Sônia Barros', $inglid, 'Fisioterapia', '1963-05-05', 'Caminhar 30 minutos.', 'Dor no quadril depois de caminhar.', null, 'gluteo_e', 10, 9],
            'davi' => ['Davi Rangel', $rafael, 'Fisioterapia', '2001-08-19', 'Voltar a correr.', 'Entorse no tornozelo direito.', null, 'pe_d', 8, 1],
        ];
        $c = [];
        foreach ($pessoas as $k => [$n, $p, $sv, $nasc, $obj, $q, $r, $reg, $tot, $us]) {
            $u = $gente($n, 'cliente', $k); // sem telefone: nenhum botão da demonstração chama alguém de verdade
            $c[$k] = Cliente::create(['user_id' => $u->id, 'profissional_id' => $p->id, 'servico_id' => $s[$sv]->id, 'nascimento' => $nasc, 'objetivo' => $obj, 'queixa' => $q, 'restricoes' => $r, 'regiao' => $reg, 'pacote' => "Pacote de $tot sessões", 'sessoes_total' => $tot, 'sessoes_usadas' => $us, 'consentiu_em' => now()->subDays(40), 'consentimento_versao' => config('clinica.consentimento_versao')]);
        }

        // Agenda: o dia que o painel abre fica cheio; o resto da semana, mais leve.
        $base = Horarios::diaPadrao();
        $marca = function ($k, Carbon $dia, int $h, ?string $estado = null, ?string $sv = null) use ($c, $s) {
            $ini = $dia->copy()->setTime($h, 0); $cli = $c[$k];
            $e = $ini->copy()->addHour()->isPast() ? 'concluido' : ($estado ?? 'confirmado');
            return Agendamento::create(['cliente_id' => $cli->id, 'profissional_id' => $cli->profissional_id, 'servico_id' => $sv ? $s[$sv]->id : $cli->servico_id, 'inicio' => $ini, 'fim' => $ini->copy()->addHour(), 'estado' => $e]);
        };
        $util = function (int $n) use ($base) { $d = $base->copy(); while ($n-- > 0) do $d->addDay(); while ($d->isWeekend()); return $d; };
        $marca('paulo', $base, 8); $marca('marcos', $base, 9); $marca('renata', $base, 10); $marca('osvaldo', $base, 11, 'marcado');
        $marca('camila', $base, 14, 'marcado'); $marca('davi', $base, 15); $marca('marcos', $base, 17, 'marcado', 'Fisioterapia'); 
        $marca('lucia', $util(1), 15, 'marcado'); $marca('renata', $util(1), 10); $marca('osvaldo', $util(1), 9);
        $marca('paulo', $util(2), 8, 'marcado'); $marca('davi', $util(2), 16, 'marcado'); $marca('lucia', $util(3), 15, 'marcado'); $marca('camila', $util(3), 14, 'marcado'); $marca('marcos', $util(3), 9, 'marcado');
        foreach (['lucia' => [5, 7, 12, 14, 19], 'marcos' => [6, 13], 'renata' => [7, 14], 'osvaldo' => [6, 9, 13], 'paulo' => [7], 'sonia' => [27, 34], 'davi' => [6], 'camila' => [12]] as $k => $ds) foreach ($ds as $i => $d) Agendamento::create(['cliente_id' => $c[$k]->id, 'profissional_id' => $c[$k]->profissional_id, 'servico_id' => $c[$k]->servico_id, 'inicio' => $i0 = now()->subDays($d)->setTime(9 + $i, 0), 'fim' => $i0->copy()->addHour(), 'estado' => 'concluido']);

        // Lista de espera: Lúcia quer um horário mais cedo.
        Espera::create(['cliente_id' => $c['lucia']->id, 'servico_id' => $s['Fisioterapia']->id, 'periodo' => 'qualquer']);
        Espera::create(['cliente_id' => $c['sonia']->id, 'servico_id' => $s['Fisioterapia']->id, 'periodo' => 'manha']);
        Espera::create(['cliente_id' => $c['renata']->id, 'servico_id' => $s['Drenagem linfática']->id, 'periodo' => 'tarde']);

        // Treinos para casa, com histórico
        foreach (['lucia' => ['joelho', [1, 2, 4, 5, 6, 8, 9, 11, 12]], 'marcos' => ['lombar', [2, 5, 9]], 'renata' => ['pilates', [1, 3, 5, 8, 10]], 'osvaldo' => ['ombro', [1, 2, 3, 4, 6, 7]], 'paulo' => ['pilates', [10, 12]], 'davi' => ['joelho', [1, 3]]] as $k => [$m, $dias]) {
            $mod = config("modelos.$m");
            $p = $c[$k]->planos()->create(['profissional_id' => $c[$k]->profissional_id, 'titulo' => $mod['nome'], 'orientacoes' => 'Faça em um horário calmo, com roupa leve e um copo de água por perto.']);
            foreach ($mod['itens'] as $i => [$d, $se, $re, $sg, $ds]) $p->itens()->create(['exercicio_id' => $x[$d]->id, 'ordem' => $i + 1, 'series' => $se, 'repeticoes' => $re, 'segundos' => $sg, 'descanso' => $ds, 'recado' => $k === 'lucia' && $d === 'sentar' ? 'Use a cadeira mais alta da sala.' : null]);
            $this->datar($p, now()->subDays(16));
            foreach ($dias as $n => $d) { $tot = count($mod['itens']); $ped = $k === 'marcos' && $n === 0; $this->datar($c[$k]->treinos()->create(['plano_id' => $p->id, 'feitos' => $ped ? $tot - 2 : $tot, 'total' => $tot, 'camera' => $k === 'lucia' && $n < 2 ? 96 : 0, 'segundos' => 780, 'esforco' => $ped ? 'dificil' : ($k === 'osvaldo' || ($k === 'lucia' && $n < 2) ? 'facil' : 'bom'), 'interrompido' => $ped, 'duvida' => $k === 'lucia' && $n === 0 ? 'Posso fazer os exercícios no mesmo dia da caminhada?' : null]), now()->subDays($d)->setTime(8, 20)); }
        }
        // Notas de dor
        foreach (['lucia' => ['joelho_d', [16 => 7, 13 => 6, 11 => 6, 8 => 5, 5 => 4, 2 => 3, 1 => 3]], 'osvaldo' => ['ombro_e', [13 => 8, 9 => 6, 4 => 5, 1 => 4]], 'renata' => ['lombar', [10 => 4, 3 => 3]], 'paulo' => ['posterior_d', [12 => 3]], 'marcos' => ['lombar', [9 => 4, 5 => 3]]] as $k => [$r, $ns]) foreach ($ns as $d => $n) $this->datar($c[$k]->dores()->create(['regiao' => $r, 'nota' => $n, 'momento' => 'depois']), now()->subDays($d)->setTime(8, 40));
        // Medidas de movimento feitas em casa
        foreach (['lucia' => ['joelho', 'd', [15 => 88, 11 => 94, 7 => 101, 2 => 108]], 'osvaldo' => ['ombro', 'e', [12 => 95, 6 => 112, 1 => 124]], 'paulo' => ['quadril', 'd', [12 => 58]]] as $k => [$m, $l, $vs]) foreach ($vs as $d => $g) $this->datar($c[$k]->medidas()->create(['movimento' => $m, 'lado' => $l, 'graus' => $g, 'modo' => 'sensor']), now()->subDays($d)->setTime(8, 45));
        $a = SinalDoCorpo::registrar($c['marcos'], 'lombar', 7, 'durante');
        $this->datar($a, now()->subHours(3)); $this->datar($c['marcos']->dores()->latest('id')->first(), now()->subHours(3));

        foreach (['lucia' => [[12, 'Fortalecimento de quadríceps em cadeia aberta e treino de marcha. Referiu dor 6 no início e 5 no final.', 'Use gelo por 15 minutos se o joelho inchar.'], [5, 'Progressão para sentar e levantar com apoio. Boa execução, sem compensação. Dor 4.', 'Pode caminhar no plano, até 20 minutos. Escada só com corrimão.']], 'osvaldo' => [[6, 'Mobilização do ombro esquerdo e exercícios ativos assistidos. Ganho de amplitude na elevação.', 'Faça os exercícios pela manhã, depois do banho morno.']], 'marcos' => [[6, 'Postura de alongamento da cadeia posterior. Boa resposta.', 'Levante da cadeira a cada 50 minutos.']], 'camila' => [[12, 'Drenagem em membros inferiores. Sem intercorrências.', 'Beba água ao longo do dia e eleve as pernas por 15 minutos à noite.']]] as $k => $es)
            foreach ($es as [$d, $t, $o]) $this->datar($c[$k]->evolucoes()->create(['profissional_id' => $c[$k]->profissional_id, 'texto' => $t, 'orientacao' => $o, 'assinatura' => $c[$k]->profissional->name.', '.$c[$k]->profissional->registro]), now()->subDays($d)->setTime(16, 5));

        $this->balcao($c, $s, $inglid, $rafael, $util);
        $this->novidades($c, $x, $inglid, $rafael);
    }

    /** Contatos, pagamentos, opiniões, dias fechados e fotos: tudo inventado. Sem telefone, para nenhum botão chamar alguém de verdade. */
    private function balcao(array $c, array $s, User $inglid, User $rafael, \Closure $util): void
    {
        foreach (['pix_chave' => 'demonstracao@exemplo.test', 'pix_nome' => 'Fisio Xtreme', 'google' => 'https://www.google.com/maps'] as $k => $v) Ajuste::gravar($k, $v);
        $h = $util(1)->setTime(14, 0);
        foreach ([
            [['nome' => 'Helena Duarte', 'servico_id' => $s['Pilates']->id, 'canal' => 'site', 'profissional_id' => $inglid->id, 'inicio' => $h, 'fim' => $h->copy()->addHour()], 0],
            [['nome' => 'Beatriz Lopes', 'servico_id' => $s['Drenagem linfática']->id, 'canal' => 'instagram', 'observacao' => 'Perguntou o valor do pacote.'], 2],
            [['nome' => 'Tiago Nunes', 'servico_id' => $s['RPG']->id, 'canal' => 'indicacao', 'etapa' => 'contato', 'proximo_contato' => today(), 'observacao' => 'Prefere depois das 17h.'], 4],
            [['nome' => 'Rui Campos', 'servico_id' => $s['Pilates']->id, 'canal' => 'whatsapp', 'etapa' => 'perdido', 'motivo_perda' => 'Horário não serviu'], 9],
            [['nome' => 'Davi Rangel', 'servico_id' => $s['Fisioterapia']->id, 'canal' => 'instagram', 'etapa' => 'agendado', 'cliente_id' => $c['davi']->id], 8],
        ] as [$d, $dias]) $this->datar(Interessado::create($d), now()->subDays($dias)->subMinutes(20));
        Bloqueio::create(['profissional_id' => $rafael->id, 'de' => $util(4)->toDateString(), 'ate' => $util(4)->toDateString(), 'motivo' => 'Curso']);

        foreach ([['lucia', 'Pacote de 10 sessões', 10, 80000, -30, 'pix'], ['lucia', 'Reavaliação', 0, 12000, 4, null], ['marcos', 'Pacote de 10 sessões', 10, 80000, -9, null], ['renata', 'Pacote de 12 sessões', 12, 72000, -3, 'cartao'], ['osvaldo', 'Pacote de 20 sessões', 20, 150000, 6, null], ['davi', 'Pacote de 8 sessões', 8, 64000, -6, 'pix']] as [$k, $t, $n, $v, $d, $f])
            $this->datar($c[$k]->vendas()->create(['descricao' => $t, 'sessoes' => $n, 'centavos' => $v, 'vence_em' => today()->addDays($d), 'pago_em' => $f ? now()->addDays($d) : null, 'forma' => $f, 'user_id' => $inglid->id]), now()->subDays(max(1, abs($d) + 1)));

        foreach (['osvaldo' => [10, 'Já consigo levantar o braço para me vestir.'], 'renata' => [9, null], 'paulo' => [6, 'Gostei da aula, mas esperei 20 minutos.'], 'camila' => [10, 'Saí bem mais leve.']] as $k => [$n, $t]) {
            $a = $c[$k]->agendamentos()->where('estado', 'concluido')->latest('inicio')->first();
            $this->datar(Avaliacao::create(['cliente_id' => $c[$k]->id, 'agendamento_id' => $a->id, 'nota' => $n, 'comentario' => $t]), $a->fim->copy()->addHours(2));
        }
        $c['camila']->update(['nascimento' => today()->setYear(1997)]);
        foreach (['lucia', 'osvaldo'] as $k) $c[$k]->update(['fotos_em' => now()->subDays(38)]);
        foreach (['antes' => 36, 'depois' => 5] as $f => $d) { // figuras do boneco 3D, não é foto de ninguém
            $arq = 'fotos/'.Str::uuid().'.bin'; Storage::disk('local')->put($arq, Crypt::encryptString(file_get_contents(__DIR__."/fotos/$f.jpg")));
            $this->datar($c['lucia']->fotos()->create(['angulo' => 'frente', 'arquivo' => $arq, 'user_id' => $inglid->id]), now()->subDays($d));
        }
        foreach ([['lucia', $inglid, 'abriu a ficha', 5], ['marcos', $rafael, 'abriu a ficha', 6], ['lucia', $inglid, 'guardou foto', 5]] as [$k, $u, $t, $d]) Acesso::create(['user_id' => $u->id, 'cliente_id' => $c[$k]->id, 'acao' => $t, 'created_at' => now()->subDays($d)]);
    }

    /** Melhoras, marcos, metas, dicas e vídeos de dúvida inventados. */
    private function novidades(array $c, $x, User $inglid, User $rafael): void
    {
        foreach (['lucia' => [[12, 'corpo', 'Corpo mais solto', false], [9, 'treino', 'Consegui fazer todas as séries', false], [6, 'vida', 'Dormi melhor', false], [4, 'dor', 'Doeu menos hoje', false], [2, 'vida', 'Subi a escada de casa sem parar no meio', true], [1, 'treino', 'Fiz com menos esforço', false]],
            'osvaldo' => [[7, 'corpo', 'Alcancei mais longe', false], [3, 'vida', 'Vesti a camisa sozinho', true], [1, 'dor', 'Passei o dia sem dor', false]], 'renata' => [[3, 'vida', 'Tive mais disposição', false]]] as $k => $ms)
            foreach ($ms as [$d, $a, $t, $g]) $this->datar($c[$k]->marcos()->create(['area' => $a, 'texto' => $t, 'marcante' => $g]), now()->subDays($d)->setTime(8, 42));
        foreach (['lucia' => [['Subir a escada sem parar', [15 => 2, 8 => 5]], ['Brincar no chão com as crianças', [4 => 3]]], 'osvaldo' => [['Me vestir sem ajuda', [12 => 3, 5 => 6, 1 => 8]]]] as $k => $ms) foreach ($ms as [$t, $ns]) {
            $m = $c[$k]->metas()->create(['texto' => $t]); $this->datar($m, now()->subDays(array_key_first($ns))); foreach ($ns as $d => $n) $this->datar($m->notas()->create(['nota' => $n]), now()->subDays($d)); }
        foreach ([9, 6, 3] as $d) $this->datar($c['lucia']->pausas()->create(['segundos' => 180]), now()->subDays($d)->setTime(15, 10));
        // Textos gerais de bem-estar. Três aprovados para a demonstração; os outros esperam a leitura da clínica.
        foreach ([['Levante um pouco a cada hora', 'Ficar muito tempo na mesma posição cansa as costas. Levante, caminhe até a cozinha e volte.', 'clock', 1], ['Deixe o caminho livre', 'Tapete solto e fio no chão derrubam muita gente. Prenda ou tire do caminho, principalmente à noite.', 'house', 1], ['Aproxime a tela dos olhos', 'Em vez de baixar a cabeça para o celular, suba o celular até a altura do rosto.', 'eye', 1],
            ['Use as pernas para pegar peso', 'Chegue perto do objeto, dobre os joelhos e mantenha a carga junto do corpo.', 'dumbbell', 0], ['Combine um horário', 'Treino com hora marcada acontece mais. Escolha um momento calmo do dia e deixe o celular avisar.', 'calendar-days', 0], ['Luz acesa no caminho do banheiro', 'Uma luz fraca durante a noite ajuda a enxergar o caminho e evita tropeços.', 'lightbulb', 0], ['Respire durante o esforço', 'Solte o ar na hora de fazer força. Prender a respiração deixa o movimento mais pesado.', 'activity', 0]] as [$t, $tx, $i, $ok])
            Dica::create(['titulo' => $t, 'texto' => $tx, 'icone' => isset(config('icones')[$i]) ? $i : 'info', 'aprovada_em' => $ok ? now() : null, 'aprovada_por' => $ok ? $inglid->id : null]);
        foreach ([['osvaldo', 'braco', 'Posso subir mais ou paro aqui?', null, 0, $rafael], ['lucia', 'sentar', 'Meu joelho está indo para dentro?', ['ajustar', 'Está quase lá. Afaste um pouco mais os pés e desça contando até três.'], 2, $inglid]] as [$k, $d, $t, $r, $dias, $p]) { // o vídeo é do boneco 3D, não é de ninguém
            $arq = 'duvidas/'.Str::uuid().'.mp4'; Storage::disk('local')->put($arq, file_get_contents(__DIR__."/videos/$d.mp4"));
            $this->datar(DuvidaVideo::create(['cliente_id' => $c[$k]->id, 'exercicio_id' => $x[$d]->id, 'arquivo' => $arq, 'tipo' => 'video/mp4', 'texto' => $t, 'veredito' => $r[0] ?? null, 'resposta' => $r[1] ?? null, 'respondido_por' => $r ? $p->id : null, 'respondido_em' => $r ? now()->subHours(5) : null]), now()->subDays($dias)->subHours(2));
        }
        $quando = ['primeiro' => 12, 'medida' => 11, 'semana3' => 10, 'camera' => 2, 'graus10' => 7, 'hora' => 8, 'treinos10' => 1, 'marco' => 2];
        foreach ($c as $cli) { Medalhas::conferir($cli); foreach ($cli->medalhas as $m) $this->datar($m, now()->subDays($quando[$m->chave] ?? 1)); }
    }

    private function datar($m, Carbon $quando): void { $m->timestamps = false; $m->forceFill(['created_at' => $quando, 'updated_at' => $quando])->save(); $m->timestamps = true; }
}
