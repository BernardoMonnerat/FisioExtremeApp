@extends('app.base')
@section('titulo', 'Medir movimento | Fisio Xtreme')
@section('tela')
<header class="faixa"><h1>Medir o movimento</h1><p>Veja em graus até onde você já chega.</p>@include('app.abas-corpo')</header>
<main class="conteudo medir">@if ($c->pausado())@include('app.pausa')@else
<section class="pilha"><div class="pilulas" id="movs" role="radiogroup" aria-label="Movimento">@foreach (config('clinica.movimentos') as $k => $m)<label><input type="radio" name="m" value="{{ $k }}" @checked($k === $movimento)><span>{{ $m['nome'] }}</span></label>@endforeach</div>
<div class="lados" role="group" aria-label="Lado" style="justify-self:start"><button type="button" data-l="d" aria-pressed="{{ $lado === 'd' ? 'true' : 'false' }}">Direito</button><button type="button" data-l="e" aria-pressed="{{ $lado === 'e' ? 'true' : 'false' }}">Esquerdo</button></div></section>
<section class="pilha"><div class="cena"><div id="cena"></div><p class="graus" aria-live="off"><span id="g">0</span>°<small id="meta"></small></p></div>
<label>Deixe o boneco igual ao seu movimento<input type="range" id="r" min="0" max="140" value="0"></label><button class="bt bt-agua" id="salvar" disabled>Mova o boneco para medir</button><div id="resp" aria-live="polite"></div></section>
<section class="cartao pilha"><h2>Medir com o celular</h2><p id="como"></p><button class="bt bt-forte" id="comecar">Começar com o celular</button><p class="aviso aviso-erro" id="semsensor" hidden></p></section>
<p class="suave pequeno">Pare se doer. Esta medida ajuda no acompanhamento e não substitui a avaliação do profissional.</p>
@endif</main>
@endsection
@section('script')@if (! $c->pausado())<script>window.MEDIR = {{ Js::from(['movs' => config('clinica.movimentos'), 'm' => $movimento, 'l' => $lado, 'ultimas' => (object) $ultimas->all()]) }};</script><script src="/js/medir.js?v={{ filemtime(public_path('js/medir.js')) }}"></script>@endif @endsection
