// Mede o movimento em graus: pela inclinação do celular encostado no corpo ou ajustando o boneco.
(() => {
  const D = window.MEDIR, $ = i => document.getElementById(i), P = Corpo.poses, rad = g => g * Math.PI / 180; let m = D.m, l = D.l, graus = 0, modo = 'manual', g3, lendo = false, zero = null, atual = null, maior = 0, filtro = 0;
  const CENA = { joelho: 'sentar', ombro: 'braco', quadril: 'perna' };
  function pose(v) { // boneco com o ângulo pedido; devolve também o arco a desenhar
    const par = (a, b) => l === 'd' ? [a, b] : [b, a], z = l === 'd' ? 1 : -1;
    if (m === 'joelho') { const k = [.33, .535], a = rad(v); return { p: { ...P.sentado, p: [-.12, .555], m: [.02, .60, .2], f: par([k[0] + Math.cos(a) * .41, k[1] - Math.sin(a) * .41, .12], [.31, .083, .12]), fp: par(90 - v, 0), jv: [.2, 1, 0] }, centro: [k[0], k[1], .12 * z], de: 0, ate: -v }; }
    if (m === 'ombro') { const o = [-.01, 1.415], a = rad(v); return { p: { ...P.empe, m: par([o[0] + Math.sin(a) * .56, o[1] - Math.cos(a) * .56, .19], [.03, .9, .235]), cv: par([-.2, -.2, 1], [-1, 0, .5]) }, centro: [o[0], o[1], .19 * z], de: -90, ate: -90 + v }; }
    const q = [.035, .125], a = rad(v); return { p: { ...P.deitado, f: par([q[0] + Math.cos(a) * .86, q[1] + Math.sin(a) * .86 - (v < 4 ? .03 : 0), .1], [.87, .1, .12]), fp: par(86 + v, 86), jv: [-Math.sin(a) * .3, 1, 0] }, centro: [q[0], q[1], .1 * z], de: 0, ate: v };
  }
  let arco; const pinta = v => { const x = pose(v); arco = x; g3.posar(x.p); };
  function depois(g) { // arco luminoso por cima do boneco, com a meta tracejada
    if (!arco) return; const c = g.ctx, R = m === 'ombro' ? .40 : .30, meta = D.movs[m].meta, s = arco.ate < arco.de ? -1 : 1, pt = a => g.projetar([arco.centro[0] + Math.cos(rad(a)) * R, arco.centro[1] + Math.sin(rad(a)) * R, arco.centro[2]]), k = g.canvas.width / g.el.clientWidth; c.lineCap = 'round';
    const faixa = (a, b, cor, w, d = []) => { c.beginPath(); for (let i = 0; i <= 40; i++) { const p = pt(a + (b - a) * i / 40); i ? c.lineTo(...p) : c.moveTo(...p); } c.strokeStyle = cor; c.lineWidth = w * k; c.setLineDash(d.map(x => x * k)); c.stroke(); c.setLineDash([]); };
    const de = arco.de; faixa(de, de + s * meta, 'rgba(23,66,130,.4)', 3, [2, 8]); faixa(de, arco.ate, graus >= meta ? '#12a56a' : '#1f70e6', 8); const [x, y] = g.projetar([arco.centro[0] + Math.cos(rad(de + s * meta)) * R * 1.22, arco.centro[1] + Math.sin(rad(de + s * meta)) * R * 1.22, arco.centro[2]]); c.textAlign = 'center'; c.fillStyle = '#0d2f66'; c.font = `700 ${15 * k}px Numeros, Atkinson, sans-serif`; c.fillText(meta + '°', x, y + 5 * k);
  }
  function trocar() {
    const x = D.movs[m], el = document.createElement('div'); el.dataset.corpo = CENA[m]; el.dataset.nome = `Boneco mostrando: ${x.nome}`; $('cena').replaceChildren(el); graus = 0; modo = 'manual'; parar(); g3 = Corpo.montar(el, { controlado: true, tapete: '#8fbdf8', larg: m === 'quadril' ? 1.15 : .78, depois }); g3.giro = l === 'd' ? (m === 'joelho' ? 22 : 24) : (m === 'quadril' ? -150 : -116); g3.musculos([]); pinta(0);
    $('r').max = x.max; $('r').value = 0; $('g').textContent = 0; const u = D.ultimas[m + '_' + l]; $('meta').textContent = `${u ? `última ${u}°\n` : ''}meta ${x.meta}°`; $('como').textContent = x.como; $('salvar').disabled = true; $('salvar').textContent = 'Mova o boneco para medir'; $('resp').innerHTML = '';
  }
  function mostrar(v) { graus = Math.round(v); $('g').textContent = graus; pinta(v); $('salvar').disabled = graus < 5; $('salvar').textContent = graus < 5 ? 'Mova o boneco para medir' : `Salvar ${graus}°`; }
  $('r').oninput = e => { parar(); modo = 'manual'; mostrar(+e.target.value); };
  const ler = e => { const a = e.accelerationIncludingGravity; if (a && a.x != null) atual = [a.x, a.y, a.z]; };
  function parar() { if (!lendo) return; lendo = false; removeEventListener('devicemotion', ler); $('comecar').textContent = 'Medir de novo com o celular'; $('r').value = graus; }
  const aviso = t => { $('semsensor').textContent = t; $('semsensor').hidden = false; };
  $('comecar').onclick = async () => {
    if (lendo) { parar(); mostrar(maior); return; } $('semsensor').hidden = true;
    try { if (typeof DeviceMotionEvent === 'undefined') throw 0; if (DeviceMotionEvent.requestPermission && await DeviceMotionEvent.requestPermission() !== 'granted') throw 0; } catch { return aviso('Este aparelho não liberou o sensor. Use o boneco acima.'); }
    atual = null; addEventListener('devicemotion', ler); lendo = true; $('comecar').textContent = 'Preparando…'; await new Promise(r => setTimeout(r, 900)); if (!lendo) return;
    if (!atual) { parar(); $('comecar').textContent = 'Começar com o celular'; return aviso('Este aparelho não tem o sensor de inclinação. Use o boneco acima.'); }
    zero = [...atual]; maior = filtro = 0; modo = 'sensor'; $('comecar').textContent = 'Parar e ficar com a maior medida'; navigator.vibrate?.(60); document.querySelector('.cena').scrollIntoView({ block: 'start', behavior: 'smooth' });
    (function passo() { if (!lendo) return; const p = zero[0] * atual[0] + zero[1] * atual[1] + zero[2] * atual[2], v = Math.acos(Math.max(-1, Math.min(1, p / (Math.hypot(...zero) * Math.hypot(...atual) || 1)))) * 180 / Math.PI; filtro += (Math.min(v, D.movs[m].max) - filtro) * .18; maior = Math.max(maior, filtro); mostrar(filtro); requestAnimationFrame(passo); })();
  };
  $('salvar').onclick = async () => { if (lendo) { parar(); mostrar(maior); } $('salvar').disabled = true; try { const j = await enviar('/app/medidas', { movimento: m, lado: l, graus, modo }), a = j.anterior; D.ultimas[m + '_' + l] = j.graus; $('salvar').textContent = 'Medida salva';
      $('resp').innerHTML = '<p class="aviso aviso-ok"></p>'; $('resp').firstChild.textContent = a == null ? `Primeira medida: ${j.graus}°. A próxima já mostra sua evolução.` : j.graus > a ? `${j.graus - a}° a mais que da última vez.` : j.graus === a ? `Igual à última vez: ${a}°.` : `Da última vez foram ${a}°. Variar de um dia para o outro é comum.`; } catch (e) { $('salvar').disabled = false; $('resp').innerHTML = '<p class="aviso aviso-erro"></p>'; $('resp').firstChild.textContent = e.message; } };
  $('movs').onchange = e => { m = e.target.value; trocar(); }; document.querySelectorAll('[data-l]').forEach(b => b.onclick = () => { l = b.dataset.l; document.querySelectorAll('[data-l]').forEach(x => x.setAttribute('aria-pressed', x === b)); trocar(); }); trocar();
})();
