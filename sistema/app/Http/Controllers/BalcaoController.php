<?php
namespace App\Http\Controllers;

use App\Models\{Agendamento, Bloqueio, Cliente, Interessado, Mensagem, Servico, User, Venda};
use App\Regras\{Chamada, Horarios, Mensagens};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Recepção e direção: contatos, mensagens, pagamentos, dias fechados e chamada na TV. */
class BalcaoController
{
    private function eu(): User { return request()->user('web'); }
    private function equipe() { return User::whereIn('papel', ['dona', 'profissional'])->where('ativo', true)->orderBy('id')->get(); }
    private function daAgenda(Agendamento $a): Agendamento { abort_if($this->eu()->papel === 'profissional' && $a->profissional_id !== $this->eu()->id, 404); return $a; }

    public function interessados()
    {
        $t = Interessado::with(['servico', 'profissional'])->where(fn ($q) => $q->abertos()->orWhere('updated_at', '>=', now()->subDays(30)))->latest()->get();
        return view('painel.interessados', ['etapas' => $t->groupBy('etapa'), 'servicos' => Servico::orderBy('nome')->get(), 'equipe' => $this->equipe(), 'parados' => $t->filter->atrasado()->count()]);
    }

    public function novoInteressado(Request $r)
    {
        $d = $r->validate(['nome' => 'required|string|max:120', 'telefone' => 'nullable|string|max:30', 'servico_id' => 'nullable|exists:servicos,id', 'canal' => ['required', Rule::in(array_keys(Interessado::CANAIS))], 'observacao' => 'nullable|string|max:600']);
        Interessado::create($d);
        return back()->with('ok', 'Contato anotado.');
    }

    public function mover(Request $r, Interessado $interessado)
    {
        abort_if($interessado->etapa === 'agendado', 422, 'Essa pessoa já virou cliente.');
        $d = $r->validate(['etapa' => 'required|in:novo,contato,perdido', 'motivo_perda' => ['nullable', 'required_if:etapa,perdido', Rule::in(Interessado::MOTIVOS)], 'proximo_contato' => 'nullable|date_format:Y-m-d|after_or_equal:today', 'observacao' => 'nullable|string|max:600', 'liberar' => 'nullable|boolean'],
            ['motivo_perda.required_if' => 'Diga por que a pessoa não veio.']);
        $solta = $d['etapa'] === 'perdido' || ! empty($d['liberar']); unset($d['liberar']);
        if ($d['etapa'] !== 'perdido') $d['motivo_perda'] = null;
        $interessado->update($d + ($solta ? ['inicio' => null, 'fim' => null] : []));
        return back()->with('ok', $solta && $interessado->wasChanged('inicio') ? 'Salvo. O horário voltou a ficar livre.' : 'Salvo.');
    }

    /** Cria o cadastro e, se houver horário pedido, já marca na agenda. */
    public function virarCliente(Request $r, Interessado $interessado)
    {
        $d = $r->validate(['email' => 'required|email|max:160', 'servico_id' => 'required|exists:servicos,id', 'profissional_id' => ['required', Rule::in($this->equipe()->pluck('id'))], 'ja_cliente' => 'nullable|boolean'], [], ['email' => 'e-mail', 'servico_id' => 'serviço']);
        $u = User::where('email', $d['email'])->first();
        if ($u && ! $u->cliente) return back()->withErrors('Esse e-mail é de alguém da equipe.');
        if ($u && empty($d['ja_cliente'])) return back()->withErrors("Esse e-mail já é de {$u->name}. Se for a mesma pessoa, marque \"Já é cliente\" e salve de novo.");
        $res = DB::transaction(function () use ($interessado, $d, $u) {
            $i = Interessado::lockForUpdate()->findOrFail($interessado->id);
            if ($i->etapa === 'agendado') return 'Essa pessoa já virou cliente.';
            $marca = $i->inicio?->isFuture();
            if ($marca) {
                $fim = $i->inicio->copy()->addMinutes(Servico::find($d['servico_id'])->minutos);
                if (Bloqueio::em($d['profissional_id'], $i->inicio) || Horarios::ocupado($d['profissional_id'], $i->inicio, $fim) || Horarios::reservado($d['profissional_id'], $i->inicio, $fim, $i->id) || ($u && Horarios::clienteOcupado($u->cliente->id, $i->inicio, $fim))) return 'Esse horário não está mais livre na agenda escolhida. Troque o profissional ou libere o horário e combine outro.';
            }
            [$c, $senha] = $u ? [$u->cliente, null] : Cliente::cadastrar(['name' => $i->nome, 'telefone' => $i->telefone] + $d);
            if ($marca) Agendamento::create(['cliente_id' => $c->id, 'profissional_id' => $d['profissional_id'], 'servico_id' => $d['servico_id'], 'inicio' => $i->inicio, 'fim' => $fim, 'estado' => 'confirmado']);
            $i->update(['etapa' => 'agendado', 'cliente_id' => $c->id, 'email' => $d['email'], 'servico_id' => $d['servico_id'], 'profissional_id' => $d['profissional_id'], 'motivo_perda' => null]);
            return [$c, $senha, $marca];
        });
        if (is_string($res)) return back()->withErrors($res);
        [$c, $senha, $marca] = $res;
        $v = redirect("/painel/clientes/{$c->id}")->with('ok', $marca ? 'Cliente cadastrado e horário marcado.' : 'Cliente cadastrado.');
        return $senha ? $v->with('senha', $senha) : $v;
    }

    public function mensagens() { return view('painel.mensagens', ['fila' => Mensagens::fila(), 'hoje' => Mensagem::whereDate('created_at', today())->count()]); }

