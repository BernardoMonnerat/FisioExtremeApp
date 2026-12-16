@extends('app.base')
@section('titulo', 'Corpo | Fisio Xtreme')
@section('tela')
<header class="faixa"><h1>Onde dói hoje?</h1><p>Toque no corpo e dê uma nota.</p>@include('app.abas-corpo')</header>
<main class="conteudo">
<section class="pilha-g"><div class="pilha"><div class="linha entre"><div class="lados" role="group" aria-label="Lado do corpo"><button type="button" data-lado="0" aria-pressed="true">Frente</button><button type="button" data-lado="180" aria-pressed="false">Costas</button></div><span class="suave pequeno">Arraste para girar</span></div><div class="mapa3d" id="mapa"></div>
<label class="pequeno">Ou escolha na lista<select id="lista"><option value="">Parte do corpo</option>@foreach (config('clinica.regioes') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></label></div>
<div class="cartao pilha" id="nota" hidden><h2 id="qual" tabindex="-1" style="outline:0"></h2><div id="botoes"></div><div class="escala suave"><span>Sem dor</span><span>Pior dor</span></div><button class="bt bt-forte" id="salvar" disabled>Escolha a nota</button></div>
<div id="resposta" aria-live="assertive"></div></section>
<section class="pilha"><h2>Antes e agora</h2><div id="regioes" class="pilulas"></div><div class="cartao pilha"><p id="frase" style="font-weight:600"></p><div id="linha"></div></div></section>
</main>
@endsection
@section('script')<script>
const nomes = {{ Js::from(config('clinica.regioes')) }}, atual = {{ Js::from((object) $atual->all()) }}, dores = {{ Js::from($dores->map(fn ($d) => ['r' => $d->regiao, 'n' => $d->nota, 'd' => $d->created_at->format('d/m')])) }};
const $ = i => document.getElementById(i); let regiao, nota;
const M = t => t[0].toUpperCase() + t.slice(1);
const escolher = r => { regiao = r; nota = null; $('lista').value = r; corpo.regioes({ ...coresDaDor(atual), [r]: '#1f70e6' }); $('resposta').innerHTML = ''; $('qual').textContent = M(nomes[r]); $('nota').hidden = false; $('salvar').disabled = true; $('salvar').textContent = 'Escolha a nota'; botoesDeNota($('botoes'), n => { nota = n; $('salvar').disabled = false; $('salvar').textContent = `Salvar nota ${n}`; }); $('nota').scrollIntoView({ block: 'nearest', behavior: 'smooth' }); };
$('mapa').dataset.corpo = 'mapa'; $('mapa').dataset.nome = 'Corpo em 3D. Para usar o teclado, escolha na lista abaixo.';
const corpo = Corpo.montar($('mapa'), { ...ESTATUA, aoTocar: escolher }), desenha = () => corpo.regioes(coresDaDor(atual));
$('lista').onchange = e => { const r = e.target.value; if (!r) return; girar(/^(costas|lombar|gluteo|posterior|panturrilha)/.test(r) ? 180 : 0); escolher(r); };
const girar = g => { corpo.girarAte(g); document.querySelectorAll('[data-lado]').forEach(b => b.setAttribute('aria-pressed', b.dataset.lado == g)); }; document.querySelectorAll('[data-lado]').forEach(b => b.onclick = () => girar(+b.dataset.lado));
$('salvar').onclick = async () => { $('salvar').disabled = true; try {
  const j = await enviar('/app/corpo', { regiao, nota }); atual[regiao] = nota; dores.push({ r: regiao, n: nota, d: 'agora' }); $('nota').hidden = true; desenha(); comparar(regiao);
  $('resposta').innerHTML = j.alerta ? `<div class="parar"><h2>Avisamos a clínica</h2><p>Evite exercícios até falar com o profissional.</p><p><b>Dor no peito, falta de ar ou perda de força de repente?</b> Isso é emergência: ligue 192.</p><div class="linha"><a class="bt bt-leve" href="tel:192">Ligar 192</a><a class="bt bt-leve" href="https://wa.me/{{ config('clinica.whatsapp') }}" target="_blank" rel="noopener">WhatsApp da clínica</a></div></div>` : '<p class="aviso aviso-ok">Anotado. O profissional vê isso antes da sua sessão.</p>'; $('resposta').scrollIntoView({ block: 'center', behavior: 'smooth' });
} catch (e) { $('resposta').innerHTML = '<p class="aviso aviso-erro"></p>'; $('resposta').firstChild.textContent = e.message; $('salvar').disabled = false; } };
function comparar(r) {
  const rs = [...new Set(dores.map(d => d.r))]; if (!rs.length) { $('frase').textContent = 'Suas notas aparecem aqui depois da primeira marcação.'; return; } r ??= rs.sort((a, b) => dores.filter(d => d.r === b).length - dores.filter(d => d.r === a).length)[0];
  $('regioes').innerHTML = rs.map(x => `<label><input type="radio" name="r" value="${x}" ${x === r ? 'checked' : ''}><span>${M(nomes[x])}</span></label>`).join(''); $('regioes').onchange = e => comparar(e.target.value);
  const p = dores.filter(d => d.r === r), a = p[0].n, b = p.at(-1).n; $('frase').textContent = p.length < 2 ? `Primeira nota: ${b}.` : b < a ? `A dor caiu de ${a} para ${b}.` : b > a ? `A dor subiu de ${a} para ${b}. O profissional está acompanhando.` : `A dor está igual: ${b}.`; graficoDeDor($('linha'), p.slice(-12));
}
desenha(); comparar();
</script>@endsection
