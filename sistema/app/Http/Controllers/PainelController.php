<?php
namespace App\Http\Controllers;

use App\Models\{Acesso, Agendamento, Alerta, Bloqueio, Cliente, Espera, Exercicio, Interessado, Oferta, Pedido, Plano, Servico, Treino, User, Vaga, Venda};
use App\Regras\{Atencao, Encaixe, Horarios, Jornada, Radar, Resumo, Versao};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PainelController
{
    private function eu(): User { return request()->user('web'); }

    private function so(Cliente $c): Cliente { abort_unless(Cliente::visiveis($this->eu())->whereKey($c->id)->exists(), 404); return $c; }

    /** Profissional só mexe na própria agenda. */
    private function minhaAgenda($q) { return $this->eu()->papel === 'profissional' ? $q->where('profissional_id', $this->eu()->id) : $q; }

    private function possoAgenda(int $prof): void { abort_if($this->eu()->papel === 'profissional' && $prof !== $this->eu()->id, 403); }

    private function equipe() { return User::whereIn('papel', ['dona', 'profissional'])->where('ativo', true)->when($this->eu()->papel === 'profissional', fn ($q) => $q->whereKey($this->eu()->id))->orderBy('id')->get(); }

    public function dia(Request $r)
    {
        $u = $this->eu();
        $dia = $r->filled('dia') ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $r->query('dia')), Horarios::diaPadrao(), false) : Horarios::diaPadrao();
        return view('painel.dia', [
            'dia' => $dia,
            'agenda' => $this->minhaAgenda(Agendamento::with(['cliente.user', 'servico', 'profissional'])->ativos()->whereDate('inicio', $dia))->orderBy('inicio')->orderBy('profissional_id')->get(),
            'vagas' => $this->minhaAgenda(Vaga::with(['servico', 'profissional', 'cliente.user', 'ofertas.cliente.user'])->whereIn('estado', ['aberta', 'reservada'])->where('inicio', '>', now()))->orderBy('inicio')->get(),
            'pedidos' => $this->minhaAgenda(Pedido::with(['cliente.user', 'servico', 'profissional', 'agendamento'])->where('estado', 'pendente')->where('inicio', '>', now()))->orderBy('inicio')->get(),
            'atencao' => $u->clinico() ? Atencao::lista($u) : collect(),
            'seguinte' => $seg = $u->clinico() ? $this->minhaAgenda(Agendamento::with(['cliente.user', 'servico'])->futuros())->first() : null, 'resumo' => $seg ? Resumo::de($seg->cliente) : [],
            'dores' => $u->clinico() ? Alerta::whereNull('resolvido_em')->pluck('cliente_id')->flip() : collect(),
        ]);
    }

    public function novidades()
    {
        return ['v' => Versao::painel()];
    }

    public function agenda(Request $r)
    {
        $ref = $r->filled('semana') ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $r->query('semana')), Horarios::diaPadrao(), false) : Horarios::diaPadrao();
        $seg = $ref->copy()->startOfWeek(Carbon::MONDAY);
        $equipe = $this->equipe();
        $prof = $equipe->firstWhere('id', (int) $r->query('prof')) ?? $equipe->first();
        return view('painel.agenda', [
            'bloqueios' => collect(range(0, 4))->map(fn ($i) => $prof ? Bloqueio::em($prof->id, $seg->copy()->addDays($i)) : null), 'reservas' => $prof && $this->eu()->balcao() ? Interessado::with('servico')->abertos()->where('profissional_id', $prof->id)->whereBetween('inicio', [$seg, $seg->copy()->addDays(5)])->orderBy('inicio')->get()->groupBy(fn ($x) => $x->inicio->toDateString()) : collect(),
            'seg' => $seg, 'equipe' => $equipe, 'prof' => $prof, 'servicos' => Servico::orderBy('nome')->get(),
            'clientes' => Cliente::with('user')->visiveis($this->eu())->get()->sortBy(fn ($c) => $c->nome()),
            'itens' => $prof ? Agendamento::with(['cliente.user', 'servico'])->ativos()->where('profissional_id', $prof->id)->whereBetween('inicio', [$seg, $seg->copy()->addDays(5)])->orderBy('inicio')->get()->groupBy(fn ($a) => $a->inicio->toDateString()) : collect(),
        ]);
    }

    public function marcar(Request $r)
    {
        $d = $r->validate(['cliente_id' => 'required|exists:clientes,id', 'profissional_id' => ['required', Rule::in($this->equipe()->pluck('id'))], 'servico_id' => 'required|exists:servicos,id', 'dia' => 'required|date_format:Y-m-d', 'hora' => 'required|date_format:H:i'],
            [], ['cliente_id' => 'cliente', 'servico_id' => 'serviço', 'profissional_id' => 'profissional']);
        $this->so(Cliente::findOrFail($d['cliente_id']));
        $ini = Carbon::parse("{$d['dia']} {$d['hora']}");
        $fim = $ini->copy()->addMinutes(Servico::find($d['servico_id'])->minutos);
        if ($ini->isPast()) return back()->withInput()->withErrors('Escolha um horário que ainda não passou.');
        if ($b = Bloqueio::em($d['profissional_id'], $ini)) return back()->withInput()->withErrors('Agenda fechada nesse dia'.($b->motivo ? ': '.$b->motivo : '').'.');
        if ($i = Horarios::reservado($d['profissional_id'], $ini, $fim)) return back()->withInput()->withErrors("Esse horário está reservado para {$i->nome}, que pediu pela página. Responda em Interessados.");
        if (Horarios::ocupado($d['profissional_id'], $ini, $fim)) return back()->withInput()->withErrors('Esse profissional já tem alguém nesse horário.');
        if (Horarios::clienteOcupado($d['cliente_id'], $ini, $fim)) return back()->withInput()->withErrors('Esse cliente já tem outro atendimento nesse horário.');
        Agendamento::create(['cliente_id' => $d['cliente_id'], 'profissional_id' => $d['profissional_id'], 'servico_id' => $d['servico_id'], 'inicio' => $ini, 'fim' => $fim]);
        return redirect('/painel/agenda?'.http_build_query(['semana' => $d['dia'], 'prof' => $d['profissional_id']]))->with('ok', 'Horário marcado.');
    }

    public function estado(Request $r, Agendamento $agendamento)
    {
        $this->possoAgenda($agendamento->profissional_id);
        $d = $r->validate(['estado' => ['required', Rule::in(['confirmado', 'chegou', 'concluido', 'faltou', 'desmarcado'])]]);
        if ($d['estado'] === 'desmarcado') {
            $v = Encaixe::desmarcar($agendamento);
            $n = $v?->ofertas()->count() ?? 0;
            return back()->with('ok', ! $v ? 'Horário desmarcado.' : ($n ? "Horário desmarcado. A vaga já foi oferecida para {$n} ".($n === 1 ? 'pessoa' : 'pessoas').' da lista.' : 'Horário desmarcado. Ninguém na lista espera por esse serviço nesse período.'));
        }
        DB::transaction(function () use ($agendamento, $d) {
            $a = Agendamento::lockForUpdate()->findOrFail($agendamento->id);
            if ($a->estado === 'desmarcado') return;
            $antes = $a->estado;
            $a->update($d);
            if ($d['estado'] === 'concluido' && $antes !== 'concluido' && $a->cliente->saldo() > 0) $a->cliente->increment('sessoes_usadas');
            if ($antes === 'concluido' && $d['estado'] !== 'concluido' && $a->cliente->sessoes_usadas > 0) $a->cliente->decrement('sessoes_usadas');
        });
        return back()->with('ok', 'Atendimento atualizado.');
    }

    public function responderPedido(Pedido $pedido, string $resposta)
    {
        $this->possoAgenda($pedido->profissional_id);
        $erro = DB::transaction(function () use ($pedido, $resposta) {
            $p = Pedido::lockForUpdate()->findOrFail($pedido->id);
            if ($p->estado !== 'pendente') return 'Esse pedido já foi respondido.';
            if ($resposta === 'recusar') { $p->update(['estado' => 'recusado']); return null; }
            if (Horarios::ocupado($p->profissional_id, $p->inicio, $p->fim, $p->agendamento_id) || Horarios::clienteOcupado($p->cliente_id, $p->inicio, $p->fim, $p->agendamento_id)) return 'Esse horário já foi ocupado. Combine outro com o cliente.';
            $p->update(['estado' => 'aprovado']);
            Agendamento::create(['cliente_id' => $p->cliente_id, 'profissional_id' => $p->profissional_id, 'servico_id' => $p->servico_id, 'inicio' => $p->inicio, 'fim' => $p->fim, 'estado' => 'confirmado']);
            if ($p->agendamento) Encaixe::desmarcar($p->agendamento); // o horário antigo vira vaga
            return null;
        });
        return $erro ? back()->withErrors($erro) : back()->with('ok', $resposta === 'aprovar' ? 'Horário aprovado. O cliente já vê no app.' : 'Pedido recusado.');
    }

    public function encaixes()
    {
        return view('painel.encaixes', [
            'vagas' => $this->minhaAgenda(Vaga::with(['servico', 'profissional', 'cliente.user', 'ofertas.cliente.user'])->whereIn('estado', ['aberta', 'reservada'])->where('inicio', '>', now()))->orderBy('inicio')->get(),
            'fila' => Espera::with(['cliente.user', 'servico'])->where('ativa', true)->whereIn('cliente_id', Cliente::visiveis($this->eu())->select('id'))->orderBy('id')->get(),
            'preenchidas' => $this->minhaAgenda(Vaga::with(['servico', 'cliente.user'])->where('estado', 'preenchida')->where('updated_at', '>=', now()->subDays(30)))->latest('updated_at')->get(),
        ]);
    }

    public function vaga(Vaga $vaga, string $acao)
    {
        $this->possoAgenda($vaga->profissional_id);
        if ($acao === 'confirmar') return Encaixe::confirmar($vaga) ? back()->with('ok', 'Vaga preenchida. O cliente já recebeu a confirmação.') : back()->withErrors('Não deu para confirmar: o horário mudou.');
        if ($acao === 'liberar') { Encaixe::liberar($vaga); return back()->with('ok', 'A vaga voltou para a lista de espera.'); }
        $n = $vaga->estado === 'aberta' ? Encaixe::oferecer($vaga) : 0;
        return back()->with('ok', $n ? "Vaga oferecida para mais {$n}." : 'Ninguém novo na lista para esse horário.');
    }

    public function clientes(Request $r)
    {
        $busca = trim((string) $r->query('busca'));
        return view('painel.clientes', [
            'busca' => $busca, 'equipe' => $this->equipe(), 'servicos' => Servico::orderBy('nome')->get(),
            'clientes' => Cliente::with(['user', 'servico', 'profissional'])->visiveis($this->eu())
                ->when($busca !== '', fn ($q) => $q->whereHas('user', fn ($w) => $w->where('name', 'like', '%'.addcslashes($busca, '%_\\').'%')))
                ->withMin(['agendamentos as proximo' => fn ($q) => $q->futuros()->reorder()], 'inicio')->get()->sortBy(fn ($c) => $c->nome()),
        ]);
    }

    public function novoCliente(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email', 'telefone' => 'required|string|max:30', 'nascimento' => 'nullable|date|before:today', 'profissional_id' => ['required', Rule::in($this->equipe()->pluck('id'))], 'servico_id' => 'required|exists:servicos,id'],
            [], ['name' => 'nome', 'email' => 'e-mail', 'profissional_id' => 'profissional', 'servico_id' => 'serviço']);
        [$c, $senha] = Cliente::cadastrar($d);
        return redirect("/painel/clientes/{$c->id}")->with('ok', 'Cliente cadastrado.')->with('senha', $senha);
    }

    /** Pagamentos (dona e recepção) e as últimas sessões, para a declaração de comparecimento. */
    private function balcao(Cliente $c): array
    {
        return ['vendas' => $this->eu()->balcao() ? $c->vendas()->latest('id')->get() : null, 'feitas' => $c->agendamentos()->with('servico')->where('estado', 'concluido')->latest('inicio')->take(6)->get()];
    }

    public function cliente(Cliente $cliente)
    {
        $u = $this->eu();
        $c = $this->so($cliente)->load(['user', 'profissional', 'servico']);
        $proximos = $c->agendamentos()->with(['servico', 'profissional'])->futuros()->get();
        if (! $u->clinico()) return view('painel.cadastro', compact('c', 'proximos') + $this->balcao($c));
        Acesso::anotar($u->id, $c->id, 'abriu a ficha');
        $dores = $c->dores()->where('created_at', '>=', now()->subDays(60))->orderBy('created_at')->orderBy('id')->get();
        return view('painel.cliente', [
            ...$this->balcao($c), 'c' => $c, 'proximos' => $proximos, 'dores' => $dores, 'atual' => $dores->groupBy('regiao')->map(fn ($g) => $g->last()->nota),
            'treinos' => $c->treinos()->where('created_at', '>=', now()->subDays(13)->startOfDay())->get()->groupBy(fn ($t) => $t->created_at->toDateString()),
            'fotos' => $c->fotos()->oldest()->get(), 'duvidas' => $c->treinos()->whereNotNull('duvida')->whereNull('duvida_vista_em')->latest()->get(),
            'alertas' => $c->alertas()->whereNull('resolvido_em')->latest()->get(), 'evolucoes' => $c->evolucoes()->with('profissional')->latest()->take(6)->get(),
            'plano' => $c->plano?->load('itens.exercicio'), 'documentos' => $c->documentos()->latest()->get(), 'resumo' => Resumo::de($c), 'etapas' => $e = Jornada::etapas($c), 'total' => Jornada::total($e),
            'marcos' => $c->marcos()->latest()->latest('id')->take(12)->get(), 'metas' => $c->metas()->with('notas')->latest('id')->get(), 'videos' => $c->videos()->with('exercicio')->latest('id')->take(5)->get(), 'esforcos' => $c->treinos()->whereNotNull('esforco')->latest()->latest('id')->take(8)->get()->reverse(),
            'medidas' => $c->medidas()->orderBy('created_at')->orderBy('id')->get()->groupBy(fn ($m) => $m->movimento.'_'.$m->lado),
        ]);
    }

    /** Só a dona: agenda vazia, quem pode parar e resultado. */
    public function radar()
    {
        abort_unless($this->eu()->papel === 'dona', 403);
        return view('painel.radar', ['ocupacao' => Radar::ocupacao(), 'risco' => Radar::risco(), 'resultado' => Radar::resultado(),
            'caixa' => ['entrou' => Venda::where('pago_em', '>=', now()->startOfMonth())->sum('centavos'), 'aberto' => Venda::abertas()->whereDate('vence_em', '>=', today())->sum('centavos'), 'vencido' => Venda::abertas()->whereDate('vence_em', '<', today())->sum('centavos')],
            'pacotes' => Cliente::with('user')->where('sessoes_total', '>', 0)->get()->filter(fn ($c) => $c->saldo() <= 2)->sortBy(fn ($c) => $c->saldo())->values()]);
    }

    public function objetivo(Cliente $cliente)
    {
        $c = $this->so($cliente); $feito = ! $c->objetivo_em;
        $c->update(['objetivo_em' => $feito ? now() : null, 'objetivo_por' => $feito ? $this->eu()->id : null]);
        Acesso::anotar($this->eu()->id, $c->id, $feito ? 'marcou objetivo alcançado' : 'desmarcou o objetivo');
        return back()->with('ok', $feito ? "Objetivo de {$c->primeiro()} alcançado. O app já mostra." : 'Objetivo reaberto.');
    }

    public function salvarFicha(Request $r, Cliente $cliente)
    {
        $d = $r->validate(['objetivo' => 'nullable|string|max:400', 'queixa' => 'nullable|string|max:600', 'restricoes' => 'nullable|string|max:600', 'regiao' => ['nullable', Rule::in(array_keys(config('clinica.regioes')))]]);
        $this->so($cliente)->update($d);
        Acesso::anotar($this->eu()->id, $cliente->id, 'alterou a ficha');
        return back()->with('ok', 'Ficha atualizada.');
    }

    public function evoluir(Request $r, Cliente $cliente)
    {
        $d = $r->validate(['texto' => 'required|string|max:4000', 'orientacao' => 'nullable|string|max:800'], [], ['texto' => 'registro da sessão', 'orientacao' => 'orientação']);
        $u = $this->eu();
        // A assinatura fica gravada como estava no dia; registros não são editados depois.
        $this->so($cliente)->evolucoes()->create($d + ['profissional_id' => $u->id, 'assinatura' => $u->name.', '.($u->registro ?: 'registro profissional não informado')]);
        Acesso::anotar($u->id, $cliente->id, 'registrou sessão');
        return redirect("/painel/clientes/{$cliente->id}")->with('ok', 'Sessão registrada e assinada.');
    }

    public function duvidasVistas(Cliente $cliente)
    {
        $this->so($cliente)->treinos()->whereNotNull('duvida')->whereNull('duvida_vista_em')->update(['duvida_vista_em' => now()]);
        return back()->with('ok', 'Dúvidas marcadas como respondidas.');
    }

    public function resolver(Request $r, Alerta $alerta)
    {
        $this->so($alerta->cliente);
        $d = $r->validate(['conduta' => 'required|string|max:400'], ['conduta.required' => 'Escreva o que foi feito.']);
        if (! $alerta->resolvido_em) $alerta->update($d + ['resolvido_em' => now(), 'resolvido_por' => $this->eu()->id]);
        return back()->with('ok', 'Aviso resolvido.');
    }

    public function montar(Request $r, Cliente $cliente)
    {
        $c = $this->so($cliente)->load('user');
        return view('painel.montar', [
            'c' => $c, 'plano' => $c->plano?->load('itens.exercicio'), 'modelos' => config('modelos'),
            'exercicios' => Exercicio::disponiveisPara($c)->orderByRaw('cliente_id is null')->orderBy('grupo')->orderBy('nome')->get(),
            'incluir' => (int) $r->query('incluir'),
        ]);
    }

    public function salvarTreino(Request $r, Cliente $cliente)
    {
        $c = $this->so($cliente);
        $d = $r->validate(['titulo' => 'required|string|max:80', 'orientacoes' => 'nullable|string|max:600', 'itens' => 'required|array|min:1|max:15',
            'itens.*.exercicio_id' => ['required', Rule::in(Exercicio::disponiveisPara($c)->pluck('id'))], 'itens.*.series' => 'required|integer|between:1,10', 'itens.*.repeticoes' => 'required|integer|between:0,50',
            'itens.*.segundos' => 'required|integer|between:0,600', 'itens.*.descanso' => 'required|integer|between:0,300', 'itens.*.recado' => 'nullable|string|max:200'],
            ['itens.required' => 'Coloque pelo menos um exercício.'], ['titulo' => 'nome do treino']);
        foreach ($d['itens'] as $i) if (! $i['repeticoes'] && ! $i['segundos']) return back()->withErrors('Informe repetições ou segundos em todos os exercícios.');
        DB::transaction(function () use ($c, $d) {
            $c->planos()->update(['ativo' => false]); // o treino anterior fica no histórico
            $p = $c->planos()->create(['profissional_id' => $this->eu()->id, 'titulo' => $d['titulo'], 'orientacoes' => $d['orientacoes'] ?? null]);
            foreach (array_values($d['itens']) as $n => $i) $p->itens()->create(['ordem' => $n + 1] + $i);
        });
        return redirect("/painel/clientes/{$c->id}")->with('ok', 'Treino enviado para o celular de '.$c->primeiro().'.');
    }

    public function exercicios()
    {
        $ids = Cliente::visiveis($this->eu())->pluck('id');
        return view('painel.exercicios', [
            'exercicios' => Exercicio::with('cliente.user')->where(fn ($q) => $q->whereNull('cliente_id')->orWhereIn('cliente_id', $ids))->orderByRaw('cliente_id is null')->orderByRaw('desenho is not null')->orderBy('id')->get(),
            'clientes' => Cliente::with('user')->whereIn('id', $ids)->get()->sortBy(fn ($c) => $c->nome()), 'para' => (int) request()->query('para'),
        ]);
    }

    public function gravar(Request $r)
    {
        $d = $r->validate(['video' => 'required|file|mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska|max:81920', 'nome' => 'required|string|max:80', 'como' => 'required|string|max:600', 'cuidado' => 'nullable|string|max:300', 'cliente_id' => 'nullable|integer',
            'series' => 'required|integer|between:1,10', 'repeticoes' => 'required|integer|between:1,50'], [], ['video' => 'vídeo', 'como' => 'como fazer']);
        $c = ! empty($d['cliente_id']) ? $this->so(Cliente::findOrFail($d['cliente_id'])) : null;
        $f = $r->file('video');
        $ex = Exercicio::create(['nome' => $d['nome'], 'grupo' => 'Gravado na clínica', 'como' => $d['como'], 'cuidado' => $d['cuidado'] ?? null, 'video' => $f->store('videos', 'local'), 'video_tipo' => $f->getMimeType(), 'cliente_id' => $c?->id, 'criado_por' => $this->eu()->id]);
        if (! $c) return back()->with('ok', 'Exercício salvo na biblioteca.');
        // Vai direto para o treino atual do cliente.
        $p = $c->plano ?? Plano::create(['cliente_id' => $c->id, 'profissional_id' => $this->eu()->id, 'titulo' => 'Meus exercícios']);
        $p->itens()->create(['exercicio_id' => $ex->id, 'ordem' => min(255, ($p->itens()->max('ordem') ?? 0) + 1), 'series' => $d['series'], 'repeticoes' => $d['repeticoes']]);
        $p->touch();
        return redirect("/painel/clientes/{$c->id}")->with('ok', 'Vídeo enviado. Já está no treino de '.$c->primeiro().'.');
    }
}