    public function mensagemEnviada(Request $r)
    {
        $m = Mensagens::fila()->flatten(1)->firstWhere('chave', $r->validate(['chave' => 'required|string|max:60'])['chave']);
        if ($m) Mensagem::firstOrCreate(['chave' => $m->chave], ['cliente_id' => $m->cliente->id, 'tipo' => $m->tipo, 'user_id' => $this->eu()->id]);
        return back()->with('ok', 'Anotado. Essa mensagem não aparece de novo.');
    }

    public function vender(Request $r, Cliente $cliente)
    {
        $r->merge(['valor' => $this->numero($r->input('valor'))]);
        $d = $r->validate(['descricao' => 'required|string|max:80', 'sessoes' => 'required|integer|between:0,100', 'valor' => 'required|numeric|between:1,50000', 'vence_em' => 'required|date_format:Y-m-d', 'forma' => ['nullable', Rule::in(array_keys(Venda::FORMAS))]], ['valor.*' => 'Confira o valor. Exemplo: 800,00.'], ['descricao' => 'descrição']);
        DB::transaction(function () use ($d, $cliente) {
            $cliente->vendas()->create(['descricao' => $d['descricao'], 'sessoes' => $d['sessoes'], 'centavos' => (int) round($d['valor'] * 100), 'vence_em' => $d['vence_em'], 'forma' => $d['forma'] ?? null, 'pago_em' => empty($d['forma']) ? null : now(), 'user_id' => $this->eu()->id]);
            if ($d['sessoes']) { $cliente->increment('sessoes_total', $d['sessoes']); $cliente->update(['pacote' => $d['descricao']]); }
        });
        return back()->with('ok', 'Venda registrada.'.($d['sessoes'] ? " {$d['sessoes']} ".($d['sessoes'] == 1 ? 'sessão entrou' : 'sessões entraram').' no saldo.' : ''));
    }

    private function numero(mixed $v): mixed { $v = preg_replace('/[^\d.,]/', '', (string) $v); return str_contains($v, ',') ? str_replace(['.', ','], ['', '.'], $v) : (preg_match('/^\d{1,3}(\.\d{3})+$/', $v) ? str_replace('.', '', $v) : $v); }

    public function venda(Request $r, Venda $venda, string $acao)
    {
        if ($acao === 'receber') {
            $d = $r->validate(['forma' => ['required', Rule::in(array_keys(Venda::FORMAS))]]);
            if (! $venda->pago_em) $venda->update($d + ['pago_em' => now()]);
            return back()->with('ok', 'Pagamento recebido.');
        }
        if ($acao === 'reabrir') { abort_unless($this->eu()->papel === 'dona', 403); $venda->update(['pago_em' => null, 'forma' => null]); return back()->with('ok', 'Pagamento voltou para em aberto.'); }
        if ($venda->pago_em) return back()->withErrors('Uma venda paga não pode ser cancelada. A direção precisa reabrir primeiro.');
        $c = $venda->cliente; if ($c->saldo() < $venda->sessoes) return back()->withErrors('Parte dessas sessões já foi usada. Não dá para cancelar.');
        DB::transaction(function () use ($venda, $c) { if ($venda->sessoes) $c->decrement('sessoes_total', $venda->sessoes); $venda->delete(); });
        return back()->with('ok', 'Venda cancelada e sessões retiradas do saldo.');
    }

    public function bloquear(Request $r)
    {
        $d = $r->validate(['profissional_id' => ['nullable', Rule::in($this->equipe()->pluck('id'))], 'de' => 'required|date_format:Y-m-d|after_or_equal:today', 'ate' => 'required|date_format:Y-m-d|after_or_equal:de', 'motivo' => 'nullable|string|max:80'], ['ate.after_or_equal' => 'O último dia precisa ser igual ou depois do primeiro.']);
        Bloqueio::create($d);
        $n = Agendamento::ativos()->where('estado', '!=', 'concluido')->where('inicio', '>', now())->whereBetween('inicio', [$d['de'].' 00:00:00', $d['ate'].' 23:59:59'])->when($d['profissional_id'] ?? null, fn ($q, $p) => $q->where('profissional_id', $p))->count();
        return back()->with('ok', 'Agenda fechada.'.($n ? " Atenção: já há {$n} ".($n === 1 ? 'horário marcado' : 'horários marcados').' nesse período. Remarque com as pessoas.' : ''));
    }

    public function desbloquear(Bloqueio $bloqueio) { $bloqueio->delete(); return back()->with('ok', 'Agenda aberta de novo.'); }

    public function chamar(Request $r, Agendamento $agendamento)
    {
        $a = $this->daAgenda($agendamento); $d = $r->validate(['sala' => ['required', Rule::in(config('clinica.salas'))]]);
        abort_unless($a->inicio->isToday() && in_array($a->estado, ['marcado', 'confirmado', 'a_caminho', 'atrasado', 'chegou'], true), 422, 'Esse horário não pode ser chamado agora.');
        $a->update(['estado' => 'chegou', 'chamado_em' => now(), 'sala' => $d['sala']]);
        return back()->with('ok', $a->cliente->primeiro().' na TV: '.$d['sala'].'.');
    }

    public function tv() { return view('painel.tv'); }

    public function chamadas()
    {
        return Agendamento::with('cliente.user')->whereDate('chamado_em', today())->latest('chamado_em')->take(6)->get()->map(fn ($a) => ['id' => $a->id.'-'.$a->chamado_em->timestamp, 'nome' => Chamada::nome($a->cliente->nome()), 'sala' => $a->sala, 'hora' => $a->chamado_em->format('H:i')]);
    }

    public function declaracao(Agendamento $agendamento)
    {
        $a = $this->daAgenda($agendamento); abort_unless($a->estado === 'concluido', 404);
        return view('impressos.declaracao', ['a' => $a->load(['cliente.user', 'servico', 'profissional'])]);
    }
}
