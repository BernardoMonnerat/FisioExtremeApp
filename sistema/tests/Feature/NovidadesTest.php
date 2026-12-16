<?php
namespace Tests\Feature;

use App\Models\{Cliente, Dica, DuvidaVideo, Exercicio, Marco, User};
use App\Regras\{Medalhas, Mes, Retrospectiva, Sugestao};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

class NovidadesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp(); Carbon::setTestNow('2026-12-16 08:30'); config(['clinica.demo' => true]); Storage::fake('local'); $this->seed();
    }

    private function u(string $n): User { return User::where('email', "$n@exemplo.test")->firstOrFail(); }
    private function c(string $n): Cliente { return $this->u($n)->cliente; }
    private function app_(string $n) { return $this->actingAs($this->u($n), 'cliente'); }
    private function painel(string $n) { return $this->actingAs($this->u($n), 'web'); }

    public function test_telas_novas_abrem_para_todos_os_casos(): void
    {
        $x = Exercicio::where('desenho', 'ponte')->value('id');
        foreach (['lucia', 'camila', 'sonia', 'marcos', 'osvaldo'] as $n) foreach (['', '/exercicios', '/diario', '/conquistas', '/dicas', "/duvida/$x", '/jornada'] as $t) $this->app_($n)->get("/app$t")->assertOk();
        $this->app_('lucia')->get('/app/pausa')->assertOk(); $this->app_('lucia')->get('/app/retrospectiva?mes=2026-12')->assertOk()->assertSee('Dezembro');
        $this->app_('camila')->get('/app/retrospectiva?mes=2026-12')->assertRedirect('/app/conquistas'); $this->app_('lucia')->get('/app/retrospectiva?mes=2027-05')->assertRedirect('/app/conquistas'); $this->app_('lucia')->get('/app/retrospectiva?mes=abc')->assertOk();
        foreach (['/videos', '/dicas', '/mes', '/mes?mes=2026-11', '/mes?mes=lixo', '/exercicios', '/clinica', '/clientes/'.$this->c('lucia')->id, '/clientes/'.$this->c('lucia')->id.'/treino'] as $t) $this->painel('inglid')->get("/painel$t")->assertOk();
    }

    public function test_biblioteca_tem_todos_os_exercicios_e_importar_nao_repete(): void
    {
        $this->assertSame(65, Exercicio::whereNull('cliente_id')->count()); Exercicio::where('desenho', 'gato')->update(['pausa' => true]); Exercicio::importar();
        $this->assertSame(65, Exercicio::whereNull('cliente_id')->count()); $this->assertTrue(Exercicio::where('desenho', 'gato')->first()->pausa); // a escolha da clínica fica
    }

    public function test_fim_do_treino_guarda_esforco_melhoras_e_marco_uma_vez_so(): void
    {
        $c = $this->c('davi'); $c->marcos()->delete(); $c->medalhas()->delete(); $t = $c->treinos()->latest('id')->first(); $t->update(['esforco' => null]);
        $d = ['esforco' => 'dificil', 'melhoras' => [['area' => 'corpo', 'texto' => 'Estou mais solto'], ['area' => 'dor', 'texto' => 'Doeu menos hoje']], 'marco' => 'Corri até a esquina', 'marco_area' => 'vida'];
        $r = $this->app_('davi')->postJson("/app/treino/{$t->id}/fim", $d)->assertOk(); $this->assertSame(3, $r['melhoras']); $this->assertContains('primeiro', array_column($r['medalhas'], 'chave')); $this->assertContains('marco', array_column($r['medalhas'], 'chave'));
        $r = $this->app_('davi')->postJson("/app/treino/{$t->id}/fim", $d)->assertOk(); $this->assertSame([], $r['medalhas']); $this->assertSame(3, $c->marcos()->count()); $this->assertSame('dificil', $t->fresh()->esforco);
        $this->assertStringNotContainsString('esquina', DB::table('marcos')->where('cliente_id', $c->id)->where('marcante', true)->value('texto')); // cifrado no banco
        $this->app_('lucia')->postJson("/app/treino/{$t->id}/fim", $d)->assertNotFound();
        $this->app_('davi')->postJson("/app/treino/{$t->id}/fim", ['esforco' => 'nada'])->assertUnprocessable();
        $this->painel('rafael')->get("/painel/clientes/{$c->id}")->assertOk()->assertSee('Corri até a esquina')->assertSee('difícil'); $this->painel('bia')->get("/painel/clientes/{$c->id}")->assertDontSee('Corri até a esquina');
    }

    public function test_terminar_o_treino_devolve_o_numero_dele(): void
    {
        $c = $this->c('lucia'); $r = $this->app_('lucia')->postJson('/app/treino', ['plano_id' => $c->plano->id, 'feitos' => 4, 'total' => 4, 'nota' => 2, 'regiao' => 'joelho_d', 'segundos' => 600, 'interrompido' => false]);
        $r->assertOk(); $this->assertSame($c->treinos()->latest('id')->value('id'), $r['treino']);
    }

    public function test_metas_sao_da_pessoa_e_tem_limite_de_tres(): void
    {
        $m = $this->c('lucia')->metas()->first(); $this->app_('osvaldo')->post("/app/metas/{$m->id}/nota", ['nota' => 9])->assertNotFound(); $this->app_('osvaldo')->post("/app/metas/{$m->id}/alcancar")->assertNotFound();
        $this->app_('lucia')->post('/app/metas', ['texto' => 'Dormir bem', 'nota' => 4]); $this->app_('lucia')->post('/app/metas', ['texto' => 'Outra', 'nota' => 4])->assertSessionHasErrors(); $this->assertSame(3, $this->c('lucia')->metas()->count());
        $this->app_('lucia')->post("/app/metas/{$m->id}/alcancar")->assertSessionHas('festa'); $this->assertTrue($this->c('lucia')->medalhas()->where('chave', 'meta')->exists()); $this->assertSame(10, $m->fresh()->nota());
        $x = Marco::where('cliente_id', $this->c('lucia')->id)->first(); $this->app_('osvaldo')->post("/app/marcos/{$x->id}/apagar")->assertNotFound();
    }

    public function test_video_de_duvida_so_abre_para_quem_cuida(): void
    {
        $x = Exercicio::where('desenho', 'ponte')->first(); $mp4 = fn () => new UploadedFile(database_path('seeders/videos/braco.mp4'), 'v.mp4', null, null, true);
        $this->app_('lucia')->post("/app/duvida/{$x->id}", ['video' => $mp4(), 'texto' => 'Assim?'])->assertSessionHas('ok')->assertSessionHasNoErrors(); $v = DuvidaVideo::latest('id')->first();
        $this->app_('lucia')->post("/app/duvida/{$x->id}", ['video' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('video');
        $this->app_('lucia')->get("/midia/video/{$v->id}")->assertOk(); auth('cliente')->logout(); $this->app_('osvaldo')->get("/midia/video/{$v->id}")->assertNotFound(); auth('cliente')->logout();
        $this->painel('bia')->get('/painel/videos')->assertForbidden(); $this->painel('bia')->get("/midia/video/{$v->id}")->assertNotFound(); $this->painel('rafael')->get("/midia/video/{$v->id}")->assertNotFound();
        $this->painel('rafael')->post("/painel/videos/{$v->id}", ['veredito' => 'certo'])->assertNotFound(); $this->painel('inglid')->post("/painel/videos/{$v->id}", ['veredito' => 'ajustar'])->assertSessionHasErrors('resposta');
        $this->painel('inglid')->post("/painel/videos/{$v->id}", ['veredito' => 'ajustar', 'resposta' => 'Suba menos.'])->assertSessionHasNoErrors(); $this->app_('lucia')->get('/app')->assertSee('respondeu seu vídeo');
        $this->app_('lucia')->get("/app/duvida/{$x->id}")->assertSee('Suba menos.'); $this->app_('lucia')->get('/app')->assertDontSee('respondeu seu vídeo');
        $arq = $v->arquivo; Carbon::setTestNow(now()->addDays(31)); DuvidaVideo::limpar(); Storage::disk('local')->assertMissing($arq); $this->assertSame('Suba menos.', $v->fresh()->resposta);
    }

    public function test_dica_so_aparece_depois_de_aprovada(): void
    {
        $d = Dica::whereNull('aprovada_em')->first(); $this->app_('lucia')->get('/app/dicas')->assertDontSee($d->titulo);
        $this->painel('bia')->post("/painel/dicas/{$d->id}", ['titulo' => 'x', 'texto' => 'y', 'acao' => 'aprovar'])->assertForbidden();
        $this->painel('rafael')->post("/painel/dicas/{$d->id}", ['titulo' => $d->titulo, 'texto' => $d->texto, 'acao' => 'aprovar'])->assertSessionHasNoErrors(); $this->app_('lucia')->get('/app/dicas')->assertSee($d->titulo);
        $this->painel('rafael')->post("/painel/dicas/{$d->id}", ['titulo' => $d->titulo, 'texto' => $d->texto, 'acao' => 'guardar']); $this->app_('lucia')->get('/app/dicas')->assertDontSee($d->titulo);
        $this->painel('rafael')->post('/painel/dicas', ['titulo' => 'Nova', 'texto' => 'Texto', 'acao' => 'aprovar'])->assertSessionHasNoErrors(); $this->assertTrue(Dica::aprovadas()->where('titulo', 'Nova')->exists());
    }

    public function test_sugestao_respeita_restricoes_dor_e_idade(): void
    {
        $nomes = fn ($s) => Exercicio::whereIn('id', array_column($s['itens'], 'id'))->pluck('desenho'); $posicoes = fn ($s) => Exercicio::whereIn('id', array_column($s['itens'], 'id'))->pluck('posicao');
        $l = Sugestao::para($this->c('lucia')); $this->assertEmpty($nomes($l)->intersect(['agachar', 'afundo', 'parede', 'degrau'])); $this->assertGreaterThanOrEqual(4, count($l['itens']));
        $this->assertEmpty($posicoes(Sugestao::para($this->c('renata')))->intersect(['deitado', 'de bruços'])); $this->assertSame(1, Sugestao::para($this->c('marcos'))['nivel']); // dor 7
        foreach (Cliente::all() as $c) { $s = Sugestao::para($c); $this->assertNotEmpty($s['itens']); $this->assertNotEmpty($s['porque']); foreach ($s['itens'] as $i) $this->assertTrue($i['r'] > 0 || $i['t'] > 0); }
        $this->painel('rafael')->getJson('/painel/clientes/'.$this->c('lucia')->id.'/sugestao')->assertNotFound(); $this->painel('bia')->getJson('/painel/clientes/'.$this->c('lucia')->id.'/sugestao')->assertForbidden();
    }

    public function test_pausa_desafio_e_resumo_do_mes(): void
    {
        $this->app_('lucia')->postJson('/app/pausa', ['segundos' => 180])->assertOk(); $this->app_('lucia')->postJson('/app/pausa', ['segundos' => 5])->assertUnprocessable();
        $this->assertSame(['feitos' => 9, 'meta' => 12, 'faltam' => 3, 'resta' => 15], Medalhas::desafio($this->c('lucia')));
        $this->painel('rafael')->get('/painel/mes')->assertForbidden(); $m = Mes::de(now()->startOfMonth()); $this->assertTrue($m['atual']); $this->assertSame("2026-11", $m["mes_antes"]->format("Y-m")); $this->assertGreaterThan(0, $m['agora']['entrou']);
        $r = Retrospectiva::de($this->c('lucia'), now()->startOfMonth()); $this->assertSame(9, $r['treinos']); $this->assertSame(3, $r['dor']['para']);
        $this->painel('rafael')->postJson('/painel/exercicios/'.($x = Exercicio::where('desenho', 'ponte')->first())->id.'/pausa')->assertOk()->assertJson(['pausa' => ! $x->pausa]);
    }

    public function test_copia_dos_dados_traz_o_que_e_novo(): void
    {
        $rota = collect(app('router')->getRoutes())->map->uri()->first(fn ($u) => str_contains($u, 'dados')); $this->assertNotNull($rota);
        $html = $this->app_('lucia')->get('/'.$rota)->assertOk()->getContent(); foreach (['Subi a escada de casa sem parar no meio', 'Brincar no chão com as crianças', 'Meu joelho está indo para dentro?'] as $t) $this->assertStringContainsString($t, $html);
    }
}
