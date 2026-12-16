<?php
namespace App\Http\Controllers;

use App\Models\{Agendamento, Ajuste, Avaliacao, Cliente, Dica, Espera, Oferta, Pedido, Servico, User};
use App\Regras\{Encaixe, Horarios, Jornada, Medalhas, Retrospectiva, SinalDoCorpo, Versao};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AppController
{
    private function eu(): Cliente { return request()->attributes->get('cliente'); }

    private function meu(Agendamento $a): Agendamento { abort_unless($a->cliente_id === $this->eu()->id, 404); return $a; }

    private function ofertas()
    {
        return Oferta::with(['vaga.servico', 'vaga.profissional'])->where('cliente_id', $this->eu()->id)->whereIn('estado', ['oferecida', 'aceita'])
            ->whereHas('vaga', fn ($q) => $q->whereIn('estado', ['aberta', 'reservada'])->where('inicio', '>', now()))->get();
    }

    public function hoje()
    {
        $c = $this->eu();
        $semana = collect(range(0, 6))->map(fn ($i) => now()->startOfWeek(Carbon::MONDAY)->addDays($i));
        $feitos = $c->treinos()->where('created_at', '>=', $semana[0])->get()->groupBy(fn ($t) => $t->created_at->toDateString());
        $mes = now()->day <= 10 ? now()->startOfMonth()->subMonth() : null; // no começo do mês, convida para a retrospectiva do anterior
        return view('app.hoje', [
            'dica' => Dica::doDia(), 'desafio' => Medalhas::desafio($c), 'retro' => $mes && Retrospectiva::vale($c, $mes) ? $mes : null, 'meta' => $c->metas()->with('notas')->whereNull('alcancada_em')->get()->first(fn ($m) => $m->perguntar()),
            'respostas' => $c->videos()->with(['exercicio', 'profissional'])->whereNotNull('respondido_em')->whereNull('visto_em')->get(), 'medalhas' => $c->medalhas()->count(),
            'c' => $c, 'opinar' => $this->opinar(), 'pausado' => $c->pausado(), 'proximo' => $c->agendamentos()->with(['servico', 'profissional'])->futuros()->first(),
            'plano' => $c->plano?->load('itens.exercicio'), 'ofertas' => $this->ofertas(), 'semana' => $semana, 'feitos' => $feitos,
            'etapas' => $e = Jornada::etapas($c), 'total' => Jornada::total($e), 'orientacao' => $c->evolucoes()->latest()->get()->first(fn ($e) => filled($e->orientacao)),
        ]);
    }

    public function consentimento() { return view('app.consentimento', ['c' => $this->eu()]); }

    public function consentir(Request $r)
    {
        $r->validate(['aceito' => 'accepted'], ['aceito.accepted' => 'Marque a caixa para continuar.']);
        $this->eu()->update(['consentiu_em' => now(), 'consentimento_versao' => config('clinica.consentimento_versao')]);
        return redirect('/app');
    }

    /** Muda quando algo do cliente muda; a tela se atualiza sozinha. */
    public function novidades()
    {
        return ['v' => Versao::cliente($this->eu())];
    }

    public function agenda()
    {
        $c = $this->eu();
        return view('app.agenda', [
            'c' => $c, 'futuros' => $c->agendamentos()->with(['servico', 'profissional'])->futuros()->get(),
            'pedidos' => Pedido::with(['servico', 'agendamento'])->where('cliente_id', $c->id)->where('estado', 'pendente')->where('inicio', '>', now())->get(),
            'esperas' => $c->esperas()->with('servico')->where('ativa', true)->get(), 'servicos' => Servico::orderBy('nome')->get(), 'ofertas' => $this->ofertas(),
            'passados' => $c->agendamentos()->with('servico')->where('estado', 'concluido')->latest('inicio')->take(4)->get(),
        ]);
    }

    public function horarios(Request $r)
    {
        $d = $r->validate(['servico' => 'required|exists:servicos,id', 'remarcar' => 'nullable|integer']);
        $s = Servico::findOrFail($d['servico']);
        $prof = $this->profissional($s, $d['remarcar'] ?? null);
        $dias = [];
        for ($i = 0; $i < 14; $i++) {
            $dia = now()->startOfDay()->addDays($i);
            $dias[] = ['data' => $dia->toDateString(), 'semana' => $dia->translatedFormat('D'), 'dia' => $dia->format('d'), 'extenso' => $dia->translatedFormat('l, j \d\e F'),
                'horas' => array_map(fn ($h) => $h->format('H:i'), Horarios::livres($prof->id, $s, $dia))];
        }
        return ['profissional' => $prof->name, 'dias' => $dias];
    }

    /** Remarcação fica com quem já atende; serviço novo vai para o profissional do cliente ou para a dona. */
    private function profissional(Servico $s, ?int $remarcar): User
    {
        $c = $this->eu();
        if ($remarcar && $a = $c->agendamentos()->find($remarcar)) return $a->profissional;
        return $c->agendamentos()->where('servico_id', $s->id)->latest('inicio')->first()?->profissional
            ?? $c->profissional ?? User::where('papel', 'dona')->firstOrFail();
    }

    public function pedir(Request $r)
    {
        $c = $this->eu();
        $d = $r->validate(['servico_id' => 'required|exists:servicos,id', 'dia' => 'required|date_format:Y-m-d', 'hora' => 'required|date_format:H:i', 'remarcar' => 'nullable|integer']);
        $s = Servico::findOrFail($d['servico_id']);
        $antigo = null;
        if (! empty($d['remarcar'])) {
            $antigo = $c->agendamentos()->futuros()->findOrFail($d['remarcar']);
            $s = $antigo->servico;
            if ($antigo->inicio->lt(now()->addHours(config('clinica.remarcar_ate_horas')))) return back()->withErrors('Faltam menos de '.config('clinica.remarcar_ate_horas').' horas. Para remarcar agora, fale com a clínica pelo WhatsApp.');
        }
        $prof = $this->profissional($s, $antigo?->id);
        $ini = Carbon::parse("{$d['dia']} {$d['hora']}");
        $livre = collect(Horarios::livres($prof->id, $s, $ini))->contains(fn ($h) => $h->equalTo($ini));
        $fim = $ini->copy()->addMinutes($s->minutos);
        if (! $livre || Horarios::clienteOcupado($c->id, $ini, $fim, $antigo?->id)) return back()->withErrors('Esse horário acabou de ser ocupado. Escolha outro, por favor.');
        Pedido::where('cliente_id', $c->id)->where('estado', 'pendente')->where('agendamento_id', $antigo?->id)->where('servico_id', $s->id)->update(['estado' => 'substituido']);
        Pedido::create(['cliente_id' => $c->id, 'agendamento_id' => $antigo?->id, 'profissional_id' => $prof->id, 'servico_id' => $s->id, 'inicio' => $ini, 'fim' => $fim]);
        return redirect('/app/agenda')->with('ok', 'Pedido enviado. A clínica confirma em breve'.($antigo ? '; até lá, o horário atual continua valendo.' : '.'));
    }

    public function estado(Request $r, Agendamento $agendamento)
    {
        $a = $this->meu($agendamento);
        $d = $r->validate(['estado' => ['required', Rule::in(['confirmado', 'a_caminho', 'atrasado', 'chegou'])]]);
        abort_if($d['estado'] === 'chegou' && now()->lt($a->inicio->copy()->subMinutes(90)), 422, 'Ainda é cedo para avisar a chegada.');
        abort_unless(in_array($a->estado, ['marcado', 'confirmado', 'a_caminho', 'atrasado'], true) && $a->fim->isFuture(), 422, 'Este horário já mudou. Atualize a tela.');
        $a->update($d);
        return back()->with('ok', ['confirmado' => 'Presença confirmada. Até lá!', 'a_caminho' => 'Avisamos a clínica que você está a caminho.', 'atrasado' => 'Avisamos a clínica do atraso. Venha com calma.', 'chegou' => 'A recepção já sabe que você chegou. Aguarde o seu nome.'][$d['estado']]);
    }

    public function desmarcar(Agendamento $agendamento)
    {
        Encaixe::desmarcar($this->meu($agendamento));
        return redirect('/app/agenda')->with('ok', 'Horário desmarcado. Obrigado por avisar: outra pessoa pode usar a vaga.');
    }

    public function esperar(Request $r)
    {
        $d = $r->validate(['servico_id' => 'required|exists:servicos,id', 'periodo' => 'required|in:manha,tarde,qualquer']);
        Espera::updateOrCreate(['cliente_id' => $this->eu()->id, 'servico_id' => $d['servico_id'], 'ativa' => true], ['periodo' => $d['periodo']]);
        return redirect('/app/agenda')->with('ok', 'Você está na lista. Se abrir uma vaga, ela aparece aqui.');
    }

    public function sairDaEspera(Espera $espera)
    {
        abort_unless($espera->cliente_id === $this->eu()->id, 404);
        $espera->update(['ativa' => false]);
        return back()->with('ok', 'Você saiu da lista de espera.');
    }

    public function responderOferta(Oferta $oferta, string $resposta)
    {
        abort_unless($oferta->cliente_id === $this->eu()->id, 404);
        if ($resposta === 'recusar') {
            if ($oferta->estado === 'oferecida') $oferta->update(['estado' => 'recusada']);
            return back()->with('ok', 'Tudo bem. Você continua na lista de espera.');
        }
        return Encaixe::aceitar($oferta) ? back()->with('ok', 'A vaga está reservada para você. Falta só a clínica confirmar.')
            : back()->withErrors('Essa vaga já foi preenchida. Você continua na lista.');
    }

    public function exercicios() { return view('app.exercicios', ['c' => $this->eu(), 'pausado' => $this->eu()->pausado(), 'plano' => $this->eu()->plano?->load(['itens.exercicio', 'profissional'])]); }

    public function treino()
    {
        $c = $this->eu();
        $p = $c->plano?->load('itens.exercicio');
        if (! $p || $p->itens->isEmpty() || $c->pausado()) return redirect('/app/exercicios');
        return view('app.treino', ['c' => $c, 'plano' => $p, 'regiao' => $c->regiao ?? 'lombar', 'itens' => $p->itens->map(fn ($i) => [
            'id' => $i->id, 'exercicio' => $i->exercicio_id, 'nome' => $i->exercicio->nome, 'como' => $i->exercicio->como, 'cuidado' => $i->exercicio->cuidado, 'recado' => $i->recado,
            'desenho' => $i->exercicio->desenho, 'video' => $i->exercicio->video ? url("/midia/exercicio/{$i->exercicio_id}") : null,
            'series' => $i->series, 'reps' => $i->repeticoes, 'seg' => $i->segundos, 'descanso' => $i->descanso,
        ])]);
    }

    public function terminar(Request $r)
    {
        $c = $this->eu();
        $d = $r->validate(['plano_id' => ['required', Rule::exists('planos', 'id')->where('cliente_id', $c->id)], 'feitos' => 'required|integer|min:0|max:50', 'segundos' => 'required|integer|min:0|max:20000',
            'interrompido' => 'required|boolean', 'leve' => 'nullable|boolean', 'camera' => 'nullable|integer|between:0,2000', 'duvida' => 'nullable|string|max:600', 'regiao' => ['nullable', Rule::in(array_keys(config('clinica.regioes')))], 'nota' => 'nullable|integer|between:0,10', 'momento' => 'nullable|in:durante,depois']);
        $total = $c->planos()->findOrFail($d['plano_id'])->itens()->count();
        $t = $c->treinos()->create(['plano_id' => $d['plano_id'], 'feitos' => min($d['feitos'], $total), 'total' => $total, 'segundos' => $d['segundos'], 'interrompido' => $d['interrompido'], 'leve' => $d['leve'] ?? false, 'camera' => $d['camera'] ?? 0, 'duvida' => $d['duvida'] ?? null]);
        $alerta = isset($d['nota'], $d['regiao']) ? SinalDoCorpo::registrar($c, $d['regiao'], $d['nota'], $d['momento'] ?? 'depois') : null;
        return ['ok' => true, 'alerta' => (bool) $alerta, 'treino' => $t->id];
    }

    public function corpo()
    {
        $c = $this->eu();
        $dores = $c->dores()->where('created_at', '>=', now()->subDays(60))->orderBy('created_at')->orderBy('id')->get();
        return view('app.corpo', ['c' => $c, 'dores' => $dores, 'atual' => $dores->groupBy('regiao')->map(fn ($g) => $g->last()->nota)]);
    }

    public function sentir(Request $r)
    {
        $d = $r->validate(['regiao' => ['required', Rule::in(array_keys(config('clinica.regioes')))], 'nota' => 'required|integer|between:0,10', 'momento' => 'nullable|in:antes,durante,depois,avulso']);
        $alerta = SinalDoCorpo::registrar($this->eu(), $d['regiao'], $d['nota'], $d['momento'] ?? 'avulso');
        return ['ok' => true, 'alerta' => (bool) $alerta, 'nota' => (int) $d['nota']];
    }

    public function jornada()
    {
        $c = $this->eu();
        $dores = $c->dores()->where('created_at', '>=', now()->subDays(90))->orderBy('created_at')->orderBy('id')->get()->groupBy('regiao');
        $dias = $c->treinos()->orderBy('created_at')->get(['created_at', 'segundos']); $seguidos = $melhor = 0; $ant = null;
        foreach ($dias->map(fn ($t) => $t->created_at->toDateString())->unique() as $d) { $seguidos = $ant && Carbon::parse($ant)->addDay()->toDateString() === $d ? $seguidos + 1 : 1; $melhor = max($melhor, $seguidos); $ant = $d; }
        return view('app.jornada', ['fotos' => $c->fotos()->oldest()->get()->groupBy('angulo'), 'c' => $c, 'etapas' => $e = Jornada::etapas($c), 'total' => Jornada::total($e), 'antes' => $dores->map(fn ($g) => $g->first()->nota), 'agora' => $dores->map(fn ($g) => $g->last()->nota),
            'desde' => $dores->flatten()->min('created_at'), 'treinos' => $dias->count(), 'minutos' => (int) round($dias->sum('segundos') / 60), 'melhor' => $melhor,
            'medidas' => $c->medidas()->orderBy('created_at')->orderBy('id')->get()->groupBy(fn ($m) => $m->movimento.'_'.$m->lado)]);
    }

    public function medir()
    {
        $c = $this->eu();
        return view('app.medir', ['c' => $c, 'movimento' => Jornada::movimento($c) ?? 'joelho', 'lado' => str_ends_with((string) $c->regiao, '_e') ? 'e' : 'd',
            'ultimas' => $c->medidas()->orderBy('created_at')->orderBy('id')->get()->groupBy(fn ($m) => $m->movimento.'_'.$m->lado)->map(fn ($g) => $g->last()->graus)]);
    }

    public function medida(Request $r)
    {
        $m = config('clinica.movimentos');
        $d = $r->validate(['movimento' => ['required', Rule::in(array_keys($m))], 'lado' => 'required|in:d,e', 'graus' => 'required|integer|min:1', 'modo' => 'required|in:sensor,manual']);
        $d['graus'] = min($d['graus'], $m[$d['movimento']]['max']);
        $ant = $this->eu()->medidas()->where('movimento', $d['movimento'])->where('lado', $d['lado'])->latest()->latest('id')->first();
        $this->eu()->medidas()->create($d); Medalhas::conferir($this->eu());
        return ['ok' => true, 'graus' => $d['graus'], 'anterior' => $ant?->graus];
    }

    /** Última sessão da semana que ainda não recebeu nota (no máximo uma pergunta a cada 30 dias). */
    private function opinar(): ?Agendamento
    {
        $c = $this->eu();
        if (Avaliacao::where('cliente_id', $c->id)->where('created_at', '>=', now()->subDays(30))->exists()) return null;
        return $c->agendamentos()->with(['servico', 'profissional'])->where('estado', 'concluido')->where('inicio', '>=', now()->subDays(7))->latest('inicio')->first();
    }

    public function avaliar(Request $r)
    {
        $d = $r->validate(['nota' => 'required|integer|between:0,10', 'comentario' => 'nullable|string|max:600']);
        $a = $this->opinar() ?? abort(422, 'Essa sessão já foi avaliada.');
        Avaliacao::create($d + ['cliente_id' => $this->eu()->id, 'agendamento_id' => $a->id]);
        return back()->with('ok', 'Obrigado por contar. A equipe vai ler.')->with('google', Ajuste::ler('google')); // convite igual para todos, com nota alta ou baixa
    }

    public function declaracao(Agendamento $agendamento) { $a = $this->meu($agendamento); abort_unless($a->estado === 'concluido', 404); return view('impressos.declaracao', ['a' => $a->load(['cliente.user', 'servico', 'profissional'])]); }

    public function autorizarFotos(Request $r)
    {
        $sim = $r->boolean('sim'); $this->eu()->update(['fotos_em' => $sim ? now() : null]);
        return redirect('/app/ficha')->with('ok', $sim ? 'Fotos autorizadas.' : 'Autorização retirada. Ninguém pode tirar novas fotos.');
    }

    public function meusDados() { return view('impressos.dados', ['c' => $this->eu(), 'completo' => false] + \App\Regras\Copia::de($this->eu())); }

    public function ficha()
    {
        $c = $this->eu()->load(['profissional', 'user']);
        return view('app.ficha', ['c' => $c, 'evolucoes' => $c->evolucoes()->latest()->take(5)->get(), 'documentos' => $c->documentos()->latest()->get(), 'vendas' => $c->vendas()->latest('id')->take(6)->get()]);
    }

    public function documento(Request $r)
    {
        $r->validate(['arquivo' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240'], [], ['arquivo' => 'documento']);
        $f = $r->file('arquivo');
        $this->eu()->documentos()->create(['enviado_por' => $r->user()->id, 'nome' => mb_substr($f->getClientOriginalName(), 0, 120), 'arquivo' => $f->store('documentos', 'local')]);
        return back()->with('ok', 'Documento enviado para a clínica.');
    }
}
