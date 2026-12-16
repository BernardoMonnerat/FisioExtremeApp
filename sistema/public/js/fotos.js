// Reduz a foto no próprio aparelho antes de enviar. Redesenhar também tira o lugar e a data gravados pela câmera.
document.getElementById('f-foto')?.addEventListener('submit', async e => {
  e.preventDefault(); const f = e.target, erro = document.getElementById('erro-foto'), b = f.querySelector('.bt-agua'); erro.hidden = true;
  try {
    const img = await createImageBitmap(f.foto.files[0], { imageOrientation: 'from-image' }), k = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
    c.width = img.width * k; c.height = img.height * k; c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    const d = new FormData(); d.append('angulo', f.angulo.value); d.append('foto', await new Promise(r => c.toBlob(r, 'image/jpeg', .86)), 'foto.jpg');
    const r = await fetch(f.dataset.url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: d });
    if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message); location.reload();
  } catch (x) { erro.textContent = x.message || 'Não deu para usar essa foto. Tente outra.'; erro.hidden = false; b.disabled = false; }
});
