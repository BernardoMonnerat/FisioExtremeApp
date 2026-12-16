<!doctype html><html lang="pt-BR"><head>@include('partes.cabeca')<title>Pausa de 3 minutos | Fisio Xtreme</title><link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}"></head><body class="treino"><main id="tela"></main>
<script src="/js/corpo3d.js?v={{ filemtime(public_path('js/corpo3d.js')) }}"></script><script src="/js/comum.js?v={{ filemtime(public_path('js/comum.js')) }}"></script>
<script>window.ITENS = {{ Js::from($itens->map(fn ($x) => ['nome' => $x->nome, 'como' => $x->como, 'cuidado' => $x->cuidado, 'desenho' => $x->desenho])) }};</script>
<script src="/js/pausa.js?v={{ filemtime(public_path('js/pausa.js')) }}"></script></body></html>
