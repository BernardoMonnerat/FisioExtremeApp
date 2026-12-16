<!doctype html><html lang="pt-BR"><head>@include('partes.cabeca')<title>Chamada | Fisio Xtreme</title><style>
body{height:100dvh;overflow:hidden;color:#fff;display:grid;grid-template-rows:auto 1fr auto;padding:3.2vmin 4vmin;background:radial-gradient(circle 34vmin at 98% 12%,rgb(255 255 255/13%) 99%,transparent),radial-gradient(circle 20vmin at 3% 96%,rgb(255 255 255/11%) 99%,transparent),linear-gradient(165deg,#1559c4,#2f85f7)}
header{display:flex;justify-content:space-between;align-items:center}.marca{font-size:3.4vmin}.marca svg{width:6vmin;height:6vmin}#relogio{font-size:6vmin;font-weight:650;letter-spacing:-.04em}
#agora{align-self:center}#agora p{font-size:4.4vmin;color:#fff}#nome{font-size:clamp(56px,15vw,30vmin);line-height:.95;letter-spacing:-.035em;text-wrap:balance}#sala{display:inline-block;margin-top:3vmin;background:#fff;color:#1154b8;border-radius:3vmin;padding:1.6vmin 5vmin;font-size:7.5vmin;font-weight:650;letter-spacing:-.03em}#agora.novo{animation:chega .7s var(--ease)}
#antes{display:flex;gap:5vmin;font-size:3.2vmin;color:#fff;min-height:9vmin}#antes b{display:block;color:#fff;font-size:4vmin}
#som{position:fixed;inset:0;display:grid;place-content:center;justify-items:center;gap:18px;background:rgb(1 16 38/88%);text-align:center;padding:24px}#som p{font-size:20px;max-width:34ch}
</style></head><body class="sobre-azul"><header>@include('partes.marca')<span id="relogio"></span></header>
<main id="agora" aria-live="assertive"><h1 id="nome">Bem-vindo</h1><p id="espera">Aguarde o seu nome aparecer aqui.</p><span id="sala" hidden></span></main><footer id="antes"></footer>
<div id="som"><h2 style="font-size:34px">TV da recepção</h2><p>Deixe esta tela aberta na TV. Ela chama em voz alta quando a equipe toca em Chamar.</p><button class="bt bt-leve">@include('partes.icone', ['n' => 'volume-2'])Começar com som</button></div>
<script>
const $ = i => document.getElementById(i); let ultimo = null, som = false;
setInterval(() => $('relogio').textContent = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }), 500);
$('som').querySelector('button').onclick = () => { som = true; $('som').hidden = true; document.documentElement.requestFullscreen?.().catch(() => {}); navigator.wakeLock?.request('screen').catch(() => {}); };
const bipe = () => { const c = new AudioContext(); [660, 880].forEach((f, i) => { const o = c.createOscillator(), g = c.createGain(), t = c.currentTime + i * .28; o.frequency.value = f; g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.3, t + .03); g.gain.exponentialRampToValueAtTime(.0001, t + .5); o.connect(g).connect(c.destination); o.start(t); o.stop(t + .55); }); setTimeout(() => c.close(), 1500); };
function falar(x) { bipe(); const f = new SpeechSynthesisUtterance(`${x.nome.replace('.', '')}, ${x.sala}`); f.lang = 'pt-BR'; f.rate = .9; setTimeout(() => speechSynthesis.speak(f), 900); }
async function ver() {
  try {
    const r = await fetch('/painel/tv/chamadas', { headers: { Accept: 'application/json' } }); if (r.status === 401) return location.href = '/'; const l = await r.json();
    if (l.length && l[0].id !== ultimo) { const x = l[0]; $('nome').textContent = x.nome; $('sala').textContent = x.sala; $('sala').hidden = false; $('espera').hidden = true; const a = $('agora'); a.classList.remove('novo'); void a.offsetWidth; a.classList.add('novo'); if (som && ultimo !== null) falar(x); }
    ultimo = l[0]?.id ?? ''; $('antes').replaceChildren(...l.slice(1, 5).map(x => { const d = document.createElement('div'), b = document.createElement('b'); b.textContent = x.nome; d.append(b, `${x.sala}, ${x.hora}`); return d; }));
  } catch { /* sem internet: tenta de novo */ }
}
ver(); setInterval(ver, 3000);
</script></body></html>
