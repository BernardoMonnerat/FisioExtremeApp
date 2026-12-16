@extends('impressos.base')
@section('titulo', 'Declaração de comparecimento')
@section('papel')
<h1>Declaração de comparecimento</h1>
<p style="font-size:19px;line-height:1.7">Declaramos que <b>{{ $a->cliente->nome() }}</b> compareceu a esta clínica em {{ $a->inicio->translatedFormat('j \d\e F \d\e Y') }}, das {{ $a->inicio->format('H:i') }} às {{ $a->fim->format('H:i') }}, para atendimento.</p>
<p>{{ explode(',', config('clinica.cidade'))[0] }}, {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>
<div class="ass">{{ $a->profissional->name }}<br><span class="suave">{{ $a->profissional->registro }}</span></div>
@endsection
