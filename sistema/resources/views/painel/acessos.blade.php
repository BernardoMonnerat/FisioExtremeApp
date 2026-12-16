@extends('painel.base')
@section('titulo', 'Acessos')
@section('tela')
<div class="titulo"><div><h1>Quem abriu as fichas</h1><p>{{ $de ? 'Só a ficha de '.$de->nome().'.' : 'Toda abertura de ficha fica registrada e ninguém apaga.' }}</p></div>@if ($de)<a class="bt bt-leve" href="/painel/acessos">Ver todos</a>@endif</div>
<section class="cartao rolagem">@if ($itens->isEmpty())<p class="suave">Nenhum registro ainda.</p>@else<table class="tabela simples"><thead><tr><th>Quando</th><th>Quem</th><th>O que fez</th><th>Cliente</th></tr></thead><tbody>@foreach ($itens as $x)<tr><td>{{ $x->created_at->format('d/m \à\s H:i') }}</td><td>{{ $x->user->name }}</td><td>{{ ucfirst($x->acao) }}</td><td><a href="/painel/acessos?cliente={{ $x->cliente_id }}">{{ $x->cliente->nome() }}</a></td></tr>@endforeach</tbody></table>@endif</section>
<div class="linha" style="margin-top:14px">@if ($itens->previousPageUrl())<a class="bt bt-leve" href="{{ $itens->previousPageUrl() }}">Mais recentes</a>@endif @if ($itens->nextPageUrl())<a class="bt bt-leve" href="{{ $itens->nextPageUrl() }}">Mais antigos</a>@endif</div>
@endsection
