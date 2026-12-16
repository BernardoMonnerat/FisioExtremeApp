// Conta repetições pela câmera. Tudo acontece dentro do aparelho: nada é gravado nem enviado.
(() => {
  const g3 = (a, b, c) => { const u = [a.x - b.x, a.y - b.y, a.z - b.z], v = [c.x - b.x, c.y - b.y, c.z - b.z], d = u[0] * v[0] + u[1] * v[1] + u[2] * v[2]; return Math.acos(Math.max(-1, Math.min(1, d / (Math.hypot(...u) * Math.hypot(...v) || 1)))) * 180 / Math.PI; };
  const O = 11, C = 13, P = 15, Q = 23, J = 25, T = 27, min = (...v) => Math.min(...v), max = (...v) => Math.max(...v);
  const quadril = l => l.w ? g3(l.w(O), l.w(Q), l.w(J)) : null, joelho = l => g3(l.w(Q), l.w(J), l.w(T)), ombro = l => g3(l.w(Q), l.w(O), l.w(C));
  const DE_PE = 'Apoie o celular em pé, de lado para você, a uns 3 passos.', DEITADO = 'Apoie o celular no chão, de lado para você, a uns 3 passos.';
  // de → ate: ângulo no começo e no ponto alto do movimento. conta: quanto do caminho já vale uma repetição.
  const REGRAS = {
    sentar: { usa: [O, Q, J, T], angulo: (m) => joelho(m), de: 95, ate: 170, conta: .68, onde: DE_PE },
    parede: { usa: [O, Q, J, T], angulo: (m) => joelho(m), de: 172, ate: 95, conta: .5, onde: DE_PE },
    degrau: { usa: [O, Q, J, T], angulo: (m, a, b) => min(joelho(a), joelho(b)), de: 110, ate: 170, conta: .7, onde: DE_PE },
    equilibrio: { usa: [O, Q, J], angulo: (m, a, b) => min(quadril(a), quadril(b)), de: 170, ate: 100, conta: .5, onde: DE_PE },
    braco: { usa: [O, C, Q], angulo: (m, a, b) => max(ombro(a), ombro(b)), de: 20, ate: 165, conta: .65, onde: DE_PE },
    lateral: { usa: [O, C, Q], angulo: (m, a, b) => min(ombro(a), ombro(b)), de: 18, ate: 88, conta: .7, onde: 'Apoie o celular em pé, de frente para você, a uns 3 passos.' },
    ponte: { usa: [O, Q, J], angulo: (m) => quadril(m), de: 125, ate: 170, conta: .6, onde: DEITADO },
    perna: { usa: [O, Q, J, T], angulo: (m, a, b) => quadril(joelho(a) > joelho(b) ? a : b), de: 170, ate: 120, conta: .5, onde: DEITADO },
    joelho: { usa: [O, Q, J], angulo: (m, a, b) => min(quadril(a), quadril(b)), de: 120, ate: 65, conta: .55, onde: DEITADO },
    perdigueiro: { usa: [O, Q, J], angulo: (m, a, b) => max(quadril(a), quadril(b)), de: 95, ate: 165, conta: .6, onde: DEITADO },
    agachar: { usa: [O, Q, J, T], angulo: (m) => joelho(m), de: 170, ate: 95, conta: .5, onde: DE_PE },
    afundo: { usa: [O, Q, J, T], angulo: (m, a, b) => min(joelho(a), joelho(b)), de: 168, ate: 100, conta: .5, onde: DE_PE },
    calcanhar: { usa: [Q, J, T], angulo: (m, a, b) => min(joelho(a), joelho(b)), de: 170, ate: 90, conta: .5, onde: DE_PE },
    chute: { usa: [O, Q, J, T], angulo: (m, a, b) => max(joelho(a), joelho(b)), de: 95, ate: 165, conta: .65, onde: DE_PE },
    empurraalto: { usa: [O, C, Q], angulo: (m, a, b) => min(ombro(a), ombro(b)), de: 70, ate: 155, conta: .65, onde: 'Apoie o celular em pé, de frente para você, a uns 3 passos.' },
    prancha: { usa: [O, Q, T], segura: (m) => g3(m.w(O), m.w(Q), m.w(T)) > 150 && Math.abs(m.i(O).y - m.i(T).y) < Math.abs(m.i(O).x - m.i(T).x) * .75, onde: DEITADO, dica: 'Alinhe o corpo para o tempo voltar a contar' },
  };
  let modelo = null;
  function carregar() {
    return modelo ??= (async () => {
      const { PoseLandmarker } = await import('/camera/vision.js'), base = { wasmLoaderPath: '/camera/vision_wasm_internal.js', wasmBinaryPath: '/camera/vision_wasm_internal.wasm' };
      const criar = delegate => PoseLandmarker.createFromOptions(base, { baseOptions: { modelAssetPath: '/camera/pose.task', delegate }, runningMode: 'VIDEO', numPoses: 1, minPoseDetectionConfidence: .5, minTrackingConfidence: .5 });
      try { return await criar('GPU'); } catch { return criar('CPU'); }
    })().catch(e => { modelo = null; throw e; });
  }
  // Transforma o ângulo em repetições. Separado da câmera para poder ser testado sozinho.
  function contador(regra) {
    let suave = null, subiu = false, pico = 0, curtas = 0, alvo = regra.conta, ult = -9;
    return { get alvo() { return alvo; }, ler(graus, t) { // → { p: 0 a 1, rep, adaptou }
      suave = suave == null ? graus : suave + (graus - suave) * .55; const p = (suave - regra.de) / (regra.ate - regra.de), r = { p: max(0, min(1, p)), rep: false, adaptou: false }, volta = alvo * .5;
      if (!subiu) { pico = max(pico, p);
        if (p >= alvo && t - ult > .7) { subiu = true; ult = t; curtas = 0; r.rep = true; }
        else if (p < pico * .5 && pico > .22) { if (++curtas >= 2) { alvo = max(.2, min(alvo, pico * .85)); curtas = 0; r.adaptou = true; } pico = 0; } // alcance menor hoje: o app se ajusta à pessoa, não o contrário
      } else if (p <= volta) { subiu = false; pico = 0; }
      return r; } };
  }
  const OSSOS = [[11, 12], [11, 13], [13, 15], [12, 14], [14, 16], [11, 23], [12, 24], [23, 24], [23, 25], [25, 27], [24, 26], [26, 28]];
  /** ao: { estado(texto), comecou(), passo(p), rep(), adaptou(), tempo(dt, ok), falha(texto) } */
  async function abrir(video, tela, desenho, ao) {
    const regra = REGRAS[desenho]; let viva = true, fluxo = null, cont = contador(regra), pronto = 0, valendo = false, ant = 0, ultimoT = -1, sumiu = 0, dito = '';
    const fechar = () => { viva = false; fluxo?.getTracks().forEach(t => t.stop()); video.srcObject = null; }, dizer = t => { if (t !== dito) ao.estado(dito = t); };
    (async () => {
      try { dizer('Abrindo a câmera'); fluxo = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 30 } } }); }
      catch (e) { if (viva) ao.falha(e.name === 'NotAllowedError' ? 'A câmera não foi liberada. Você pode continuar sem ela.' : 'Não encontramos uma câmera livre. Você pode continuar sem ela.'); return; }
      if (!viva) return fechar(); video.srcObject = fluxo; await video.play().catch(() => {}); dizer('Preparando a contagem');
      let m; try { m = await carregar(); } catch { if (viva) ao.falha('A contagem não abriu neste aparelho. Você pode continuar sem a câmera.'); return; } if (!viva) return;
      const c = tela.getContext('2d');
      (function roda(agora) { if (!viva) return; requestAnimationFrame(roda); if (video.currentTime === ultimoT || video.readyState < 2 || agora - ant < 45) return; const dt = min(.4, (agora - ant) / 1000); ant = agora; ultimoT = video.currentTime;
        let r; try { r = m.detectForVideo(video, agora); } catch { return; } const i = r.landmarks[0], w = r.worldLandmarks[0]; if (tela.width !== video.videoWidth) { tela.width = video.videoWidth; tela.height = video.videoHeight; } c.clearRect(0, 0, tela.width, tela.height);
        const ve = n => i && (i[n].visibility ?? 1) > .5 && i[n].x > -.03 && i[n].x < 1.03 && i[n].y > -.03 && i[n].y < 1.03, lado = s => ({ w: n => w[n + s], i: n => i[n + s], ok: regra.usa.every(n => ve(n + s)), v: regra.usa.reduce((a, n) => a + (i?.[n + s].visibility ?? 0), 0) });
        const a = lado(0), b = lado(1), bom = a.ok || b.ok;
        if (i) { c.lineCap = 'round'; c.lineWidth = tela.width / 90; for (const [x, y] of OSSOS) if (ve(x) && ve(y)) { c.strokeStyle = bom ? '#4fe3c1' : '#ff8136'; c.beginPath(); c.moveTo(i[x].x * tela.width, i[x].y * tela.height); c.lineTo(i[y].x * tela.width, i[y].y * tela.height); c.stroke(); } }
        if (!bom) { sumiu += dt; pronto = 0; if (sumiu > .8) dizer(i ? 'Afaste um pouco: o corpo precisa aparecer inteiro' : regra.onde); if (valendo && regra.segura) ao.tempo(dt, false); return; } sumiu = 0;
        const melhor = a.v >= b.v ? a : b;
        if (regra.segura) { const ok = regra.segura(melhor); if (!valendo) { pronto = ok ? pronto + dt : 0; dizer(ok ? 'Isso, segure' : 'Fique na posição'); if (pronto > .8) { valendo = true; ao.comecou(); } } else { dizer(ok ? '' : regra.dica); ao.tempo(dt, ok); } return; }
        const graus = regra.angulo(melhor, a, b); abrir.graus = graus; const p = (graus - regra.de) / (regra.ate - regra.de);
        if (!valendo) { pronto = p < .35 ? pronto + dt : 0; dizer(p < .35 ? 'Parado um instante' : 'Fique na posição inicial'); ao.passo(max(0, min(1, p))); if (pronto > .9) { valendo = true; dizer(''); ao.comecou(); } return; }
        dizer(''); const x = cont.ler(graus, agora / 1000); ao.passo(x.p); if (x.adaptou) ao.adaptou(); if (x.rep) ao.rep();
      })(0);
    })();
    return { fechar };
  }
  window.Camera = { serve: d => !!REGRAS[d] && !!navigator.mediaDevices?.getUserMedia && typeof WebAssembly === 'object', onde: d => REGRAS[d].onde, segura: d => !!REGRAS[d]?.segura, abrir: (...a) => { let f, fim = false; abrir(...a).then(x => { f = x; if (fim) x.fechar(); }); return { fechar() { fim = true; f?.fechar(); } }; }, contador, REGRAS, get graus() { return abrir.graus; } };
})();
