<?php
namespace Tests\Feature;

use App\Models\{Agendamento, Alerta, Cliente, Espera, Exercicio, Oferta, Pedido, Servico, User, Vaga};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

class ClinicaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 08:30'); // quarta, com o dia começando
        config(['clinica.demo' => true]);
        Storage::fake('local');
        $this->seed();
    }

    private function u(string $n): User { return User::where('email', "$n@exemplo.test")->firstOrFail(); }
    private function c(string $n): Cliente { return $this->u($n)->cliente; }
    private function app_(string $n) { return $this->actingAs($this->u($n), 'cliente'); }
    private function painel(string $n) { return $this->actingAs($this->u($n), 'web'); }

    public function test_todas_as_telas_abrem(): void
    {
        $this->get('/')->assertOk(); $this->get('/apresentacao')->assertOk();
        foreach (['lucia', 'camila', 'sonia', 'marcos'] as $n) foreach (['', '/agenda', '/exercicios', '/corpo', '/ficha', '/jornada', '/medir', '/novidades'] as $t) $this->app_($n)->get("/app$t")->assertOk();
        $this->app_('lucia')->get('/app/treino')->assertOk();
        $id = $this->c('lucia')->id;
        foreach (['', '/agenda', '/encaixes', '/radar', '/clientes', '/exercicios', "/clientes/$id", "/clientes/$id/treino", '/novidades'] as $t) $this->painel('inglid')->get("/painel$t")->assertOk();
    }

    public function test_sem_entrar_ninguem_ve_nada(): void
    {
        foreach (['/app', '/app/ficha', '/painel', '/painel/clientes'] as $t) $this->get($t)->assertRedirect('/');
    }

    public function test_cliente_nao_entra_no_painel_nem_mexe_no_horario_de_outro(): void
    {
        $this->painel('lucia')->get('/painel')->assertRedirect('/');
        $a = $this->c('marcos')->agendamentos()->futuros()->first();
        $this->app_('lucia')->post("/app/agenda/{$a->id}/desmarcar")->assertNotFound();
        $this->assertNotSame('desmarcado', $a->fresh()->estado);
    }

    public function test_recepcao_nao_ve_saude(): void
    {
        $c = $this->c('lucia');
        $this->painel('bia')->get("/painel/clientes/{$c->id}")->assertOk()->assertDontSee('Pressão alta')->assertDontSee('joelho')->assertDontSee('quadríceps');
        $this->painel('bia')->get('/painel')->assertOk()->assertDontSee('Dor 7')->assertDontSee('dor em alerta');
        $this->painel('bia')->get("/painel/clientes/{$c->id}/treino")->assertForbidden();
        $this->painel('bia')->post("/painel/clientes/{$c->id}/evolucao", ['texto' => 'x'])->assertForbidden();
    }

    public function test_profissional_so_ve_os_proprios_clientes(): void
    {
        $this->painel('rafael')->get('/painel/clientes/'.$this->c('lucia')->id)->assertNotFound();
        $this->painel('rafael')->get('/painel/clientes/'.$this->c('marcos')->id)->assertOk();
    }

    public function test_dados_de_saude_ficam_embaralhados_no_banco(): void
    {
        $this->assertStringNotContainsString('Pressão', DB::table('clientes')->where('id', $this->c('lucia')->id)->value('restricoes'));
    }

    public function test_dor_alta_ou_que_sobe_avisa_a_equipe(): void
    {
        $c = $this->c('lucia');
        $this->app_('lucia')->postJson('/app/corpo', ['regiao' => 'joelho_d', 'nota' => 4])->assertJson(['alerta' => false]);
        $this->app_('lucia')->postJson('/app/corpo', ['regiao' => 'joelho_d', 'nota' => 7])->assertJson(['alerta' => true]);
        $this->app_('lucia')->postJson('/app/corpo', ['regiao' => 'joelho_d', 'nota' => 9])->assertJson(['alerta' => true]);
        $this->assertSame(1, $c->alertas()->whereNull('resolvido_em')->count(), 'um aviso por região');
        $this->app_('lucia')->postJson('/app/corpo', ['regiao' => 'lombar', 'nota' => 1])->assertJson(['alerta' => false]);
        $this->app_('lucia')->postJson('/app/corpo', ['regiao' => 'lombar', 'nota' => 4])->assertJson(['alerta' => true]);
        $this->app_('lucia')->postJson('/app/corpo', ['regiao' => 'lombar', 'nota' => 11])->assertUnprocessable();
        $al = $c->alertas()->latest('id')->first();
        $this->painel('inglid')->post("/painel/alertas/{$al->id}/resolver", ['conduta' => 'Liguei e orientei repouso.']);
        $this->assertNotNull($al->fresh()->resolvido_em);
    }

    public function test_encaixe_do_comeco_ao_fim(): void
    {
        $a = Agendamento::where('cliente_id', $this->c('marcos')->id)->whereDate('inicio', today())->whereHas('servico', fn ($q) => $q->where('nome', 'Fisioterapia'))->firstOrFail();
        $this->painel('inglid')->post("/painel/agenda/{$a->id}/estado", ['estado' => 'desmarcado']);
        $v = Vaga::firstOrFail();
        $o = Oferta::where('vaga_id', $v->id)->get();
        $this->assertSame([$this->c('lucia')->id], $o->pluck('cliente_id')->all(), 'à tarde só a Lúcia serve; a Sônia quer manhã');
        $this->app_('camila')->post("/app/ofertas/{$o[0]->id}/aceitar")->assertNotFound();
        $this->app_('lucia')->get('/app')->assertSee('Surgiu uma vaga');
        $this->app_('lucia')->post("/app/ofertas/{$o[0]->id}/aceitar");
        $this->assertSame('reservada', $v->fresh()->estado);
        $this->painel('inglid')->post("/painel/vagas/{$v->id}/confirmar");
        $this->painel('inglid')->post("/painel/vagas/{$v->id}/confirmar"); // dois toques
        $this->assertSame(1, Agendamento::ativos()->where('inicio', $v->inicio)->where('profissional_id', $v->profissional_id)->count());
        $this->assertFalse((bool) Espera::where('cliente_id', $this->c('lucia')->id)->value('ativa'));
    }

    public function test_so_o_primeiro_fica_com_a_vaga(): void
    {
        Espera::where('cliente_id', $this->c('sonia')->id)->update(['periodo' => 'qualquer']);
        $a = Agendamento::where('cliente_id', $this->c('marcos')->id)->whereDate('inicio', today())->whereHas('servico', fn ($q) => $q->where('nome', 'Fisioterapia'))->firstOrFail();
        $this->painel('inglid')->post("/painel/agenda/{$a->id}/estado", ['estado' => 'desmarcado']);
        [$x, $y] = Oferta::orderBy('id')->get();
        $this->app_('lucia')->post("/app/ofertas/{$x->id}/aceitar");
        $this->app_('sonia')->post("/app/ofertas/{$y->id}/aceitar")->assertSessionHasErrors();
        $this->assertSame($this->c('lucia')->id, Vaga::first()->cliente_id);
        $this->painel('inglid')->post('/painel/vagas/'.Vaga::first()->id.'/liberar');
        $this->assertSame('oferecida', $y->fresh()->estado);
        $this->assertSame('recusada', $x->fresh()->estado);
    }

    public function test_pedir_e_remarcar(): void
    {
        $c = $this->c('lucia'); $a = $c->agendamentos()->futuros()->first(); $n = $c->agendamentos()->count();
        $dias = $this->app_('lucia')->getJson("/app/agenda/horarios?servico={$a->servico_id}&remarcar={$a->id}")->assertOk()->json('dias');
        $dia = collect($dias)->last(fn ($d) => $d['horas']);
        $envio = ['servico_id' => $a->servico_id, 'remarcar' => $a->id, 'dia' => $dia['data'], 'hora' => $dia['horas'][0]];
        $this->app_('lucia')->post('/app/agenda/pedir', ['hora' => '03:00'] + $envio)->assertSessionHasErrors();
        $this->app_('lucia')->post('/app/agenda/pedir', $envio)->assertSessionHasNoErrors();
        $this->assertSame('marcado', $a->fresh()->estado, 'o antigo vale até a resposta');
        $p = Pedido::firstOrFail();
        $this->painel('inglid')->post("/painel/pedidos/{$p->id}/aprovar"); $this->painel('inglid')->post("/painel/pedidos/{$p->id}/aprovar");
        $this->assertSame('desmarcado', $a->fresh()->estado);
        $this->assertSame($n + 1, $c->agendamentos()->count());
    }

    public function test_nao_marca_dois_no_mesmo_horario(): void
    {
        $a = Agendamento::where('profissional_id', $this->u('inglid')->id)->futuros()->whereDate('inicio', '>', today())->first();
        $this->painel('inglid')->post('/painel/agenda', ['cliente_id' => $this->c('sonia')->id, 'profissional_id' => $a->profissional_id, 'servico_id' => Servico::first()->id, 'dia' => $a->inicio->toDateString(), 'hora' => $a->inicio->format('H:i')])->assertSessionHasErrors();
    }

    public function test_sessao_do_pacote_conta_uma_vez(): void
    {
        $c = $this->c('osvaldo'); $a = $c->agendamentos()->whereDate('inicio', today())->first(); $antes = $c->sessoes_usadas;
        foreach ([1, 2] as $_) $this->painel('inglid')->post("/painel/agenda/{$a->id}/estado", ['estado' => 'concluido']);
        $this->assertSame($antes + 1, $c->fresh()->sessoes_usadas);
        $this->painel('inglid')->post("/painel/agenda/{$a->id}/estado", ['estado' => 'faltou']);
        $this->assertSame($antes, $c->fresh()->sessoes_usadas);
    }

    public function test_treino_montado_chega_e_volta(): void
    {
        $c = $this->c('sonia'); $ex = Exercicio::firstOrFail();
        $item = ['exercicio_id' => $ex->id, 'series' => 2, 'repeticoes' => 8, 'segundos' => 0, 'descanso' => 20, 'recado' => 'Com calma'];
        $this->painel('inglid')->post("/painel/clientes/{$c->id}/treino", ['titulo' => 'Quadril', 'itens' => [$item]])->assertSessionHasNoErrors();
        $this->app_('sonia')->get('/app/exercicios')->assertSee('Quadril')->assertSee('Com calma');
        $p = $c->fresh()->plano;
        $this->app_('sonia')->postJson('/app/treino', ['plano_id' => $p->id, 'feitos' => 1, 'segundos' => 200, 'interrompido' => false, 'regiao' => 'gluteo_e', 'nota' => 8, 'momento' => 'depois', 'duvida' => 'Posso repetir amanhã?'])->assertJson(['alerta' => true]);
        $this->app_('sonia')->get('/app/treino')->assertRedirect('/app/exercicios'); $this->app_('sonia')->get('/app')->assertSee('Treino em pausa');
        $this->painel('inglid')->get("/painel/clientes/{$c->id}")->assertSee('Posso repetir amanhã?')->assertSee('Dor 8 de 10');
        $this->painel('inglid')->post('/painel/alertas/'.$c->alertas()->first()->id.'/resolver', ['conduta' => 'Orientada por telefone.']);
        $this->app_('sonia')->get('/app/treino')->assertOk();
        $this->app_('lucia')->postJson('/app/treino', ['plano_id' => $p->id, 'feitos' => 1, 'segundos' => 9, 'interrompido' => false])->assertUnprocessable();
    }

    public function test_video_gravado_so_aparece_para_quem_recebeu(): void
    {
        $c = $this->c('lucia');
        $f = UploadedFile::fake()->create('a.mp4', 40, 'video/mp4');
        $this->painel('inglid')->post('/painel/exercicios', ['video' => $f, 'nome' => 'Do seu jeito', 'como' => 'Devagar.', 'cliente_id' => $c->id, 'series' => 2, 'repeticoes' => 6])->assertSessionHasNoErrors();
        $e = Exercicio::latest('id')->first();
        $this->app_('lucia')->get('/app/exercicios')->assertSee('Do seu jeito');
        $this->app_('lucia')->get("/midia/exercicio/{$e->id}")->assertOk();
        auth('web')->logout();
        $this->app_('marcos')->get("/midia/exercicio/{$e->id}")->assertNotFound();
        $this->painel('rafael')->get("/midia/exercicio/{$e->id}")->assertNotFound();
    }

    public function test_sem_autorizar_nao_usa(): void
    {
        $this->c('lucia')->update(['consentimento_versao' => null]);
        $this->app_('lucia')->get('/app')->assertRedirect('/app/consentimento');
        $this->app_('lucia')->get('/app/consentimento')->assertOk();
        $this->app_('lucia')->post('/app/consentimento', ['aceito' => 1])->assertRedirect('/app');
        $this->app_('lucia')->get('/app')->assertOk();
    }

    public function test_com_demo_desligado_os_atalhos_somem(): void
    {
        config(['clinica.demo' => false]);
        $this->get('/')->assertDontSee('Entrar na demonstração'); $this->get('/apresentacao')->assertNotFound();
        $this->post('/demo/entrar/'.$this->u('inglid')->id)->assertNotFound(); $this->post('/demo/reiniciar')->assertNotFound();
    }

    public function test_medida_de_movimento_guarda_compara_e_respeita_limite(): void
    {
        $this->app_('lucia')->postJson('/app/medidas', ['movimento' => 'joelho', 'lado' => 'd', 'graus' => 112, 'modo' => 'manual'])->assertOk()->assertJson(['graus' => 112, 'anterior' => 108]);
        $this->app_('lucia')->postJson('/app/medidas', ['movimento' => 'joelho', 'lado' => 'e', 'graus' => 999, 'modo' => 'sensor'])->assertJson(['graus' => 145, 'anterior' => null]);
        $this->app_('lucia')->postJson('/app/medidas', ['movimento' => 'pescoco', 'lado' => 'd', 'graus' => 10, 'modo' => 'manual'])->assertStatus(422);
        $this->app_('lucia')->postJson('/app/medidas', ['movimento' => 'joelho', 'lado' => 'd', 'graus' => 0, 'modo' => 'manual'])->assertStatus(422);
        $this->painel('inglid')->get('/painel/clientes/'.$this->c('lucia')->id)->assertSee('de 88° para 112°');
    }

    public function test_versao_leve_fica_registrada_e_aparece_no_resumo(): void
    {
        $c = $this->c('lucia');
        $this->app_('lucia')->postJson('/app/treino', ['plano_id' => $c->plano->id, 'feitos' => 4, 'segundos' => 400, 'interrompido' => false, 'leve' => true])->assertOk();
        $this->assertTrue($c->treinos()->latest('id')->first()->leve);
        $this->painel('inglid')->get("/painel/clientes/{$c->id}")->assertSee('1 na versão leve');
    }

    public function test_objetivo_so_fecha_com_o_profissional(): void
    {
        $c = $this->c('lucia'); $u = "/painel/clientes/{$c->id}/objetivo";
        $this->painel('rafael')->post($u)->assertNotFound(); $this->assertNull($c->fresh()->objetivo_em);
        $this->painel('inglid')->post($u)->assertRedirect(); $this->assertNotNull($c->fresh()->objetivo_em);
        $this->app_('lucia')->get('/app/jornada')->assertSee('Você chegou lá');
        $this->painel('inglid')->post($u); $this->assertNull($c->fresh()->objetivo_em);
    }

    public function test_radar_e_resumo_respeitam_quem_pode_ver(): void
    {
        $rec = User::where('papel', 'recepcao')->firstOrFail();
        $this->painel('rafael')->get('/painel/radar')->assertForbidden(); $this->actingAs($rec, 'web')->get('/painel/radar')->assertForbidden();
        $this->painel('inglid')->get('/painel/radar')->assertOk()->assertSee('Sônia Barros')->assertSee('Nada marcado');
        $this->actingAs($rec, 'web')->get('/painel')->assertOk()->assertDontSee('Próximo atendimento');
        $this->actingAs($rec, 'web')->post('/painel/clientes/'.$this->c('lucia')->id.'/objetivo')->assertForbidden();
    }

    public function test_camera_guarda_so_o_numero_de_repeticoes(): void
    {
        $c = $this->c('osvaldo'); $d = ['plano_id' => $c->plano->id, 'feitos' => 2, 'segundos' => 300, 'interrompido' => false];
        $this->app_('osvaldo')->postJson('/app/treino', $d + ['camera' => 24])->assertOk();
        $this->assertSame(24, (int) $c->treinos()->latest('id')->first()->camera);
        $this->painel('inglid')->get("/painel/clientes/{$c->id}")->assertSee('24 repetições contadas pela câmera');
        $this->app_('osvaldo')->postJson('/app/treino', $d + ['camera' => -1])->assertStatus(422);
    }

    public function test_nenhuma_tela_pode_enviar_dados_para_fora(): void
    {
        $this->assertStringContainsString("connect-src 'self'", $this->app_('lucia')->get('/app/treino')->headers->get('Content-Security-Policy'));
        $v = file_get_contents(public_path('camera/vision.js')); $this->assertStringNotContainsString('odml.pa.googleapis.com', $v); $this->assertStringContainsString('flush(t,e){this.i=[];return', $v);
    }
}
