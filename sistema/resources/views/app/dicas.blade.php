@extends('app.base')
@section('titulo', 'Dicas | Fisio Xtreme')
@section('tela')
<header class="faixa"><div class="linha volta"><a class="bt bt-vidro bt-ic" href="/app" aria-label="Voltar">@include('partes.icone', ['n' => 'chevron-left'])</a><h1>Dicas da clínica</h1></div><p>Pequenos cuidados para o dia a dia.</p></header>
<main class="conteudo"><div class="lista">@forelse ($dicas as $d)<article class="cartao" style="display:grid;grid-template-columns:auto 1fr;gap:14px"><span class="q">@include('partes.icone', ['n' => $d->icone])</span><div><h2 style="font-size:17.5px">{{ $d->titulo }}</h2><p style="margin-top:4px">{{ $d->texto }}</p></div></article>@empty<section class="cartao"><p class="suave">A clínica ainda não publicou dicas.</p></section>@endforelse</div><p class="dica">São orientações gerais. O que o seu profissional disser para você vem primeiro.</p></main>
@endsection
