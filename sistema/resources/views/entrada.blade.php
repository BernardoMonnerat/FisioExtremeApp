<!doctype html><html lang="pt-BR"><head>@include('partes.cabeca')<title>Fisio Xtreme | Entrar</title>
<style>
body{min-height:100dvh;display:grid;grid-template-columns:1.05fr 1fr;background:#fff}
.vitrine{position:sticky;top:0;height:100dvh;overflow:hidden;padding:40px clamp(28px,5vw,76px) 0;display:grid;grid-template-rows:auto auto 1fr;gap:clamp(22px,4vh,40px);color:#fff;background:radial-gradient(circle 190px at 96% 22%,rgb(255 255 255/14%) 99%,transparent),radial-gradient(circle 120px at 2% 78%,rgb(255 255 255/12%) 99%,transparent),radial-gradient(circle 46px at 74% 9%,rgb(255 255 255/16%) 97%,transparent),linear-gradient(165deg,#1b6ae2,#3f97ff)}
.vitrine h1{font-size:clamp(34px,3.7vw,54px);max-width:14ch;font-weight:600}.vitrine h1+p{margin-top:14px;font-size:18px;max-width:34ch}
.fone-e{width:min(340px,100%);height:100%;margin-inline:auto;border:9px solid #0b1d3c;border-bottom:0;border-radius:46px 46px 0 0;overflow:hidden;background:#0b1d3c;box-shadow:0 30px 70px rgb(6 34 88/40%)}.fone-e img{display:block;width:100%;height:auto;border-radius:36px 36px 0 0}
.porta{display:grid;place-items:center;padding:40px 20px}.porta>div{width:min(100%,430px);display:grid;gap:28px}.porta h2{font-size:26px}.porta form{display:grid;gap:16px}.gente{display:grid;gap:10px}.outros .gente{grid-template-columns:repeat(2,minmax(0,1fr));margin-top:6px}.outros .vai-linha{grid-template-columns:1fr;min-height:64px}.porta summary{list-style:none;min-height:46px;display:flex;align-items:center;justify-content:space-between;font-weight:650}.porta summary::-webkit-details-marker{display:none}.porta summary .ic{color:var(--azul-600)}.porta details[open] summary .ic{rotate:90deg}
@media(max-width:860px){body{grid-template-columns:1fr;grid-template-rows:auto 1fr}.vitrine{position:static;height:auto;display:block;padding:calc(24px + env(safe-area-inset-top)) 22px 56px}.vitrine h1{font-size:30px;margin-top:26px}.vitrine h1+p{font-size:16.5px;margin-top:8px}.fone-e{display:none}.porta{background:#fff;border-radius:26px 26px 0 0;margin-top:-26px;position:relative;place-items:start center;padding-top:28px}}
</style></head><body>
<section class="vitrine sobre-azul">@include('partes.marca')<div><h1>Seu cuidado continua em casa</h1><p>Horários, exercícios e evolução na palma da mão.</p></div>
<div class="fone-e" aria-hidden="true"><img src="/img/app.webp" alt="" width="780" height="1688"></div></section>
<main class="porta"><div>
@include('partes.avisos')
@if ($demos->isNotEmpty())
@php($principais = collect([$demos->firstWhere('papel', 'dona'), $demos->firstWhere('papel', 'cliente')])->filter())
<section class="pilha"><h2>Entrar na demonstração</h2><p class="suave">Toque em uma opção. Não precisa de senha.</p><a class="bt bt-forte" href="/apresentacao">Ver o celular e o painel juntos</a>
<div class="gente">@foreach ($principais as $d)<form method="post" action="/demo/entrar/{{ $d->id }}">@csrf<button class="vai-linha"><span class="q">@include('partes.icone', ['n' => $d->papel === 'dona' ? 'layout-dashboard' : 'person-standing'])</span><span><b>{{ $d->papel === 'dona' ? 'Painel da clínica' : 'Aplicativo do cliente' }}</b><small>Como {{ $d->name }}</small></span>@include('partes.icone', ['n' => 'chevron-right'])</button></form>@endforeach</div>
<details class="outros"><summary>Entrar como outra pessoa @include('partes.icone', ['n' => 'chevron-right'])</summary><div class="gente">@foreach ($demos->whereNotIn('id', $principais->pluck('id')) as $d)<form method="post" action="/demo/entrar/{{ $d->id }}">@csrf<button class="vai-linha"><span><b>{{ $d->name }}</b><small>{{ ['profissional' => 'Profissional', 'recepcao' => 'Recepção', 'cliente' => 'Cliente'][$d->papel] ?? '' }}</small></span></button></form>@endforeach</div></details></section>
<details class="senha" @if ($errors->any()) open @endif><summary>Entrar com e-mail e senha @include('partes.icone', ['n' => 'chevron-right'])</summary>
@else<h2>Entrar</h2>@endif
<form method="post" action="/entrar">@csrf<label>E-mail<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label><label>Senha<input type="password" name="password" autocomplete="current-password" required></label><button class="bt bt-agua bt-cheio">Entrar</button><p class="dica">Ainda não tem acesso? A recepção cria para você.</p></form>
@if ($demos->isNotEmpty())</details>@endif
<a class="bt bt-leve" href="/agendar">@include('partes.icone', ['n' => 'calendar-days'])Peça um horário sem cadastro</a>
</div></main></body></html>
