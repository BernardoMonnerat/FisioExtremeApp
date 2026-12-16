// Usado pelo app e pelo painel.
const CSRF = document.querySelector('meta[name=csrf]').content;
async function enviar(url, dados) {
  const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(dados) });
  if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || 'Não deu para enviar. Confira a internet e tente de novo.');
  return r.json();
}
const CORES = ['#dff3f1', '#e6f3df', '#f1f3d2', '#fbefc3', '#ffe3ab', '#ffd08d', '#fcb56d', '#f69650', '#c4502c', '#b33a26', '#96241b'];
// Mapa do corpo. De frente, o lado direito da pessoa fica à esquerda de quem olha.
const el = (x, y, rx, ry, g = 0) => `<ellipse class="parte" cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" transform="rotate(${g} ${x} ${y})"/>`;
const ret = (x, y, w, h, r) => `<rect class="parte" x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}"/>`;
function botoesDeNota(raiz, ao) {
  raiz.className = 'notas'; raiz.setAttribute('role', 'group'); raiz.setAttribute('aria-label', 'Nota da dor, de 0 a 10');
  raiz.innerHTML = CORES.map((c, i) => `<button type="button" style="--c:${c}" aria-pressed="false" data-n="${i}">${i}</button>`).join('');
  raiz.onclick = e => { const b = e.target.closest('button'); if (!b) return; raiz.querySelectorAll('button').forEach(x => x.setAttribute('aria-pressed', x === b)); ao(+b.dataset.n); };
}
function graficoDeDor(raiz, pontos) { // [{d:'03/12', n:5}]
  if (!pontos.length) { raiz.innerHTML = '<p class="suave">Ainda não há notas para esta região.</p>'; return; }
  const W = 480, H = 170, x = i => pontos.length === 1 ? W / 2 : 34 + i * (W - 60) / (pontos.length - 1), y = n => 18 + (10 - n) * 11.6;
  const caminho = pontos.map((p, i) => { if (!i) return `M${x(0)} ${y(p.n)}`; const m = (x(i - 1) + x(i)) / 2; return `C${m} ${y(pontos[i - 1].n)},${m} ${y(p.n)},${x(i)} ${y(p.n)}`; }).join(' ');
  const u = pontos.length - 1;
  raiz.innerHTML = `<svg class="grafico" viewBox="0 0 ${W} ${H}" role="img" aria-label="Dor de ${pontos[0].n} em ${pontos[0].d} para ${pontos[u].n} em ${pontos[u].d}">${[0, 5, 10].map(n => `<line x1="30" x2="${W - 10}" y1="${y(n)}" y2="${y(n)}" stroke="#e1e9f4"/><text x="4" y="${y(n) + 5}">${n}</text>`).join('')}<path class="traca" pathLength="1" d="${caminho}" fill="none" stroke="#1f70e6" stroke-width="4" stroke-linecap="round"/>${pontos.map((p, i) => `<circle cx="${x(i)}" cy="${y(p.n)}" r="${i === u ? 8 : 4.5}" fill="${i === u ? '#0d2f66' : '#1f70e6'}"><title>${p.d}: dor ${p.n}</title></circle>`).join('')}<text x="${x(0)}" y="${H - 10}" text-anchor="${u ? 'start' : 'middle'}">${pontos[0].d}</text>${u ? `<text x="${x(u)}" y="${H - 10}" text-anchor="end">${pontos[u].d}</text>` : ''}<text class="valor" x="${x(0)}" y="${y(pontos[0].n) - 13}" text-anchor="middle">${pontos[0].n}</text>${u ? `<text class="valor" x="${x(u)}" y="${y(pontos[u].n) - 14}" text-anchor="middle">${pontos[u].n}</text>` : ''}</svg>`;
}
function graficoDeMedida(raiz, pontos, { meta, max, un = '°' }) { // [{d, n}]
  const W = 480, H = 170, x = i => pontos.length === 1 ? W / 2 : 40 + i * (W - 80) / (pontos.length - 1), y = n => 140 - n / max * 112, u = pontos.length - 1, ps = pontos.map((p, i) => `${x(i)},${y(p.n)}`).join(' ');
  raiz.innerHTML = `<svg class="grafico" viewBox="0 0 ${W} ${H}" role="img" aria-label="De ${pontos[0].n} para ${pontos[u].n} graus. Meta: ${meta}"><line x1="10" x2="${W - 10}" y1="${y(meta)}" y2="${y(meta)}" stroke="#e8701f" stroke-width="2" stroke-dasharray="3 7" stroke-linecap="round"/><text x="${W - 10}" y="${y(meta) - 8}" text-anchor="end">meta ${meta}${un}</text>${u ? `<polygon points="${x(0)},140 ${ps} ${x(u)},140" fill="#3f97ff" opacity=".13"/><polyline class="traca" pathLength="1" points="${ps}" fill="none" stroke="#1f70e6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>` : ''}${pontos.map((p, i) => `<circle cx="${x(i)}" cy="${y(p.n)}" r="${i === u ? 8 : 4.5}" fill="${i === u ? '#0d2f66' : '#1f70e6'}"/>`).join('')}<text x="${x(0)}" y="${H - 8}" text-anchor="middle">${pontos[0].d}</text>${u ? `<text x="${x(u)}" y="${H - 8}" text-anchor="middle">${pontos[u].d}</text><text class="valor" x="${x(0)}" y="${y(pontos[0].n) - 12}" text-anchor="middle">${pontos[0].n}${un}</text>` : ''}<text class="valor" x="${x(u)}" y="${y(pontos[u].n) + 24}" text-anchor="middle">${pontos[u].n}${un}</text></svg>`;
}
const ESTATUA = { pele: '#e9eff8', roupa: '#bcd8ff', acento: '#bcd8ff', cabelo: '#9cb9e0' };
const DOR3D = n => n <= 3 ? '#ffa14d' : n <= 6 ? '#fb6a1c' : '#cf1f12', coresDaDor = notas => Object.fromEntries(Object.entries(notas).filter(([, n]) => n > 0).map(([r, n]) => [r, DOR3D(n)]));
// Corpo 3D pintado com as notas: <div data-dor='{"joelho_d":3}'></div>
function corposDaDor(raiz = document) { raiz.querySelectorAll('[data-dor]:empty').forEach(e => { e.dataset.corpo = 'mapa'; Corpo.montar(e, ESTATUA).regioes(coresDaDor(JSON.parse(e.dataset.dor))); }); }
// A tela se atualiza sozinha quando o outro lado muda algo (sem atrapalhar quem está digitando).
function acompanhar(url, v) {
  let pendente = false;
  const ids = () => new Set([...document.querySelectorAll('[data-chave]')].map(e => e.dataset.chave));
  setInterval(async () => {
    if (document.hidden) return;
    try {
      const r = await fetch(url, { headers: { Accept: 'application/json' } }); if (r.status === 401) return location.reload(); if (!r.ok) return;
      const n = (await r.json()).v; if (n !== v) { v = n; pendente = true; }
      if (!pendente || document.querySelector('dialog[open]') || /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.querySelector('details.resolver[open]')) return;
      const alvo = document.querySelector('[data-vivo]'); if (!alvo) return; pendente = false;
      const h = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html'), novo = h.querySelector('[data-vivo]'), antes = ids(); if (!novo) return location.reload();
      novo.querySelectorAll('#avisos > *').forEach(a => a.remove()); alvo.replaceWith(novo); document.querySelectorAll('[data-chave]').forEach(e => { if (!antes.has(e.dataset.chave)) e.classList.add('novo'); }); corposDaDor(); window.Corpo?.todos();
    } catch { /* sem internet: tenta de novo na próxima */ }
  }, 4000);
}
document.addEventListener('submit', e => { const q = e.submitter, p = q?.dataset.confirma || e.target.dataset.confirma; if (p && !e.target.dataset.sim) { e.preventDefault(); confirmar(p, () => { e.target.dataset.sim = 1; e.target.requestSubmit(q?.name || q?.formAction ? q : undefined); }); return; } const b = e.submitter; if (b) setTimeout(() => b.disabled = true); });
addEventListener('pageshow', () => document.querySelectorAll('button[type=submit]:disabled, form button:disabled:not([data-trava])').forEach(b => b.disabled = false));
function confirmar(texto, sim) {
  const d = document.createElement('dialog'); d.className = 'folha'; d.innerHTML = '<div><h2></h2><div class="pilha"><button class="bt bt-agua" value="s">Sim, pode</button><button class="bt bt-leve" value="n">Voltar</button></div></div>';
  d.querySelector('h2').textContent = texto; document.body.append(d); d.onclick = e => { const b = e.target.closest('button'); if (!b) return; d.close(); d.remove(); if (b.value === 's') sim(); }; d.oncancel = () => d.remove(); d.showModal();
}
document.addEventListener('click', e => { const a = e.target.closest('[data-abre]'); if (a) document.getElementById(a.dataset.abre).showModal(); if (e.target.closest('[data-fecha]')) e.target.closest('dialog').close(); });
corposDaDor(); window.Corpo?.todos();
document.addEventListener('click', async e => { const b = e.target.closest('[data-copia]'); if (!b) return; const s = b.querySelector('span'), t = s.textContent; let ok = true; try { await navigator.clipboard.writeText(b.dataset.copia); } catch { ok = false; } s.textContent = ok ? 'Copiado' : 'Não deu para copiar'; setTimeout(() => s.textContent = t, 2200); });
// Abas da ficha: lembra a última aberta nesta página enquanto o navegador estiver aberto.
document.querySelectorAll('[role=tablist]').forEach(l => {
  const bs = [...l.querySelectorAll('[role=tab]')], k = 'aba:' + location.pathname, abrir = b => { bs.forEach(x => { const s = x === b; x.setAttribute('aria-selected', s); x.tabIndex = s ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !s; }); try { sessionStorage[k] = b.id; } catch { /* sem memória */ } };
  l.onclick = e => { const b = e.target.closest('[role=tab]'); if (b) abrir(b); };
  l.onkeydown = e => { const i = bs.indexOf(document.activeElement), n = { ArrowRight: i + 1, ArrowLeft: i - 1 }[e.key]; if (n === undefined || i < 0) return; const b = bs[(n + bs.length) % bs.length]; abrir(b); b.focus(); };
  let g; try { g = document.getElementById(sessionStorage[k] || ''); } catch { /* sem memória */ } if (g) abrir(g);
});
// ——— movimento: só na chegada da tela e nas conquistas. Quem pede menos movimento no aparelho não vê nada disso. ———
const CALMO = matchMedia('(prefers-reduced-motion: reduce)').matches;
setTimeout(() => document.documentElement.classList.remove('entra'), 1500);
function contarAte(e, ate = +e.dataset.conta, ms = 900) { // o número sobe até o valor; o texto final é sempre o que veio do servidor
  const fim = e.textContent; if (CALMO || !ate) return; const t0 = performance.now(); (function p(t) { const k = Math.min(1, (t - t0) / ms); if (k >= 1 || !e.isConnected) { e.textContent = fim; return; } e.textContent = Math.max(0, Math.round(ate * (1 - (1 - k) ** 3))); requestAnimationFrame(p); })(t0);
}
document.querySelectorAll('[data-conta]').forEach(e => contarAte(e));
function festa(n = 110) { // papel picado azul, branco e laranja
  if (CALMO) return; const c = document.createElement('canvas'), x = c.getContext('2d'), d = Math.min(2, devicePixelRatio || 1), W = innerWidth, H = innerHeight; c.width = W * d; c.height = H * d; c.setAttribute('aria-hidden', 'true'); c.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:60'; document.body.append(c); x.scale(d, d);
  const cores = ['#1f70e6', '#3f97ff', '#9cc8ff', '#ff8a3d', '#ffd08d'], ps = Array.from({ length: n }, (_, i) => ({ x: W / 2 + (Math.random() - .5) * 90, y: H * .42, vx: (Math.random() - .5) * 13, vy: -6 - Math.random() * 10, a: Math.random() * 6, va: (Math.random() - .5) * .3, l: 6 + Math.random() * 6, c: cores[i % 5] })); let t0 = performance.now(), ant = t0;
  (function r(t) { const k = Math.min(3, (t - ant) / 16.7); ant = t; const v = (t - t0) / 2300; x.clearRect(0, 0, W, H); x.globalAlpha = Math.max(0, Math.min(1, (1 - v) * 2.5)); for (const p of ps) { p.vy += .34 * k; p.vx *= .985; p.x += p.vx * k; p.y += p.vy * k; p.a += p.va * k; x.save(); x.translate(p.x, p.y); x.rotate(p.a); x.scale(1, Math.cos(p.a * 2)); x.fillStyle = p.c; x.fillRect(-p.l / 2, -p.l / 4, p.l, p.l / 2); x.restore(); } v < 1 ? requestAnimationFrame(r) : c.remove(); })(t0);
}
if (document.querySelector('[data-festa]')) setTimeout(festa, 350);
