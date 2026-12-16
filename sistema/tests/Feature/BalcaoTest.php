<?php
namespace Tests\Feature;

use App\Http\Controllers\ClinicaController;
use App\Models\{Acesso, Agendamento, Ajuste, Avaliacao, Bloqueio, Cliente, Foto, Interessado, Servico, User, Venda};
use App\Regras\{Chamada, Horarios, Mensagens, Pix};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Funções da recepção e da direção. */
class BalcaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 08:30');
        config(['clinica.demo' => true]); Storage::fake('local'); $this->seed();
    }

    private function u(string $n): User { return User::where('email', "$n@exemplo.test")->firstOrFail(); }
    private function c(string $n): Cliente { return $this->u($n)->cliente; }
    private function app_(string $n) { return $this->actingAs($this->u($n), 'cliente'); }
    private function painel(string $n) { return $this->actingAs($this->u($n), 'web'); }
    private function pedido(array $mais = []): array { return $mais + ['servico_id' => Servico::where('nome', 'Pilates')->value('id'), 'dia' => '2026-12-18', 'hora' => '11:00', 'nome' => 'Nina Reis', 'telefone' => '(22) 90000-0001', 'aceito' => 1]; }

    public function test_telas_novas_abrem_para_quem_pode(): void
    {
        $id = $this->c('lucia')->id; $s = $this->c('lucia')->agendamentos()->where('estado', 'concluido')->first()->id;
        $this->get('/agendar')->assertOk();
        foreach (['/interessados', '/mensagens', '/clinica', '/acessos', '/tv', '/tv/chamadas', "/clientes/$id/dados", "/clientes/$id/relatorio", "/agenda/$s/declaracao", '/radar', "/clientes/$id"] as $t) $this->painel('inglid')->get("/painel$t")->assertOk();
        foreach (['/interessados', '/mensagens', '/tv', "/agenda/$s/declaracao", "/clientes/$id"] as $t) $this->painel('bia')->get("/painel$t")->assertOk();
        foreach (['/clinica', '/acessos', "/clientes/$id/dados", "/clientes/$id/relatorio", '/radar'] as $t) $this->painel('bia')->get("/painel$t")->assertForbidden();
        foreach (['/interessados', '/mensagens', '/clinica', '/acessos'] as $t) $this->painel('rafael')->get("/painel$t")->assertForbidden();
        $this->painel('rafael')->get("/painel/clientes/$id/relatorio")->assertNotFound();
        $this->painel('rafael')->get("/painel/agenda/$s/declaracao")->assertNotFound();
        $this->app_('lucia')->get('/app/meus-dados')->assertOk()->assertDontSee('quadríceps'); $this->app_('lucia')->get("/app/agenda/$s/declaracao")->assertOk(); $this->app_('marcos')->get("/app/agenda/$s/declaracao")->assertNotFound();
    }

    public function test_pedido_da_pagina_reserva_o_horario_e_vira_cliente(): void
    {
        $this->post('/agendar', $this->pedido())->assertRedirect('/agendar')->assertSessionHas('pedido');
        $i = Interessado::where('nome', 'Nina Reis')->firstOrFail(); $s = Servico::find($i->servico_id);
        $this->assertSame('site', $i->canal);
        $this->assertFalse(collect(Horarios::livres($i->profissional_id, $s, $i->inicio))->contains(fn ($h) => $h->equalTo($i->inicio)));
        $this->painel('bia')->post('/painel/agenda', ['cliente_id' => $this->c('lucia')->id, 'profissional_id' => $i->profissional_id, 'servico_id' => $s->id, 'dia' => '2026-12-18', 'hora' => '11:00'])->assertSessionHasErrors();
        $this->painel('bia')->post("/painel/interessados/{$i->id}/cliente", ['email' => 'nina@exemplo.test', 'servico_id' => $s->id, 'profissional_id' => $i->profissional_id])->assertSessionHasNoErrors()->assertSessionHas('senha');
        $a = $this->c('nina')->agendamentos()->firstOrFail();
        $this->assertSame('2026-12-18 11:00', $a->inicio->format('Y-m-d H:i')); $this->assertSame('agendado', $i->fresh()->etapa);
        $this->painel('bia')->post("/painel/interessados/{$i->id}/cliente", ['email' => 'outra@exemplo.test', 'servico_id' => $s->id, 'profissional_id' => $i->profissional_id])->assertSessionHasErrors();
        $this->assertSame(1, Agendamento::where('inicio', $a->inicio)->where('cliente_id', $a->cliente_id)->count());
    }

    public function test_pagina_publica_barra_robo_horario_ocupado_e_pedido_duplo(): void
    {
        $n = Interessado::count();
        $this->post('/agendar', $this->pedido(['empresa' => 'x'])); $this->assertSame($n, Interessado::count());
        $this->post('/agendar', $this->pedido(['hora' => '12:00']))->assertSessionHasErrors();
        $this->post('/agendar', $this->pedido(['telefone' => '123']))->assertSessionHasErrors('telefone');
        $this->post('/agendar', $this->pedido()); $this->post('/agendar', $this->pedido(['hora' => '10:00', 'telefone' => '+55 22 90000-0001']));
        $this->assertSame($n + 1, Interessado::count()); $this->assertSame('10:00', Interessado::where('nome', 'Nina Reis')->first()->inicio->format('H:i'));
    }

    public function test_email_de_cliente_antigo_pede_conferencia(): void
    {
        $i = Interessado::where('nome', 'Helena Duarte')->first(); $d = ['email' => 'lucia@exemplo.test', 'servico_id' => $i->servico_id, 'profissional_id' => $i->profissional_id];
        $this->painel('bia')->post("/painel/interessados/{$i->id}/cliente", $d)->assertSessionHasErrors(); $this->assertSame('novo', $i->fresh()->etapa);
        $this->painel('bia')->post("/painel/interessados/{$i->id}/cliente", $d + ['ja_cliente' => 1])->assertSessionHasNoErrors(); $this->assertSame($this->c('lucia')->id, $i->fresh()->cliente_id);
    }

    public function test_encerrar_exige_motivo_e_solta_o_horario(): void
    {
        $i = Interessado::where('nome', 'Helena Duarte')->first();
        $this->painel('bia')->post("/painel/interessados/{$i->id}", ['etapa' => 'perdido'])->assertSessionHasErrors('motivo_perda');
        $this->painel('bia')->post("/painel/interessados/{$i->id}", ['etapa' => 'perdido', 'motivo_perda' => 'Desistiu'])->assertSessionHasNoErrors();
        $this->assertNull($i->fresh()->inicio);
    }

    public function test_dia_fechado_e_grade_valem_para_todos(): void
    {
        $g = $this->u('inglid'); $s = Servico::first(); $dia = Carbon::parse('2026-12-21');
        $this->assertNotEmpty(Horarios::livres($g->id, $s, $dia));
        $this->painel('inglid')->post("/painel/clinica/grade/{$g->id}", ['g' => [1 => [9, 11, null, null], 2 => [8, 12, 13, 19], 3 => [], 4 => [], 5 => []]])->assertSessionHasNoErrors();
        $this->assertSame(['09:00', '10:00'], array_map(fn ($h) => $h->format('H:i'), Horarios::livres($g->id, $s, $dia)));
        $this->painel('inglid')->post("/painel/clinica/grade/{$g->id}", ['g' => [1 => [11, 9, null, null]]])->assertSessionHasErrors();
        $this->painel('bia')->post('/painel/bloqueios', ['de' => '2026-12-21', 'ate' => '2026-12-22', 'motivo' => 'Recesso'])->assertSessionHasNoErrors();
        $this->assertSame([], Horarios::livres($g->id, $s, $dia)); $this->assertSame([], Horarios::publicos($s, $dia));
        $this->painel('bia')->post('/painel/agenda', ['cliente_id' => $this->c('sonia')->id, 'profissional_id' => $g->id, 'servico_id' => $s->id, 'dia' => '2026-12-21', 'hora' => '09:00'])->assertSessionHasErrors();
        $this->painel('rafael')->post('/painel/bloqueios', ['de' => '2026-12-21', 'ate' => '2026-12-22'])->assertForbidden();
        $this->painel('inglid')->get('/painel/radar')->assertOk();
    }

    public function test_chegada_e_chamada_na_tv(): void
    {
        $this->assertSame('Maria S.', Chamada::nome('Maria da Silva e Souza'));
        $a = $this->c('paulo')->agendamentos()->whereDate('inicio', '2026-12-16')->first(); // 8h, em andamento
        $this->app_('paulo')->post("/app/agenda/{$a->id}/estado", ['estado' => 'chegou'])->assertSessionHasNoErrors(); $this->assertSame('chegou', $a->fresh()->estado);
        $longe = $this->c('lucia')->agendamentos()->futuros()->first(); $this->app_('lucia')->post("/app/agenda/{$longe->id}/estado", ['estado' => 'chegou'])->assertStatus(422);
        $this->painel('bia')->post("/painel/agenda/{$a->id}/chamar", ['sala' => 'Sala 1'])->assertSessionHasNoErrors();
        $r = $this->painel('bia')->getJson('/painel/tv/chamadas')->assertOk(); $this->assertSame('Paulo M.', $r->json('0.nome')); $r->assertDontSee('Menezes');
        $this->painel('rafael')->post("/painel/agenda/{$a->id}/chamar", ['sala' => 'Sala 1'])->assertNotFound();
    }

    public function test_mensagem_sai_uma_vez_e_nao_fala_de_saude(): void
    {
        $f = Mensagens::fila(); foreach (['lembrete', 'pagamento', 'retorno', 'aniversario'] as $t) $this->assertTrue($f->has($t), $t);
        $tudo = $f->flatten(1)->pluck('texto')->join(' '); $this->assertStringNotContainsString('{', $tudo); $this->assertDoesNotMatchRegularExpression('/joelho|lombar|\bdor\b/i', $tudo);
        $m = $f['pagamento']->first(); $this->painel('bia')->post('/painel/mensagens', ['chave' => $m->chave]);
        $this->assertFalse((Mensagens::fila()['pagamento'] ?? collect())->contains('chave', $m->chave));
        $this->painel('inglid')->post('/painel/clinica', ['msg_aniversario' => 'Viva, {nome}!'])->assertSessionHasNoErrors(); $this->assertSame('Viva, Camila!', Mensagens::fila()['aniversario']->first()->texto);
    }

    public function test_opiniao_vale_uma_vez_e_convida_todo_mundo(): void
    {
        $this->app_('lucia')->get('/app')->assertOk()->assertSee('Como foi a sessão');
        $this->app_('lucia')->post('/app/avaliar', ['nota' => 3, 'comentario' => 'Atrasou'])->assertSessionHas('google');
        $this->app_('lucia')->post('/app/avaliar', ['nota' => 9])->assertStatus(422); $this->assertSame(1, Avaliacao::where('cliente_id', $this->c('lucia')->id)->count());
        $this->painel('inglid')->get('/painel/radar')->assertSee('Atrasou');
    }

    public function test_venda_soma_sessoes_e_so_a_dona_corrige(): void
    {
        $c = $this->c('paulo'); $tot = $c->sessoes_total;
        $this->painel('bia')->post("/painel/clientes/{$c->id}/vendas", ['descricao' => 'Pacote de 10 sessões', 'sessoes' => 10, 'valor' => 'R$ 1.250,50', 'vence_em' => '2026-12-20'])->assertSessionHasNoErrors();
        $v = $c->vendas()->latest('id')->first(); $this->assertSame(125050, $v->centavos); $this->assertSame($tot + 10, $c->fresh()->sessoes_total);
        $this->app_('paulo')->get('/app/ficha')->assertSee('1.250,50'); $this->app_('lucia')->get('/app/ficha')->assertDontSee('1.250,50');
        $this->painel('bia')->post("/painel/vendas/{$v->id}/receber", ['forma' => 'pix']); $this->assertNotNull($v->fresh()->pago_em);
        $this->painel('bia')->post("/painel/vendas/{$v->id}/reabrir")->assertForbidden(); $this->painel('bia')->post("/painel/vendas/{$v->id}/cancelar")->assertSessionHasErrors();
        $this->painel('inglid')->post("/painel/vendas/{$v->id}/reabrir"); $this->painel('bia')->post("/painel/vendas/{$v->id}/cancelar")->assertSessionHasNoErrors(); $this->assertSame($tot, $c->fresh()->sessoes_total);
        $this->painel('rafael')->get('/painel/clientes/'.$this->c('marcos')->id)->assertOk()->assertDontSee('Pacotes e pagamentos');
    }

    public function test_codigo_pix_segue_o_padrao(): void
    {
        $this->assertSame('29B1', Pix::crc('123456789')); // valor de referência do CRC-16/CCITT-FALSE
        $v = Venda::where('centavos', 12000)->first(); $x = Pix::codigo($v); $p = []; $i = 0;
        while ($i < strlen($x)) { $n = (int) substr($x, $i + 2, 2); $p[substr($x, $i, 2)] = substr($x, $i + 4, $n); $i += 4 + $n; }
        $this->assertSame(strlen($x), $i); $this->assertSame('120.00', $p['54']); $this->assertSame('986', $p['53']); $this->assertStringContainsString('demonstracao@exemplo.test', $p['26']); $this->assertSame(Pix::crc(substr($x, 0, -4)), $p['63']);
        Ajuste::gravar('pix_chave', null); $this->assertNull(Pix::codigo($v));
        $this->painel('inglid')->post('/painel/clinica', ['pix_chave' => 'qualquer coisa'])->assertSessionHasErrors('pix_chave');
    }

    public function test_fotos_so_com_autorizacao_cifradas_e_sem_local(): void
    {
        $o = $this->c('marcos'); $jpg = file_get_contents(database_path('seeders/fotos/antes.jpg')); $sujo = substr($jpg, 0, 2)."\xFF\xE1".pack('n', 18).'Exif GPS segredo'.substr($jpg, 2);
        $env = fn () => ['angulo' => 'frente', 'foto' => UploadedFile::fake()->createWithContent('a.jpg', $sujo)];
        $this->painel('rafael')->postJson("/painel/clientes/{$o->id}/fotos", $env())->assertForbidden();
        $this->app_('marcos')->post('/app/fotos', ['sim' => 1]); $this->painel('bia')->postJson("/painel/clientes/{$o->id}/fotos", $env())->assertForbidden();
        $this->painel('rafael')->postJson("/painel/clientes/{$o->id}/fotos", $env())->assertOk();
        $f = Foto::latest('id')->first(); $this->assertStringNotContainsString('JFIF', Storage::disk('local')->get($f->arquivo));
        $b = $this->painel('rafael')->get("/midia/foto/{$f->id}")->assertOk()->getContent(); $this->assertStringNotContainsString('GPS segredo', $b); $this->assertNotFalse(getimagesizefromstring($b));
        $this->app['auth']->guard('web')->logout(); $this->app_('lucia')->get("/midia/foto/{$f->id}")->assertNotFound();
        $this->app_('marcos')->get("/midia/foto/{$f->id}")->assertOk();
    }

    public function test_acessos_ficam_registrados(): void
    {
        $n = Acesso::count(); $this->painel('inglid')->get('/painel/clientes/'.$this->c('lucia')->id.'/relatorio'); $this->assertSame($n + 1, Acesso::count());
        $this->painel('inglid')->get('/painel/acessos')->assertSee('Gerou relatório');
    }
}
