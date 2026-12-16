@extends('painel.base')
@section('titulo', 'Mensagens')
@section('tela')
@php($n = $fila->flatten(1)->count())
<div class="titulo"><div><h1>Mensagens de hoje</h1><p>{{ $n ? $n.' '.($n === 1 ? 'pronta' : 'prontas').' para enviar' : 'Tudo enviado' }}{{ $hoje ? ', '.$hoje.' já '.($hoje === 1 ? 'saiu' : 'saíram') : '' }}. Abra o WhatsApp, envie e marque como enviada.</p></div>@if (auth('web')->user()->papel === 'dona')<a class="bt bt-leve" href="/painel/clinica#textos">@include('partes.icone', ['n' => 'clipboard-pen'])Mudar os textos</a>@endif</div>
@if (! $n)<section class="cartao"><h2>Nenhuma mensagem esperando</h2><p class="suave">Lembretes, faltas, aniversários e pagamentos aparecem aqui sozinhos.</p></section>@endif
<div class="fila">@foreach ($fila as $tipo => $ms)<section class="cartao"><header><h2>{{ config("mensagens.$tipo.titulo") }}</h2><b>{{ $ms->count() }}</b></header>@foreach ($ms as $m)<article class="pede" data-chave="{{ $m->chave }}"><p><a class="nome" href="/painel/clientes/{{ $m->cliente->id }}">{{ $m->cliente->nome() }}</a><br><span class="suave">{{ $m->motivo }}</span></p><p class="fala">{{ $m->texto }}</p><div class="linha">@include('partes.zap', ['tel' => $m->cliente->user->telefone, 'texto' => $m->texto])<form method="post" action="/painel/mensagens">@csrf<input type="hidden" name="chave" value="{{ $m->chave }}"><button class="bt bt-leve bt-p">@include('partes.icone', ['n' => 'check'])Já enviei</button></form></div></article>@endforeach</section>@endforeach</div>
@endsection
