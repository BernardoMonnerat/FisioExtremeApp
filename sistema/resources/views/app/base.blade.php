<!doctype html><html lang="pt-BR"><head>@include('partes.cabeca')<title>@yield('titulo', 'Fisio Xtreme')</title><link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><meta name="apple-mobile-web-app-title" content="Fisio Xtreme"></head><body>
<div data-vivo>@yield('tela')</div>
@php($aqui = ['medir' => 'corpo', 'jornada' => 'corpo', 'diario' => 'corpo', 'conquistas' => 'corpo', 'duvida' => 'exercicios', 'dicas' => ''][request()->segment(2)] ?? request()->segment(2) ?? '')
<nav class="barra" aria-label="Menu">
@foreach ([['', 'house', 'Início'], ['agenda', 'calendar-days', 'Agenda'], ['exercicios', 'dumbbell', 'Treino'], ['corpo', 'person-standing', 'Corpo'], ['ficha', 'user', 'Perfil']] as [$u, $i, $t])<a href="/app/{{ $u }}" @if ($aqui === $u) aria-current="page" @endif><span>@include('partes.icone', ['n' => $i])</span>{{ $t }}</a>@endforeach
</nav>
<script src="/js/corpo3d.js?v={{ filemtime(public_path('js/corpo3d.js')) }}"></script><script src="/js/comum.js?v={{ filemtime(public_path('js/comum.js')) }}"></script>
<script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');</script>@yield('script')</body></html>
