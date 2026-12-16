// Testa só a conta das repetições, com ângulos inventados: node ferramentas/camera/testar.mjs
import fs from 'fs'; import vm from 'vm'; import assert from 'assert';
const w = {}; vm.runInNewContext(fs.readFileSync(new URL('../../sistema/public/js/camera.js', import.meta.url), 'utf8'), { window: w, navigator: {}, Math, performance, WebAssembly });
const onda = (r, n, alcance, ruido = 0, seg = 4) => { const c = w.Camera.contador(r); let reps = 0, ad = 0; for (let t = 0; t < n * seg; t += 1 / 15) { const p = (1 - Math.cos(t / seg * 2 * Math.PI)) / 2 * alcance, x = c.ler(r.de + (r.ate - r.de) * p + (Math.sin(t * 91) + Math.sin(t * 57)) * ruido / 2, t); reps += x.rep; ad += x.adaptou; } return { reps, ad }; };
for (const [n, r] of Object.entries(w.Camera.REGRAS)) { if (r.segura) continue;
  assert.equal(onda(r, 10, 1).reps, 10, n + ': completo'); assert.equal(onda(r, 10, 1, 8).reps, 10, n + ': com tremor'); assert.equal(onda(r, 10, 0, 8).reps, 0, n + ': parado');
  const c = onda(r, 10, r.conta * .7); assert.equal(c.ad, 1, n + ': adapta uma vez'); assert.equal(c.reps, 8, n + ': alcance menor conta depois de duas'); assert.equal(onda(r, 10, .12, 4).reps, 0, n + ': balanço não conta'); }
console.log('Contagem certa em todos os exercícios.');
