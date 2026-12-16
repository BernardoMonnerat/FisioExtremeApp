@extends('painel.base')
@section('titulo', 'Encaixes')
@section('tela')
<div class="titulo"><div><h1>Encaixes</h1><p>Quando alguém desmarca, o app oferece a vaga à lista de espera. O primeiro que aceitar reserva e você confirma.</p></div></div>
<div class="grade grade-igual"><section class="cartao"><header><h2>Vagas abertas</h2></header>@forelse ($vagas as $v)<div class="hora-vaga">@include('painel.vaga')</div>@empty<p class="suave">Nenhuma vaga aberta. Ao desmarcar um horário em Meu dia, ela aparece aqui.</p>@endforelse
@if ($preenchidas->isNotEmpty())<h2 style="margin:22px 0 8px">{{ $preenchidas->count() }} {{ $preenchidas->count() === 1 ? 'vaga reaproveitada' : 'vagas reaproveitadas' }} em 30 dias</h2>@foreach ($preenchidas->take(6) as $v)<p class="pede"><span><b>{{ $v->cliente->nome() }}</b>, {{ $v->inicio->format('d/m \à\s H:i') }}, {{ $v->servico->nome }}</span></p>@endforeach @endif</section>
<section class="cartao"><header><h2>Lista de espera</h2></header>@forelse ($fila as $e)<article class="pede" data-chave="fila-{{ $e->id }}"><p><a class="nome" href="/painel/clientes/{{ $e->cliente_id }}">{{ $e->cliente->nome() }}</a><br>{{ $e->servico->nome }}, {{ ['manha' => 'de manhã', 'tarde' => 'à tarde', 'qualquer' => 'qualquer horário'][$e->periodo] }}<br><span class="suave pequeno">Esperando desde {{ $e->created_at->format('d/m') }}</span></p></article>@empty<p class="suave">A lista está vazia.</p>@endforelse</section></div>
@endsection
@section('script')<script>acompanhar('/painel/novidades', '{{ App\Regras\Versao::painel() }}')</script>@endsection
