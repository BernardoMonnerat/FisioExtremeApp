@extends('painel.base')
@section('titulo', $c->nome())
@section('tela')
<div class="titulo"><div><h1>{{ $c->nome() }}</h1><p>{{ $c->servico?->nome }} com {{ $c->profissional?->name }}</p></div></div>@include('painel.senha')
<div class="grade grade-igual"><section class="cartao"><header><h2>Cadastro</h2></header><dl class="pilha">@foreach (['Telefone' => $c->user->telefone, 'E-mail' => $c->user->email, 'Emergência' => trim($c->emergencia_nome.' '.$c->emergencia_telefone), 'Pacote' => $c->sessoes_total ? $c->pacote.': '.$c->saldo().' restantes' : 'Sem pacote'] as $t => $v)<div><dt class="suave pequeno">{{ $t }}</dt><dd><b>{{ $v ?: 'Não informado' }}</b></dd></div>@endforeach</dl><p class="dica" style="margin-top:16px">Informações de saúde ficam visíveis só para os profissionais.</p></section><div class="pilha" style="gap:16px">@include('painel.horarios')@include('painel.pagamentos')</div></div>
@endsection
