@extends('app.base')
@section('titulo', 'Estou fazendo certo? | Fisio Xtreme')
@section('tela')
<header class="faixa"><div class="linha volta"><a class="bt bt-vidro bt-ic" href="/app/exercicios" aria-label="Voltar">@include('partes.icone', ['n' => 'chevron-left'])</a><h1>Estou fazendo certo?</h1></div><p>Filme o exercício e o profissional responde por aqui.</p></header>
<main class="conteudo">@include('partes.avisos')
<form method="post" enctype="multipart/form-data" class="cartao pilha" id="f" data-camera="user">@csrf<h2>{{ $x->nome }}</h2>
<div class="camera"><video id="v" muted playsinline hidden></video><span class="rec" id="rec" hidden>Gravando 0 s</span></div>
<div class="linha"><button type="button" class="bt bt-agua cresce" id="gravar">@include('partes.icone', ['n' => 'video'])<span>Abrir a câmera</span></button><label class="bt bt-leve cresce" style="display:inline-flex">@include('partes.icone', ['n' => 'upload'])Escolher vídeo<input type="file" name="video" id="arq" accept="video/*" class="so-leitor" style="min-height:0"></label></div>
<p class="dica" id="dica" aria-live="polite">Até 60 segundos, com o corpo inteiro aparecendo. Apoie o celular ou peça ajuda a alguém.</p>
<label>O que você quer saber? <small>Opcional</small><input name="texto" maxlength="400" value="{{ old('texto') }}"></label><button class="bt bt-forte" id="envia">Enviar para a clínica</button>
<p class="dica">Só você e quem cuida de você assistem. O vídeo é apagado 30 dias depois da resposta, e você pode apagar antes.</p></form>
@if ($videos->isNotEmpty())<section class="pilha"><h2>Seus vídeos</h2>@foreach ($videos as $v)<article class="cartao carta" data-chave="vd-{{ $v->id }}"><div class="cab"><h3>{{ $v->exercicio->nome }}</h3><span class="selo" data-e="{{ $v->respondido_em ? 'feito' : 'marcado' }}">{{ $v->respondido_em ? 'Respondido' : 'Esperando' }}</span></div><p class="suave pequeno">Enviado em {{ $v->created_at->translatedFormat('j \d\e F') }}</p>
@if ($v->arquivo)<video src="/midia/video/{{ $v->id }}#t=0.1" controls playsinline preload="metadata" aria-label="Seu vídeo: {{ $v->exercicio->nome }}"></video>@endif
@if ($v->texto)<p>Você perguntou: {{ $v->texto }}</p>@endif
@if ($v->respondido_em)<div class="resposta" data-v="{{ $v->veredito }}"><p><b>{{ App\Models\DuvidaVideo::VEREDITOS[$v->veredito] }}</b></p>@if ($v->resposta)<p>{{ $v->resposta }}</p>@endif<p class="pequeno">{{ $v->profissional?->name }}, em {{ $v->respondido_em->format('d/m') }}</p></div>@endif
<form method="post" action="/app/videos/{{ $v->id }}/apagar" data-confirma="Apagar este vídeo e a resposta?">@csrf<button class="bt bt-texto bt-p" style="padding-inline:0">Apagar</button></form></article>@endforeach</section>@endif
</main>
@endsection
@section('script')<script src="/js/gravar.js?v={{ filemtime(public_path('js/gravar.js')) }}"></script>@endsection
