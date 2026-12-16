// Filtros da biblioteca (parte do corpo e nível), usados na biblioteca e ao montar treino.
const FILTRO = { grupo: '', nivel: '' }, passaFiltro = l => (!FILTRO.grupo || l.dataset.grupo === FILTRO.grupo) && (!FILTRO.nivel || l.dataset.nivel === FILTRO.nivel);
function ligarFiltros(ao) { document.querySelectorAll('#filtros [data-filtro]').forEach(e => { const k = e.dataset.filtro; if (e.tagName === 'SELECT') e.onchange = () => { FILTRO[k] = e.value; ao(); }; else e.onclick = () => { FILTRO[k] = e.dataset.v; document.querySelectorAll(`#filtros [data-filtro=${k}]`).forEach(x => x.setAttribute('aria-pressed', x === e)); ao(); }; }); }
(() => { // só na tela da biblioteca
  const conta = document.getElementById('conta'); if (!conta) return; const lis = [...document.querySelectorAll('#bib > li')], q = document.getElementById('busca');
  const ao = () => { const t = q.value.toLowerCase().trim(); let n = 0; lis.forEach(l => { l.hidden = !passaFiltro(l) || !l.dataset.nome.includes(t); n += !l.hidden; }); conta.textContent = n === 1 ? '1 exercício' : `${n} exercícios`; }; q.oninput = ao; ligarFiltros(ao);
  // ao passar o mouse ou focar, o boneco se mexe
  document.getElementById('bib').addEventListener('click', async e => { const b = e.target.closest('[data-pausa]'); if (!b) return; b.disabled = true; try { const r = await enviar(`/painel/exercicios/${b.dataset.pausa}/pausa`, {}); b.setAttribute('aria-pressed', r.pausa); b.querySelector('span').textContent = r.pausa ? 'Na pausa de 3 min' : 'Pôr na pausa'; } catch { b.querySelector('span').textContent = 'Não salvou. Tente de novo'; } b.disabled = false; });
})();
