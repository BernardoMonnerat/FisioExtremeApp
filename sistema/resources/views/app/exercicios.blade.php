@extends('app.base')
@section('titulo', 'Treino | Fisio Xtreme')
@section('tela')
<header class="faixa"><h1>{{ $plano?->titulo ?? 'Treino' }}</h1>@if ($plano)<p>{{ $plano->itens->count() }} exercícios, cerca de {{ $plano->minutos() }} min. Montado por {{ $plano->profissional->name }}.</p>@endif</header>
<main class="conteudo">@include('partes.avisos')
@if ($plano && $plano->itens->isNotEmpty())
@if ($plano->orientacoes)<p class="aviso" style="background:var(--azul-100)">@include('partes.icone', ['n' => 'info'])<span style="font-weight:500">{{ $plano->orientacoes }}</span></p>@endif
@if ($pausado)@include('app.pausa')@endif
<div class="lista">@foreach ($plano->itens as $i)<button type="button" class="vai-linha exe" data-chave="item-{{ $i->id }}" data-ver="{{ $i->id }}">@include('partes.demonstracao', ['x' => $i->exercicio])<span><b>{{ $i->exercicio->nome }}</b><small>{{ $i->medida() }}</small>@if ($i->recado)<small style="color:var(--laranja-forte)">{{ $i->recado }}</small>@endif<span class="agir">Ver como fazer</span></span>@include('partes.icone', ['n' => 'chevron-right'])</button>@endforeach</div>
@if (! $pausado)<div class="fixo"><a class="bt bt-forte" href="/app/treino">@include('partes.icone', ['n' => 'play'])Começar o treino</a></div>@endif
@if (! $pausado)<a class="vai-linha" href="/app/pausa"><span class="q">@include('partes.icone', ['n' => 'clock'])</span><span><b>Pausa de 3 minutos</b><small>Para soltar o corpo no meio do dia</small></span>@include('partes.icone', ['n' => 'chevron-right'])</a>@endif
@else<section class="cartao pilha"><h2>Seu treino ainda não chegou</h2><p>Assim que o profissional montar, ele aparece aqui.</p></section>@endif
</main>
@endsection
@section('script')<dialog class="folha" id="ver" aria-labelledby="v-n"><div><div id="v-d"></div><div class="pilha"><h2 id="v-n"></h2><div class="chips" id="v-m"></div><ol class="passo-a-passo"><li>@include('partes.icone', ['n' => 'repeat'])<span id="v-s"></span></li><li>@include('partes.icone', ['n' => 'timer'])<span id="v-p"></span></li><li>@include('partes.icone', ['n' => 'info'])<span id="v-c"></span></li><li>@include('partes.icone', ['n' => 'triangle-alert'])<span id="v-u"></span></li></ol></div><a class="bt bt-agua" id="v-f" href="#">@include('partes.icone', ['n' => 'video'])Estou fazendo certo?</a><button class="bt bt-leve" data-fecha>Fechar</button></div></dialog>
<script>
const IT = {{ Js::from($plano ? $plano->itens->mapWithKeys(fn ($i) => [$i->id => ['ex' => $i->exercicio_id, 'nome' => $i->exercicio->nome, 'medida' => $i->medida(), 'descanso' => $i->descanso ? 'Descanso de '.$i->descanso.' segundos' : null, 'como' => $i->exercicio->como, 'cuidado' => $i->exercicio->cuidado, 'desenho' => $i->exercicio->desenho, 'video' => $i->exercicio->video ? '/midia/exercicio/'.$i->exercicio_id : null]]) : []) }};
document.addEventListener('click', e => { const b = e.target.closest('[data-ver]'); if (!b) return; const x = IT[b.dataset.ver]; if (!x) return location.reload(); const $ = i => document.getElementById(i), d = $('v-d');
  $('v-n').textContent = x.nome; $('v-f').href = '/app/duvida/' + x.ex; $('v-c').textContent = x.como; for (const [k, v] of [['v-s', x.medida], ['v-p', x.descanso], ['v-u', x.cuidado]]) { $(k).textContent = v ?? ''; $(k).parentNode.hidden = !v; } $('v-m').innerHTML = x.video ? '' : Corpo.musculos(x.desenho).map(m => `<span>${m}</span>`).join(''); $('ver').showModal();
  if (x.video) { d.innerHTML = '<video autoplay loop muted playsinline controls></video>'; d.firstChild.src = x.video; } else { d.innerHTML = '<div class="palco-mini" style="height:260px;width:100%;aspect-ratio:auto"></div>'; d.firstChild.dataset.corpo = x.desenho; d.firstChild.dataset.nome = x.nome; Corpo.montar(d.firstChild); } });
document.getElementById('ver').addEventListener('close', () => document.getElementById('v-d').innerHTML = '');
acompanhar('/app/novidades', '{{ App\Regras\Versao::cliente($c) }}')</script>@endsection
