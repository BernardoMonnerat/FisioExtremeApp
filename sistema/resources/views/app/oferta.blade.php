@foreach ($ofertas as $o)
<section class="cartao luz pilha" data-chave="oferta-{{ $o->id }}-{{ $o->estado }}">
@if ($o->estado === 'oferecida')<p class="quando"><small>Surgiu uma vaga para você</small>{{ ucfirst($o->vaga->inicio->translatedFormat('l, j/m')) }} às {{ $o->vaga->inicio->format('H:i') }}</p><p>{{ $o->vaga->servico->nome }} com {{ $o->vaga->profissional->primeiro() }}. Quem aceitar primeiro fica com ela.</p>
<div class="linha"><form class="cresce" method="post" action="/app/ofertas/{{ $o->id }}/aceitar">@csrf<button class="bt bt-forte bt-cheio">Quero a vaga</button></form><form method="post" action="/app/ofertas/{{ $o->id }}/recusar">@csrf<button class="bt bt-leve">Agora não</button></form></div>
@else<p class="quando"><small>Vaga reservada para você</small>{{ ucfirst($o->vaga->inicio->translatedFormat('l, j/m')) }} às {{ $o->vaga->inicio->format('H:i') }}</p><p>Falta só a clínica confirmar. Esta tela muda sozinha.</p>@endif
</section>@endforeach
