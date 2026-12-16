// Gravar ou escolher um vídeo: usado na biblioteca da clínica e no vídeo de dúvida do cliente.
(() => {
const $ = i => document.getElementById(i), v = $('v'), arq = $('arq'), txt = $('gravar').querySelector('span'), dica = $('dica'); let fluxo, mr, rel;
const fecha = () => { fluxo?.getTracks().forEach(t => t.stop()); fluxo = null; v.srcObject = null; };
const mostra = f => { v.hidden = false; v.src = URL.createObjectURL(f); v.controls = true; v.loop = true; v.play().catch(() => {}); dica.textContent = `Vídeo pronto (${(f.size / 1048576).toFixed(1).replace('.', ',')} MB). Confira e envie.`; if (f.size > 80 * 1048576) dica.textContent = 'O vídeo passa de 80 MB. Grave um trecho menor.'; };
arq.onchange = () => { if (arq.files[0]) { fecha(); mostra(arq.files[0]); txt.textContent = 'Gravar outro'; } };
$('gravar').onclick = async () => {
  if (mr?.state === 'recording') return mr.stop();
  if (!fluxo) { try { fluxo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: $('f').dataset.camera || 'environment', width: { ideal: 1280 } }, audio: true }); } catch { dica.textContent = 'A câmera não abriu. Permita o uso no navegador ou escolha um vídeo já gravado.'; return; } v.hidden = false; v.controls = false; v.removeAttribute('src'); v.srcObject = fluxo; v.muted = true; v.play(); txt.textContent = 'Começar a gravar'; return; }
  const tipo = ['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/mp4', 'video/webm'].find(t => MediaRecorder.isTypeSupported(t)), partes = []; mr = new MediaRecorder(fluxo, { mimeType: tipo, videoBitsPerSecond: 2500000 }); mr.ondataavailable = e => partes.push(e.data);
  mr.onstop = () => { clearInterval(rel); $('rec').hidden = true; fecha(); const m = tipo.split(';')[0], f = new File(partes, 'exercicio.' + m.split('/')[1], { type: m }), d = new DataTransfer(); d.items.add(f); arq.files = d.files; mostra(f); txt.textContent = 'Gravar outro'; };
  let s = 0; $('rec').textContent = 'Gravando 0 s'; $('rec').hidden = false; rel = setInterval(() => { $('rec').textContent = `Gravando ${++s} s`; if (s >= 60) mr.stop(); }, 1000); mr.start(); txt.textContent = 'Parar';
};
$('f').addEventListener('submit', e => { if (!arq.files.length) { e.preventDefault(); e.stopImmediatePropagation(); dica.textContent = 'Grave ou escolha um vídeo antes de enviar.'; $('gravar').focus(); } else $('envia').textContent = 'Enviando…'; });
addEventListener('pagehide', fecha);
})();
