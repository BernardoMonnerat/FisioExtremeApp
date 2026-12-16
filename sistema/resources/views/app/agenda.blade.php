@extends('app.base')
@section('titulo', 'Agenda | Fisio Xtreme')
@section('tela')
@php($aba = in_array(request('aba'), ['marcar', 'feitas']) ? request('aba') : 'proximos')
<header class="faixa"><h1>Agenda</h1><nav class="abas" aria-label="Agenda">@foreach (['proximos' => 'Próximos', 'marcar' => 'Marcar', 'feitas' => 'Já fiz'] as $k => $n)<a href="/app/agenda{{ $k === 'proximos' ? '' : '?aba='.$k }}" @if ($aba === $k) aria-current="page" @endif>{{ $n }}</a>@endforeach</nav></header>
<main class="conteudo">
@if ($aba === 'proximos' || session('ok') || $errors->any() || $ofertas->isNotEmpty() || $pedidos->isNotEmpty())<div class="pilha">@include('partes.avisos')@include('app.oferta')
@if ($aba === 'proximos')
@foreach ($pedidos as $p)<section class="cartao pilha" data-chave="pedido-{{ $p->id }}"><span class="selo" data-e="marcado" style="justify-self:start">Esperando a clínica</span><h2>{{ ucfirst($p->inicio->translatedFormat('l, j/m')) }} às {{ $p->inicio->format('H:i') }}</h2><p>{{ $p->servico->nome }}{{ $p->agendamento ? '. No lugar de '.$p->agendamento->inicio->format('d/m \à\s H:i').', que continua valendo até a resposta.' : '' }}</p></section>@endforeach
@forelse ($futuros as $a)
<section class="cartao pilha" data-chave="ag-{{ $a->id }}"><div class="prox"><time datetime="{{ $a->inicio->toDateString() }}">{{ $a->inicio->translatedFormat('D') }}<b>{{ $a->inicio->format('d') }}</b></time><div><p class="h">{{ $a->inicio->isToday() ? 'Hoje' : ($a->inicio->isTomorrow() ? 'Amanhã' : ucfirst($a->inicio->translatedFormat('l'))) }} às {{ $a->inicio->format('H:i') }}</p><p class="suave">{{ $a->servico->nome }} com {{ $a->profissional->primeiro() }}</p><span class="selo" style="margin-top:8px" data-e="{{ $a->estado }}">{{ $a->rotulo() }}</span></div></div>
@if ($a->estado === 'marcado')<form method="post" action="/app/agenda/{{ $a->id }}/estado">@csrf<button class="bt bt-agua bt-cheio" name="estado" value="confirmado">@include('partes.icone', ['n' => 'check'])Confirmar presença</button></form>@endif
<div class="linha">@if ($a->inicio->gte(now()->addHours(config('clinica.remarcar_ate_horas'))))<button class="bt bt-leve bt-p cresce" data-horario data-servico="{{ $a->servico_id }}" data-remarcar="{{ $a->id }}" data-nome="Remarcar {{ $a->servico->nome }}">Remarcar</button>@else<a class="bt bt-leve bt-p cresce" href="https://wa.me/{{ config('clinica.whatsapp') }}" target="_blank" rel="noopener">Remarcar no WhatsApp</a>@endif
<form class="cresce" method="post" action="/app/agenda/{{ $a->id }}/desmarcar" data-confirma="Desmarcar {{ $a->inicio->translatedFormat('l') }} às {{ $a->inicio->format('H:i') }}? A vaga vai para outra pessoa.">@csrf<button class="bt bt-texto bt-p bt-cheio">Desmarcar</button></form></div></section>
@empty<section class="cartao pilha"><h2>Nada marcado por enquanto</h2><a class="bt bt-forte" href="/app/agenda?aba=marcar">Marcar um horário</a></section>@endforelse
@endif</div>@endif
@if ($aba === 'marcar')
<section class="pilha"><h2>O que você quer marcar?</h2><div class="lista">@foreach ($servicos as $s)<button type="button" class="vai-linha" data-horario data-servico="{{ $s->id }}" data-nome="{{ $s->nome }}"><span class="q">@include('partes.icone', ['n' => ['Drenagem linfática' => 'hand', 'Pilates' => 'dumbbell', 'RPG' => 'person-standing', 'Nutrição' => 'clipboard-pen'][$s->nome] ?? 'heart-pulse'])</span><span><b>{{ $s->nome }}</b><small>Ver horários livres</small></span>@include('partes.icone', ['n' => 'chevron-right'])</button>@endforeach</div></section>
<section class="pilha"><h2>Não achou um horário bom?</h2><p class="suave">Entre na lista de espera. Quando alguém desmarca, a vaga aparece aqui para você.</p>
@foreach ($esperas as $e)<div class="cartao linha entre" style="flex-wrap:nowrap"><p><b>{{ $e->servico->nome }}</b><br><span class="suave">{{ ['manha' => 'De manhã', 'tarde' => 'À tarde', 'qualquer' => 'Qualquer horário'][$e->periodo] }}</span></p><form method="post" action="/app/espera/{{ $e->id }}/sair">@csrf<button class="bt bt-texto">Sair da lista</button></form></div>@endforeach
<button class="bt bt-leve" data-abre="folha-espera">@include('partes.icone', ['n' => 'plus'])Entrar na lista</button></section>
@elseif ($aba === 'feitas')
<section class="pilha"><h2>Últimas sessões</h2>@if ($passados->isEmpty())<p class="suave">Suas sessões aparecem aqui depois do atendimento.</p>@endif<div class="lista">@foreach ($passados as $a)<a class="vai-linha" href="/app/agenda/{{ $a->id }}/declaracao"><span class="q">@include('partes.icone', ['n' => 'check'])</span><span><b>{{ $a->servico->nome }}</b><small>{{ $a->inicio->translatedFormat('j \d\e F, H:i') }}</small></span><span class="agir">Declaração</span></a>@endforeach</div></section>
@endif
</main>
<dialog class="folha" id="folha-espera" aria-labelledby="t-esp"><div><h2 id="t-esp">Entrar na lista de espera</h2><form method="post" action="/app/espera" class="pilha-g">@csrf<label>Serviço<select name="servico_id">@foreach ($servicos as $s)<option value="{{ $s->id }}" @selected($s->id === $c->servico_id)>{{ $s->nome }}</option>@endforeach</select></label><fieldset style="border:0;padding:0;margin:0" class="pilulas"><legend style="font-weight:650;margin-bottom:8px">Período</legend>@foreach (['qualquer' => 'Qualquer', 'manha' => 'Manhã', 'tarde' => 'Tarde'] as $v => $t)<label><input type="radio" name="periodo" value="{{ $v }}" @checked($v === 'qualquer')><span>{{ $t }}</span></label>@endforeach</fieldset><button class="bt bt-agua">Entrar na lista</button><button type="button" class="bt bt-leve" data-fecha>Voltar</button></form></div></dialog>
<dialog class="folha" id="folha-hora" aria-labelledby="t-hora"><div><div><h2 id="t-hora"></h2><p class="suave" id="com"></p></div><div id="escolha" aria-live="polite"></div><form method="post" action="/app/agenda/pedir" id="f-hora" class="pilha">@csrf<input type="hidden" name="servico_id"><input type="hidden" name="remarcar"><input type="hidden" name="dia"><input type="hidden" name="hora"><button class="bt bt-forte" data-trava disabled>Escolha um horário</button><button type="button" class="bt bt-leve" data-fecha>Voltar</button></form></div></dialog>
@endsection
@section('script')<script>
// Adaptado do seletor de horários (21st.dev).
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-horario]'); if (!b) return;
  const d = document.getElementById('folha-hora'), f = document.getElementById('f-hora'), caixa = document.getElementById('escolha'), ok = f.querySelector('.bt-forte');
  document.getElementById('t-hora').textContent = b.dataset.nome; document.getElementById('com').textContent = ''; caixa.innerHTML = '<p class="suave">Buscando os horários livres…</p>';
  f.servico_id.value = b.dataset.servico; f.remarcar.value = b.dataset.remarcar || ''; ok.disabled = true; ok.textContent = 'Escolha um horário'; d.showModal();
  let j; try { const r = await fetch(`/app/agenda/horarios?servico=${b.dataset.servico}&remarcar=${b.dataset.remarcar || ''}`, { headers: { Accept: 'application/json' } }); if (!r.ok) throw 0; j = await r.json(); } catch { caixa.innerHTML = '<p>Não deu para carregar a agenda. Confira a internet e tente de novo.</p>'; return; }
  document.getElementById('com').textContent = 'Com ' + j.profissional; let dia = j.dias.find(x => x.horas.length), hora;
  if (!dia) { caixa.innerHTML = '<p>Sem horários livres nas próximas duas semanas. Entre na lista de espera e avisamos se abrir uma vaga.</p>'; return; }
  const pinta = () => {
    caixa.innerHTML = `<div class="pilha"><div class="dias" role="group" aria-label="Dias">${j.dias.map((x, i) => `<button type="button" data-i="${i}" ${x.horas.length ? '' : 'disabled data-trava'} aria-pressed="${x === dia}" aria-label="${x.extenso}${x.horas.length ? '' : ', sem horário'}"><span>${x.semana}</span><b>${x.dia}</b></button>`).join('')}</div><h3>${dia.extenso[0].toUpperCase() + dia.extenso.slice(1)}</h3><div class="horas" role="group" aria-label="Horários">${dia.horas.map(h => `<button type="button" data-h="${h}" aria-pressed="${h === hora}">${h}</button>`).join('')}</div></div>`;
    f.dia.value = dia.data; f.hora.value = hora || ''; ok.disabled = !hora; ok.textContent = hora ? `Pedir ${dia.semana} ${dia.dia}, às ${hora}` : 'Escolha um horário';
  };
  caixa.onclick = e => { const i = e.target.closest('[data-i]'), h = e.target.closest('[data-h]'); if (i) { dia = j.dias[i.dataset.i]; hora = null; pinta(); caixa.querySelector(`[data-i="${i.dataset.i}"]`).focus(); } if (h) { hora = h.dataset.h; pinta(); caixa.querySelector(`[data-h="${hora}"]`).focus(); } }; pinta();
});
acompanhar('/app/novidades', '{{ App\Regras\Versao::cliente($c) }}');
</script>@endsection
