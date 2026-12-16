// Treino guiado: nota antes → exercícios com voz e contagem → nota depois.
(() => {
  const T = window.TREINO, tela = document.getElementById('tela'), ic = n => ({ pausa: '<path d="M7 5v14M17 5v14"/>', toca: '<path d="m7 4 13 8-13 8z"/>', pula: '<path d="m5 4 10 8-10 8zM19 5v14"/>', som: '<path d="M11 5 6 9H2v6h4l5 4zM15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/>', mudo: '<path d="M11 5 6 9H2v6h4l5 4zM22 9l-6 6M16 9l6 6"/>', x: '<path d="M18 6 6 18M6 6l12 12"/>', cam: '<path d="m16 10 5-3v10l-5-3M4 6h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z"/>', mais: '<path d="M12 5v14M5 12h14"/>' })[n];
  const svg = n => `<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ic(n)}</svg>`;
  const esc = s => { const d = document.createElement('i'); d.textContent = s ?? ''; return d.innerHTML.replaceAll('"', '&quot;'); };
  let voz = localStorage.voz !== '0', i = 0, serie = 1, feitos = 0, inicio = 0, rel = null, trava = null, regiao = T.regiao, acabou = false, leve_ = false, giro = 0, cam = null, usaCam = false, contadas = 0;
  const VISUAL = { tapete: '#8fbdf8', larg: 1.2 };
  function falar(t, forca) { if (!voz || !('speechSynthesis' in window)) return; if (forca) speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(t); u.lang = 'pt-BR'; u.rate = 1.02; const v = speechSynthesis.getVoices().find(v => v.lang.replace('_', '-') === 'pt-BR'); if (v) u.voice = v; speechSynthesis.speak(u); }
  const acordada = async () => { try { trava = await navigator.wakeLock?.request('screen'); } catch { /* o aparelho não deixa */ } };
  document.addEventListener('visibilitychange', () => { if (!document.hidden && inicio && !acabou) acordada(); });
  addEventListener('pagehide', () => { window.speechSynthesis?.cancel(); });
  const parar = () => { clearInterval(rel); rel = null; cam?.fechar(); cam = null; };
  const segundos = () => inicio ? Math.round((Date.now() - inicio) / 1000) : 0;
  const topo = () => `<div class="linha" style="flex-wrap:nowrap"><button class="bt bt-vidro bt-ic" id="sair" aria-label="Sair do treino">${svg('x')}</button><div class="traco" role="img" aria-label="Exercício ${i + 1} de ${T.itens.length}">${T.itens.map((_, n) => `<i class="${n < i ? 'ok' : n === i ? 'agora' : ''}"></i>`).join('')}</div><button class="bt bt-vidro bt-ic" id="voz" aria-pressed="${voz}" aria-label="Voz">${svg(voz ? 'som' : 'mudo')}</button></div>`;
  const ligaTopo = () => { document.getElementById('sair').onclick = () => confirmar('Sair do treino? O que você já fez fica registrado.', () => { if (feitos) terminar({ interrompido: true }).finally(() => location = '/app'); else location = '/app'; }); const v = document.getElementById('voz'); v.onclick = () => { voz = !voz; localStorage.voz = voz ? '1' : '0'; if (!voz) window.speechSynthesis?.cancel(); v.innerHTML = svg(voz ? 'som' : 'mudo'); v.setAttribute('aria-pressed', voz); }; };
  const terminar = x => enviar('/app/treino', { plano_id: T.plano, feitos, segundos: segundos(), interrompido: false, leve: leve_, camera: contadas, ...x });

  function perguntar({ titulo, sub, botao, extra = '', ao }) {
    tela.innerHTML = `<div class="fase" style="justify-content:center"><div class="claro pilha-g"><div><h1 tabindex="-1" style="outline:0">${titulo}</h1>${sub ? `<p class="suave" style="margin-top:8px">${sub}</p>` : ''}</div><label>Parte do corpo<select id="reg">${Object.entries(T.nomes).map(([k, v]) => `<option value="${k}" ${k === regiao ? 'selected' : ''}>${v}</option>`).join('')}</select></label><div class="pilha"><div id="notas"></div><div class="escala suave"><span>Sem dor</span><span>Pior dor</span></div></div>${extra}<p class="aviso aviso-erro" id="falha" hidden></p><button class="bt bt-forte" id="ir" disabled>Escolha a nota</button></div><a class="bt bt-vidro" href="/app">Voltar ao início</a></div>`;
    let nota = null; const b = document.getElementById('ir'); botoesDeNota(document.getElementById('notas'), n => { nota = n; b.disabled = false; b.textContent = botao; }); document.getElementById('reg').onchange = e => regiao = e.target.value;
    b.onclick = async () => { b.disabled = true; try { await ao(nota); } catch (e) { const f = document.getElementById('falha'); f.hidden = false; f.textContent = e.message; b.disabled = false; } }; tela.querySelector('h1').focus(); scrollTo(0, 0);
  }
  function pare(texto) {
    acabou = true; parar(); trava?.release?.(); falar('Pare o exercício. Avisamos a clínica.', true);
    tela.innerHTML = `<div class="fase" style="justify-content:center"><div class="parar"><h1 tabindex="-1" style="outline:0">Pare por hoje</h1><p>${texto} Avisamos a equipe da clínica.</p><p><b>Dor no peito, falta de ar ou perda de força de repente?</b> Isso é emergência: ligue 192.</p><a class="bt bt-leve" href="tel:192">Ligar 192</a><a class="bt bt-leve" href="https://wa.me/${T.whats}" target="_blank" rel="noopener">WhatsApp da clínica</a></div><a class="bt bt-vidro" href="/app">Voltar ao início</a></div>`; tela.querySelector('h1').focus();
  }
  const antes = () => perguntar({ titulo: 'Como está a dor agora?', sub: 'Assim comparamos com o final do treino.', botao: 'Começar', ao: async n => {
    const j = await enviar('/app/corpo', { regiao, nota: n, momento: 'antes' }); if (n >= T.alta || j.alerta) return pare(`Com dor ${n}, o melhor é não treinar antes de falar com o profissional.`);
    if (n >= T.leve[0] && n <= T.leve[1]) return ofereceLeve(n); comecar(); } });
  const comecar = () => { inicio = Date.now(); acordada(); falar('Vamos começar.', true); exercicio(); };
  function ofereceLeve(n) { // metade das séries, sem mudar os exercícios
    tela.innerHTML = `<div class="fase" style="justify-content:center"><div class="claro pilha"><h1 tabindex="-1" style="outline:0">Hoje pode ser mais leve</h1><p>Com dor ${n}, você pode fazer os mesmos exercícios com metade das séries. O profissional fica sabendo da escolha.</p><button class="bt bt-forte" id="l">Fazer a versão leve</button><button class="bt bt-leve" id="t">Fazer o treino completo</button><a class="bt bt-texto" href="/app">Hoje não vou treinar</a></div></div>`;
    document.getElementById('l').onclick = () => { leve_ = true; T.itens.forEach(x => x.series = Math.max(1, Math.floor(x.series / 2))); comecar(); }; document.getElementById('t').onclick = comecar; tela.querySelector('h1').focus();
  }

  function anel(v, total, texto, sub) { const c = 2 * Math.PI * 45; return `<div class="anel"><svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="45"/><circle class="cheio" cx="50" cy="50" r="45" stroke-dasharray="${c}" stroke-dashoffset="${c * (1 - v / total)}"/></svg><div><b id="num">${texto}</b><small id="sub">${sub}</small></div></div>`; }
  function girar(v, total, texto) { const c = tela.querySelector('.cheio'); if (!c) return; c.style.strokeDashoffset = 2 * Math.PI * 45 * (1 - v / total); document.getElementById('num').textContent = texto; }

  function exercicio() {
    parar(); const x = T.itens[i]; serie = 1;
    tela.innerHTML = `${topo()}<div class="fase"><div class="palco">${x.video ? `<video src="${x.video}" autoplay loop muted playsinline></video>` : `<div id="b" data-corpo="${x.desenho}" data-nome="${esc(x.nome)}"></div><span class="gire">Arraste para girar</span>`}</div><div><h1 tabindex="-1" style="outline:0">${esc(x.nome)}</h1>${x.video ? '' : `<div class="chips" style="margin-top:10px">${Corpo.musculos(x.desenho).map(m => `<span>${m}</span>`).join('')}</div>`}<p style="margin-top:10px">${esc(x.como)}</p>${x.recado ? `<p style="margin-top:8px"><b>Recado para você:</b> ${esc(x.recado)}</p>` : ''}${x.cuidado ? `<p class="suave" style="margin-top:8px">${esc(x.cuidado)}</p>` : ''}</div><button class="bt bt-forte" id="vai">${svg('toca')}Começar: ${x.series} ${x.series === 1 ? 'série' : 'séries'} de ${x.seg ? x.seg + ' segundos' : x.reps}</button>${comCam(x) ? `<button class="bt bt-vidro" id="vcam">${svg('cam')}Contar com a câmera</button>` : ''}<button class="bt bt-texto bt-claro" id="pula">Pular este exercício</button></div>`;
    if (!x.video) Corpo.montar(document.getElementById('b'), VISUAL); ligaTopo(); falar(`${x.nome}. ${x.como}`, true); document.getElementById('vai').onclick = () => { usaCam = false; contar(); }; document.getElementById('vcam')?.addEventListener('click', () => avisoCam(x)); document.getElementById('pula').onclick = () => { i++; proximo(); }; tela.querySelector('h1').focus(); scrollTo(0, 0);
  }
  // Repetições e a prancha (que conta o tempo só com o corpo alinhado). Com vídeo da clínica não há como saber o movimento.
  const comCam = x => !x.video && window.Camera?.serve(x.desenho) && Camera.segura(x.desenho) === x.seg > 0;
  function avisoCam(x) {
    if (localStorage.camera === '1') { usaCam = true; return contarCam(); }
    tela.innerHTML = `${topo()}<div class="fase" style="justify-content:center"><div class="claro pilha"><h1 tabindex="-1" style="outline:0">A câmera conta para você</h1><p>${Camera.onde(x.desenho)} O corpo inteiro precisa aparecer.</p><p>O vídeo é analisado só neste aparelho. Nada é gravado nem enviado.</p><button class="bt bt-forte" id="s">${svg('cam')}Abrir a câmera</button><button class="bt bt-leve" id="n">Agora não</button></div></div>`; ligaTopo(); falar(Camera.onde(x.desenho), true);
    document.getElementById('s').onclick = () => { localStorage.camera = '1'; usaCam = true; contarCam(); }; document.getElementById('n').onclick = exercicio; tela.querySelector('h1').focus();
  }
  function contarCam() {
    parar(); const x = T.itens[i], tempo = x.seg > 0, total = tempo ? x.seg : x.reps; let n = 0, corrido = 0, fim = false, falou = 0;
    tela.innerHTML = `${topo()}<div class="fase"><div class="palco cam"><video id="v" muted playsinline></video><canvas id="k"></canvas><div id="b" data-corpo="${x.desenho}" data-nome="${esc(x.nome)}"></div><p id="estado" role="status"></p></div><div class="linha" style="gap:18px;flex-wrap:nowrap">${anel(0, total, tempo ? total : 0, tempo ? 'segundos' : `de ${total}`)}<div><h1 style="font-size:27px">${esc(x.nome)}</h1><p class="suave">Série ${serie} de ${x.series}${leve_ ? ', versão leve' : ''}</p><button class="bt bt-texto bt-claro" id="sem" style="padding-inline:0">Continuar sem a câmera</button></div></div><div class="comandos">${tempo ? '' : `<button class="bt bt-vidro" id="mais">${svg('mais')}Contar uma</button>`}<button class="bt bt-dor" id="dor">Senti dor</button><button class="bt bt-vidro" id="pula">${svg('pula')}Pular</button></div></div>`;
    const b = Corpo.montar(document.getElementById('b'), { ...VISUAL, controlado: true, giro: 0, larg: undefined }), $ = k => document.getElementById(k), aberto = () => document.querySelector('dialog[open]'); ligaTopo();
    const acabou_ = () => { if (fim) return; fim = true; setTimeout(() => { if (tela.contains($('k'))) { parar(); serie < x.series ? descansar(x.descanso) : (feitos++, i++, proximo()); } }, 900); };
    const soma = daCam => { if (fim || aberto()) return; n++; if (daCam) contadas++; girar(n, total, n); $('num').animate?.([{ scale: 1.35 }, { scale: 1 }], 300); falar(String(n), true); if (n >= total) acabou_(); };
    const estado = t => { $('estado').textContent = t; $('estado').hidden = !t; if (t && Date.now() - falou > 6000 && !/Parado|Abrindo|Preparando|Isso/.test(t)) { falou = Date.now(); falar(t, true); } };
    cam = Camera.abrir($('v'), $('k'), x.desenho, { estado, comecou: () => falar('Pode começar', true), passo: p => b.por(p / 2), rep: () => soma(true), adaptou: () => { falou = Date.now(); falar('Tudo bem. Vou contar até onde for confortável para você.', true); },
      tempo: (dt, ok) => { if (!ok || fim || aberto()) return; const a = Math.floor(corrido); corrido += dt; const s = Math.min(total, Math.floor(corrido)); if (s !== a) { girar(s, total, total - s); if (total - s <= 3 && s < total) falar(String(total - s)); } if (s >= total) acabou_(); },
      falha: t => { usaCam = false; delete localStorage.camera; estado(t); } });
    $('mais')?.addEventListener('click', () => soma(false)); $('sem').onclick = () => { usaCam = false; contar(); }; $('pula').onclick = () => { i++; proximo(); }; $('dor').onclick = () => { parar(); window.speechSynthesis?.cancel(); sentiu(); };
  }
  function contar() {
    if (usaCam && comCam(T.itens[i])) return contarCam();
    parar(); const x = T.itens[i], tempo = x.seg > 0, total = tempo ? x.seg : x.reps, ritmo = tempo ? 1 : (x.video ? 4 : Corpo.ritmo(x.desenho)); let pausado = false, preparo = 3, corrido = 0, ult = -1;
    tela.innerHTML = `${topo()}<div class="fase"><div class="palco">${x.video ? `<video src="${x.video}" autoplay loop muted playsinline></video>` : '<div id="b" data-corpo="' + x.desenho + '" data-nome="' + esc(x.nome) + '"></div>'}</div><div class="linha" style="gap:18px;flex-wrap:nowrap">${anel(0, total, 3, 'prepare')}<div><h1 style="font-size:27px">${esc(x.nome)}</h1><p class="suave">Série ${serie} de ${x.series}${leve_ ? ', versão leve' : ''}</p></div></div><div class="comandos"><button class="bt bt-vidro" id="pausa">${svg('pausa')}Pausar</button><button class="bt bt-dor" id="dor">Senti dor</button><button class="bt bt-vidro" id="pula">${svg('pula')}Pular</button></div></div>`;
    const b = x.video ? null : Corpo.montar(document.getElementById('b'), { ...VISUAL, controlado: true, giro }); ligaTopo(); falar('Prepare', true);
    let ant = performance.now(); const passo = 50;
    rel = setInterval(() => {
      const agora = performance.now(), dt = Math.min(.5, (agora - ant) / 1000); ant = agora; if (pausado || document.querySelector('dialog[open]')) return;
      if (preparo > 0) { preparo -= dt; const n = Math.max(1, Math.ceil(preparo)); document.getElementById('num').textContent = n; if (preparo <= 0) { document.getElementById('sub').textContent = tempo ? 'segundos' : `de ${total}`; falar('Vai'); } return; }
      corrido += dt; if (b) b.por(tempo ? (Corpo.segura(x.desenho) ? Math.min(.5, corrido / 4) : corrido / Corpo.ritmo(x.desenho)) : corrido / ritmo);
      const n = Math.min(total, Math.floor(corrido / ritmo)); if (n !== ult) { ult = n; girar(n, total, tempo ? total - n : n); if (n > 0) { if (tempo) { if (total - n <= 3 && n < total) falar(String(total - n)); } else falar(String(n)); } }
      if (n >= total) { parar(); serie < x.series ? descansar(x.descanso) : (feitos++, i++, proximo()); }
    }, passo);
    document.getElementById('pausa').onclick = e => { pausado = !pausado; const v = tela.querySelector('video'); v?.[pausado ? 'pause' : 'play'](); e.currentTarget.innerHTML = svg(pausado ? 'toca' : 'pausa') + (pausado ? 'Continuar' : 'Pausar'); };
    document.getElementById('pula').onclick = () => { i++; proximo(); }; document.getElementById('dor').onclick = () => { parar(); window.speechSynthesis?.cancel(); sentiu(); };
  }
  function descansar(s) {
    if (!s) { serie++; return contar(); } parar(); let falta = s, ant = performance.now(); falar(`Descanse ${s} segundos`, true);
    tela.innerHTML = `${topo()}<div class="fase" style="justify-content:center;align-items:center;text-align:center"><h1>Descanse</h1>${anel(0, s, s, 'segundos')}<p class="suave">Depois vem a série ${serie + 1} de ${T.itens[i].series}</p><button class="bt bt-forte" id="ja">Já estou pronto</button></div>`; ligaTopo();
    const ir = () => { parar(); serie++; contar(); }; document.getElementById('ja').onclick = ir;
    rel = setInterval(() => { const a = performance.now(); if (!document.querySelector('dialog[open]')) falta -= (a - ant) / 1000; ant = a; if (falta <= 0) return ir(); girar(s - falta, s, Math.ceil(falta)); }, 200);
  }
  const proximo = () => i < T.itens.length ? exercicio() : depois();
  const sentiu = () => perguntar({ titulo: 'Onde doeu e quanto?', sub: 'O treino está parado.', botao: 'Avisar e decidir', ao: async n => {
    if (n < 4) { const j = await enviar('/app/corpo', { regiao, nota: n, momento: 'durante' }); if (j.alerta) { await terminar({ interrompido: true }); return pare(`A dor subiu para ${n}.`); } return leve(n); }
    await terminar({ interrompido: true, regiao, nota: n, momento: 'durante' }); pare(`Você marcou dor ${n} durante o exercício.`); } });
  function leve(n) { tela.innerHTML = `<div class="fase" style="justify-content:center"><div class="claro pilha"><h1 tabindex="-1" style="outline:0">Dor ${n} anotada</h1><p>O profissional vai ver. Se ainda incomoda, pule este exercício ou encerre por hoje.</p><button class="bt bt-agua" id="p">Pular este exercício</button><button class="bt bt-leve" id="r">Refazer com calma</button><button class="bt bt-texto" id="e">Encerrar por hoje</button></div></div>`; document.getElementById('p').onclick = () => { i++; proximo(); }; document.getElementById('r').onclick = exercicio; document.getElementById('e').onclick = depois; tela.querySelector('h1').focus(); }
  function depois() {
    parar(); falar('Treino concluído. Como ficou a dor?', true);
    perguntar({ titulo: feitos === T.itens.length ? 'Treino completo!' : `Você fez ${feitos} de ${T.itens.length}`, sub: 'Como ficou a dor agora?', botao: 'Continuar', extra: '<label>Ficou alguma dúvida? <small>Opcional. O profissional lê antes da sessão.</small><textarea id="duv" maxlength="600"></textarea></label>', ao: async n => {
      const j = await terminar({ regiao, nota: n, momento: 'depois', interrompido: feitos < T.itens.length, duvida: document.getElementById('duv').value.trim() || null }); if (j.alerta) return pare(`A dor ficou em ${n}.`);
      acabou = true; trava?.release?.(); esforco(j.treino); } });
  }
  // ——— depois do treino: esforço, o que melhorou e o marco do dia ———
  const AREAS = T.areas, vaiCom = (id, dados) => enviar(`/app/treino/${id}/fim`, dados);
  function esforco(id) {
    falar('Como foi o esforço?', true); const n = { facil: 1, bom: 2, dificil: 3 }, sub = { facil: 'Dava para fazer mais', bom: 'Na medida certa', dificil: 'Foi no meu limite' };
    tela.innerHTML = `<div class="fase" style="justify-content:center"><h1 tabindex="-1" style="outline:0">Como foi o esforço?</h1><p class="suave">O profissional usa a resposta para acertar o próximo treino.</p><div class="tres">${Object.entries(T.esforco).map(([k, t]) => `<button data-e="${k}"><svg viewBox="0 0 52 52" aria-hidden="true">${[0, 1, 2].map(i => `<rect class="${i < n[k] ? 'sim' : ''}" x="${6 + i * 14}" y="${32 - i * 12}" width="10" height="${14 + i * 12}" rx="3"/>`).join('')}</svg><b>${t}</b><small>${sub[k]}</small></button>`).join('')}</div></div>`;
    tela.querySelector('h1').focus(); scrollTo(0, 0); tela.querySelectorAll('[data-e]').forEach(b => b.onclick = () => melhoras(id, b.dataset.e));
  }
  function melhoras(id, e) {
    falar('Você percebeu alguma melhora?', true);
    tela.innerHTML = `<div class="fase" style="gap:24px"><div><h1 tabindex="-1" style="outline:0">O que melhorou?</h1><p class="suave" style="margin-top:6px">Toque em tudo o que você percebeu. Fica guardado na sua história.</p></div>${Object.entries(AREAS).map(([k, a]) => `<div class="area"><h3>${esc(a.nome)}</h3><div class="chips-t">${a.opcoes.map(o => `<button type="button" data-a="${k}" aria-pressed="false">${esc(o)}</button>`).join('')}</div></div>`).join('')}<div class="cartao pilha"><h2>Quer guardar um marco de hoje?</h2><p class="suave">Algo que você quer lembrar depois. Por exemplo: subi a escada sem segurar.</p><textarea id="mc" maxlength="200" aria-label="Seu marco de hoje"></textarea><label id="ma" hidden>Esse marco é<select id="mar">${Object.entries(AREAS).map(([k, a]) => `<option value="${k}" ${k === 'vida' ? 'selected' : ''}>${esc(a.nome.toLowerCase())}</option>`).join('')}</select></label></div><div class="rodape"><p class="aviso aviso-erro" id="falha" hidden></p><button class="bt bt-forte" id="ok">Hoje não percebi nada</button></div></div>`;
    const $ = i => document.getElementById(i), sim = () => [...tela.querySelectorAll('.chips-t [aria-pressed=true]')], rotulo = () => { $('ma').hidden = !$('mc').value.trim(); $('ok').textContent = sim().length || $('mc').value.trim() ? 'Guardar e terminar' : 'Hoje não percebi nada'; };
    tela.querySelectorAll('.chips-t button').forEach(b => b.onclick = () => { b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') !== 'true'); rotulo(); }); $('mc').oninput = rotulo; tela.querySelector('h1').focus(); scrollTo(0, 0);
    $('ok').onclick = async () => { $('ok').disabled = true; try { comemorar(await vaiCom(id, { esforco: e, melhoras: sim().slice(0, 12).map(b => ({ area: b.dataset.a, texto: b.textContent })), marco: $('mc').value.trim() || null, marco_area: $('mar').value })); } catch (x) { $('falha').hidden = false; $('falha').textContent = x.message; $('ok').disabled = false; } };
  }
  function comemorar(r) {
    const tudo = feitos === T.itens.length, d = r.desafio, c = 2 * Math.PI * 45; falar(tudo ? 'Parabéns! Treino completo.' : 'Treino registrado.', true);
    tela.innerHTML = `<div class="fase fim"><div class="ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="M5 12.5 10 17.5 19.5 7"/></svg></div><h1 tabindex="-1" style="outline:0">${tudo ? 'Treino completo!' : 'Treino registrado'}</h1><dl class="numeros cartao"><div><dt>${r.minutos === 1 ? 'minuto' : 'minutos'}</dt><dd>${r.minutos}</dd></div><div><dt>${r.total === 1 ? 'treino completo' : 'treinos completos'}</dt><dd>${r.total}</dd></div><div><dt>${r.melhoras === 1 ? 'melhora anotada' : 'melhoras anotadas'}</dt><dd>${r.melhoras}</dd></div></dl>${r.medalhas.length ? `<div class="pilha"><h2>${r.medalhas.length === 1 ? 'Medalha nova' : 'Medalhas novas'}</h2><ul class="medalhas" style="justify-content:center;grid-template-columns:repeat(auto-fit,minmax(110px,150px))">${r.medalhas.map(m => `<li class="medalha tem nova"><i>${T.icones[m.icone] || ''}</i><b>${esc(m.nome)}</b></li>`).join('')}</ul></div>` : ''}<div class="cartao desafio" style="text-align:left"><div class="anel" aria-hidden="true"><svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="45"/><circle class="cheio" cx="50" cy="50" r="45" stroke-dasharray="${c}" stroke-dashoffset="${c}"/></svg><div><b>${d.feitos}</b><small>de ${d.meta}</small></div></div><div><h2>Desafio do mês</h2><p class="suave">${d.faltam ? (d.faltam === 1 ? 'Falta 1 dia de treino.' : `Faltam ${d.faltam} dias de treino.`) : 'Cumprido!'}</p></div></div><a class="bt bt-forte" href="/app">Voltar ao início</a><a class="bt bt-leve" href="/app/diario">Ver metas e marcos</a></div>`;
    setTimeout(() => { const a = tela.querySelector('.cheio'); if (a) { a.style.transition = 'stroke-dashoffset 1s cubic-bezier(.22,1,.36,1)'; a.style.strokeDashoffset = c * (1 - Math.min(1, d.feitos / d.meta)); } }, 60); tela.querySelector('h1').focus(); scrollTo(0, 0); if (tudo || r.medalhas.length) festa();
  }
  tela.innerHTML = ''; antes();
})();
