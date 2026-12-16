// Esculpe o corpo 3D do aplicativo (forma própria, sem modelo de terceiros) e grava public/3d/corpo.bin.
// Uso: node gerar.mjs   |  x = frente, y = cima, z+ = lado direito da pessoa
import fs from 'fs';
const V = { s: (a, b) => a.map((v, i) => v - b[i]), a: (a, b, k = 1) => a.map((v, i) => v + b[i] * k), d: (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2], l: a => Math.hypot(...a) };
const n = a => { const l = V.l(a) || 1; return a.map(v => v / l); }, mix = (a, b, t) => a + (b - a) * t, lim = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x)), passo = (a, b, x) => { const t = lim((x - a) / (b - a)); return t * t * (3 - 2 * t); };
const smin = (a, b, k) => { const h = Math.max(k - Math.abs(a - b), 0) / k; return Math.min(a, b) - h * h * h * k / 6; };
// peças: elipse (eixo maior orientado por dir) e cone arredondado
const elip = (c, r, dir) => { const y = n(dir || [0, 1, 0]), x = n(V.a([1, 0, 0], y, -y[0])), z = [x[1] * y[2] - x[2] * y[1], x[2] * y[0] - x[0] * y[2], x[0] * y[1] - x[1] * y[0]];
  return p => { const q = V.s(p, c), l = [V.d(q, x), V.d(q, y), V.d(q, z)], k0 = Math.hypot(l[0] / r[0], l[1] / r[1], l[2] / r[2]), k1 = Math.hypot(l[0] / r[0] ** 2, l[1] / r[1] ** 2, l[2] / r[2] ** 2); return k1 < 1e-6 ? -Math.min(...r) : k0 * (k0 - 1) / k1; }; };
const cone = (a, b, ra, rb, ach = 1) => p => { const ba = V.s(b, a), pa = V.s(p, a), t = lim(V.d(pa, ba) / V.d(ba, ba)), q = V.s(pa, ba.map(v => v * t)); return V.l(q) - mix(ra, rb, t); };
const juntar = (ps, k) => p => ps.reduce((m, f) => smin(m, f(p), k), 1);

// juntas em repouso (lado direito; o esquerdo é espelho)
export const J = { pelve: [0, .95, 0], cintura: [-.005, 1.07, 0], torax: [-.015, 1.22, 0], pescoco: [-.02, 1.475, 0], cabeca: [.0, 1.565, 0], quadril: [0, .915, .092], joelho: [.004, .49, .128], tornozelo: [-.018, .083, .158], ponta: [.11, .03, .172], ombro: [-.012, 1.418, .172] };
const dB = n([.0, -.80, .60]), dA = n([.05, -.80, .60]); J.cotovelo = V.a(J.ombro, dB, .285); J.punho = V.a(J.cotovelo, dA, .25); J.mao = V.a(J.punho, dA, .17);
const lado = (a, b, t, o) => V.a(a.map((v, i) => mix(v, b[i], t)), o);
const tronco = juntar([
  elip([-.005, 1.27, 0], [.108, .17, .138]), elip([-.022, 1.385, 0], [.082, .085, .158]), ...[1, -1].flatMap(s => [elip([.058, 1.335, s * .066], [.036, .06, .074], [-.2, 1, 0]), elip([-.052, 1.25, s * .088], [.052, .135, .058], [0, 1, s * .22]),
    elip([-.052, .925, s * .068], [.072, .085, .074]), cone([-.02, 1.505, s * .03], [-.018, 1.436, s * .15], .038, .034), elip([-.052, 1.10, s * .038], [.04, .12, .036])]),
  elip([.002, 1.09, 0], [.092, .15, .124]), elip([-.008, .965, 0], [.1, .1, .146]), elip([.035, 1.10, 0], [.052, .13, .075]),
], .05);
const pescoco = cone([-.024, 1.44, 0], [.004, 1.57, 0], .056, .05);
const cabeca = juntar([elip([-.002, 1.672, 0], [.096, .095, .076]), elip([.036, 1.612, 0], [.056, .068, .052], [.25, 1, 0]), elip([.092, 1.632, 0], [.014, .026, .012], [-.25, 1, 0]), elip([.068, 1.585, 0], [.018, .016, .022])], .03);
const cabelo = juntar([elip([-.016, 1.684, 0], [.097, .096, .085]), elip([-.055, 1.645, 0], [.058, .075, .068]), elip([-.128, 1.70, 0], [.042, .042, .042])], .014);
const rosto = p => Math.max(cabelo(p), -((p[1] - 1.652) - (p[0] + .03) * .85) * .75, 1.585 - p[1]);
const orelhas = p => Math.min(elip([-.004, 1.64, .075], [.018, .029, .01], [-.15, 1, .1])(p), elip([-.004, 1.64, -.075], [.018, .029, .01], [-.15, 1, -.1])(p));
const { quadril: Q, joelho: K, tornozelo: T, ponta: P, ombro: O, cotovelo: C, punho: U } = J, dir = (a, b) => V.s(b, a);
const perna = juntar([cone(Q, K, .08, .05), elip(lado(Q, K, .44, [.026, 0, .004]), [.054, .18, .06], dir(Q, K)), elip(lado(Q, K, .5, [-.028, 0, -.004]), [.046, .16, .054], dir(Q, K)), elip(V.a(K, [.02, .002, 0]), [.034, .045, .039]), elip(lado(Q, K, .83, [.014, 0, -.022]), [.03, .055, .028], dir(Q, K)),
  cone(K, T, .045, .031), elip(lado(K, T, .30, [-.026, 0, 0]), [.04, .115, .046], dir(K, T)), elip(lado(K, T, .3, [.008, 0, .006]), [.034, .12, .036], dir(K, T)),
  cone([-.05, .037, .155], [.09, .03, .17], .033, .029), cone(T, [.085, .032, .168], .035, .026), cone([.085, .026, .17], [.152, .02, .18], .031, .019), cone([.08, .024, .152], [.145, .019, .158], .026, .019)], .028);
const braco = juntar([cone(O, C, .046, .035), elip(V.a(V.a(O, dB, .045), [0, .008, .006]), [.056, .08, .05], dB), elip(lado(O, C, .58, [.016, 0, 0]), [.031, .085, .034], dB), elip(lado(O, C, .52, [-.017, 0, 0]), [.032, .095, .035], dB), cone(C, U, .035, .023), elip(lado(C, U, .28, [.004, 0, .004]), [.038, .085, .034], dA),
  elip(V.a(U, dA, .05), [.04, .055, .018], dA), elip(V.a(V.a(U, dA, .118), [0, 0, -.006]), [.034, .055, .0135], V.a(dA, [0, 0, -.15])), cone(V.a(U, dA, .02), V.a(V.a(U, dA, .085), [.052, 0, -.008]), .016, .0105)], .022);
const mz = p => [p[0], p[1], Math.abs(p[2])];
const corpo = p => { const q = mz(p); let d = smin(tronco(p), pescoco(p), .045); d = smin(d, Math.min(smin(cabeca(p), orelhas(p), .01), rosto(p)), .03); d = smin(d, perna(q), .04); return smin(d, braco(q), .035); };
const grad = (f, p, e = .0012) => n([0, 1, 2].map(i => { const a = [...p], b = [...p]; a[i] += e; b[i] -= e; return f(a) - f(b); }));

// malha: redes de superfície, depois cada ponto é puxado para a forma exata
const H = +process.env.CEL || .0115, MIN = [-.2, -.02, -.62], DIM = [.42, 1.8, 1.24].map(v => Math.ceil(v / H) + 2), [NX, NY, NZ] = DIM, G = new Float32Array(NX * NY * NZ), id = (x, y, z) => x + NX * (y + NY * z);
for (let z = 0; z < NZ; z++) for (let y = 0; y < NY; y++) for (let x = 0; x < NX; x++) G[id(x, y, z)] = corpo([MIN[0] + x * H, MIN[1] + y * H, MIN[2] + z * H]);
const cel = new Int32Array(G.length).fill(-1), pos = [], tri = [];
for (let z = 0; z < NZ - 1; z++) for (let y = 0; y < NY - 1; y++) for (let x = 0; x < NX - 1; x++) {
  let s = [0, 0, 0], c = 0; const g = (a, b, d) => G[id(x + a, y + b, z + d)];
  for (const [a, b] of [[[0,0,0],[1,0,0]],[[0,1,0],[1,1,0]],[[0,0,1],[1,0,1]],[[0,1,1],[1,1,1]],[[0,0,0],[0,1,0]],[[1,0,0],[1,1,0]],[[0,0,1],[0,1,1]],[[1,0,1],[1,1,1]],[[0,0,0],[0,0,1]],[[1,0,0],[1,0,1]],[[0,1,0],[0,1,1]],[[1,1,0],[1,1,1]]]) { const u = g(...a), v = g(...b); if ((u < 0) !== (v < 0)) { const t = u / (u - v); s = s.map((w, i) => w + mix(a[i], b[i], t)); c++; } }
  if (!c) continue; let p = [x, y, z].map((v, i) => MIN[i] + (v + s[i] / c) * H); for (let k = 0; k < 3; k++) p = V.a(p, grad(corpo, p), -corpo(p) * .9); cel[id(x, y, z)] = pos.length; pos.push(p);
}
const face = (a, b, c, d, inv) => { const q = inv ? [a, d, c, b] : [a, b, c, d]; if (q.some(v => v < 0)) return; if (V.l(V.s(pos[q[0]], pos[q[2]])) < V.l(V.s(pos[q[1]], pos[q[3]]))) tri.push(q[0], q[1], q[2], q[0], q[2], q[3]); else tri.push(q[1], q[2], q[3], q[1], q[3], q[0]); };
for (let z = 1; z < NZ - 1; z++) for (let y = 1; y < NY - 1; y++) for (let x = 1; x < NX - 1; x++) { const a = G[id(x, y, z)] < 0;
  if (a !== G[id(x + 1, y, z)] < 0) face(cel[id(x, y - 1, z - 1)], cel[id(x, y, z - 1)], cel[id(x, y, z)], cel[id(x, y - 1, z)], !a);
  if (a !== G[id(x, y + 1, z)] < 0) face(cel[id(x - 1, y, z - 1)], cel[id(x - 1, y, z)], cel[id(x, y, z)], cel[id(x, y, z - 1)], !a);
  if (a !== G[id(x, y, z + 1)] < 0) face(cel[id(x - 1, y - 1, z)], cel[id(x, y - 1, z)], cel[id(x, y, z)], cel[id(x - 1, y, z)], !a); }

// ossos: 0 pelve 1 cintura 2 tórax 3 pescoço 4 cabeça; depois 11 por lado (direito 5.., esquerdo 16..)
// 0 quadril½ 1 coxa 2 joelho½ 3 canela 4 pé 5 ponta 6 ombro½ 7 braço 8 cotovelo½ 9 antebraço 10 mão
const eixo = (p, a, d) => V.d(V.s(p, a), n(d));
const REG = ['cabeca','pescoco','peito','abdomen','pelve','costas','lombar','ombro','braco','antebraco','mao','coxa','posterior','gluteo','joelho','canela','panturrilha','pe'];
const MUS = ['quadriceps','posterior','gluteo','panturrilha','abdomen','lombar','costas','ombro','peito','biceps','triceps','obliquo'];
const bola = (p, c, r, d) => passo(1.12, .62, (elip(c, r, d)(p) / Math.min(...r)) + 1);
const ossos = [], pesos = [], reg = [], mus = [];
for (const p of pos) {
  const q = mz(p), L = p[2] >= 0 ? 5 : 16, w = new Map(), soma = (o, v) => v > 0 && w.set(o, (w.get(o) || 0) + v);
  const dT = Math.min(tronco(p), pescoco(p), cabeca(p)), dP = perna(q), dBr = braco(q);
  const meia = (t, tot, pai, meio, filho) => { soma(pai, tot * Math.max(0, 1 - 2 * t)); soma(meio, tot * (1 - Math.abs(2 * t - 1))); return tot * Math.max(0, 2 * t - 1); };
  const dentroPerna = passo(-.07, .075, eixo(q, Q, dir(Q, K)) + .0) * passo(-.02, .03, q[2] + (q[1] < .86 ? .05 : 0)), ehBraco = passo(-.028, .028, dT - dBr) * passo(1.0, 1.0001, q[1] + 1);
  let tl = q[1] < 1.02 ? dentroPerna : 0; if (dBr < dT && dBr < dP) tl = 0;
  const ta = tl > .98 ? 0 : (dBr < dP ? ehBraco : 0);
  let resto = 1;
  if (ta > 0) { let b = meia(ta, 1, 99, L + 6, L + 7); resto = w.get(99) || 0; w.delete(99); const tc = passo(-.04, .04, eixo(q, C, V.a(dB, dA))); b = meia(tc, b, L + 7, L + 8, L + 9); const tp = passo(-.022, .022, eixo(q, U, dA)); soma(L + 9, b * (1 - tp)); soma(L + 10, b * tp); }
  else if (tl > 0) { let b = meia(tl, 1, 99, L, L + 1); resto = w.get(99) || 0; w.delete(99); const tk = passo(-.055, .055, K[1] - q[1]); b = meia(tk, b, L + 1, L + 2, L + 3); const tt = passo(-.03, .03, T[1] + .012 - q[1] + Math.max(0, q[0] - .02) * .9); soma(L + 3, b * (1 - tt)); b *= tt; const tn = passo(-.016, .016, q[0] - .085); soma(L + 4, b * (1 - tn)); soma(L + 5, b * tn); }
  if (resto > 0) { const a = passo(1.0, 1.13, p[1]), b = passo(1.13, 1.30, p[1]), c = passo(1.435, 1.505, p[1]) * (q[2] > .1 ? 0 : 1 - passo(.055, .1, q[2])), d = passo(1.54, 1.60, p[1] + p[0] * .5); soma(0, resto * (1 - a)); soma(1, resto * a * (1 - b)); soma(2, resto * a * b * (1 - c)); soma(3, resto * c * (1 - d)); soma(4, resto * c * d); }
  const o = [...w].sort((a, b) => b[1] - a[1]).slice(0, 4), t = o.reduce((s, x) => s + x[1], 0); let bs = o.map(x => Math.round(x[1] / t * 255)); bs[0] += 255 - bs.reduce((a, b) => a + b, 0); while (o.length < 4) { o.push([0, 0]); bs.push(0); }
  ossos.push(o.map(x => x[0])); pesos.push(bs);
  const frente = grad(corpo, p)[0] > 0 ? 1 : 0, armado = dBr < dT && dBr < dP, perninha = dP < dT - .0 || q[1] < .86; let r;
  if (armado || (ta > .5)) { const s = eixo(q, O, dB), e = eixo(q, C, dA); r = s < .09 ? 'ombro' : e < -.02 ? 'braco' : e < .235 ? 'antebraco' : 'mao'; }
  else if (p[1] > 1.555 - p[0] * .5 && q[2] < .1) r = 'cabeca'; else if (p[1] > 1.47 && q[2] < .075) r = 'pescoco'; else if (p[1] > 1.36 && q[2] > .13) r = 'ombro';
  else if (q[1] < .1 || (q[1] < .13 && q[0] > .03)) r = 'pe'; else if (q[1] < .425) r = p[0] > -.018 ? 'canela' : 'panturrilha'; else if (q[1] < .555) r = 'joelho';
  else if (q[1] < .84) r = p[0] > mix(.0, .005, 0) ? 'coxa' : 'posterior'; else if (q[1] < 1.02) r = p[0] < -.02 ? 'gluteo' : (q[1] < .88 && q[2] > .04 ? 'coxa' : 'pelve'); else if (p[1] < 1.19) r = p[0] < -.01 ? 'lombar' : 'abdomen'; else r = p[0] < -.01 ? 'costas' : 'peito';
  const par = !['cabeca','pescoco','peito','abdomen','pelve','costas','lombar'].includes(r); reg.push(REG.indexOf(r) + (par && p[2] < 0 ? 32 : 0));
  const coxa = passo(.545, .60, q[1]) * passo(.90, .82, q[1]) * (tl > .3 ? 1 : 0), tor = armado || ta > .5 ? 0 : 1;
  const m = { quadriceps: coxa * passo(-.012, .014, q[0]), posterior: coxa * passo(.004, -.018, q[0]), gluteo: tor * bola(q, [-.085, .915, .072], [.085, .095, .085]) * passo(-.01, -.04, q[0]), panturrilha: bola(q, lado(K, T, .28, [-.04, 0, 0]), [.045, .12, .055], dir(K, T)) * passo(-.005, -.022, q[0]),
    abdomen: tor * passo(.97, 1.01, q[1]) * passo(1.25, 1.2, q[1]) * passo(.035, .055, p[0]) * passo(.085, .06, q[2]), obliquo: tor * passo(.99, 1.04, q[1]) * passo(1.24, 1.18, q[1]) * passo(.055, .085, q[2]), lombar: tor * passo(.98, 1.02, q[1]) * passo(1.24, 1.17, q[1]) * passo(-.03, -.05, p[0]) * passo(.095, .06, q[2]),
    costas: tor * passo(1.17, 1.24, q[1]) * passo(1.47, 1.42, q[1]) * passo(-.02, -.05, p[0]), ombro: bola(q, V.a(O, dB, .04), [.07, .095, .065], dB), peito: tor * bola(q, [.075, 1.335, .07], [.06, .07, .09]) * passo(.02, .045, p[0]), biceps: (tor ? 0 : 1) * bola(q, lado(O, C, .62, [.025, 0, 0]), [.034, .085, .042], dB) * passo(-.005, .008, q[0] + .012), triceps: (tor ? 0 : 1) * bola(q, lado(O, C, .55, [-.03, 0, 0]), [.034, .095, .042], dB) * passo(-.008, -.022, q[0]) };
  mus.push(MUS.map(k => Math.round(lim(m[k]) * 255)));
}
// arquivo: 'CORP', nº pontos, nº índices, depois blocos
const N = pos.length, buf = Buffer.alloc(12 + N * (6 + 4 + 4 + 4 + 2 + 12) + tri.length * 2); let o = 0; buf.write('CORP'); buf.writeUInt32LE(N, 4); buf.writeUInt32LE(tri.length, 8); o = 12;
if (N > 65535) throw new Error('pontos demais');
pos.forEach(p => p.forEach(v => { buf.writeInt16LE(Math.round(v * 16000), o); o += 2; })); tri.forEach(t => { buf.writeUInt16LE(t, o); o += 2; });
pos.forEach(p => { grad(corpo, p, .003).forEach(v => buf.writeInt8(Math.round(v * 127), o++)); o++; }); ossos.forEach(b => b.forEach(v => buf.writeUInt8(v, o++))); pesos.forEach(b => b.forEach(v => buf.writeUInt8(Math.max(0, v), o++)));
reg.forEach(v => { buf.writeUInt8(v, o); o += 2; }); mus.forEach(b => b.forEach(v => buf.writeUInt8(v, o++)));
const S = new URL('../../sistema/public/3d/', import.meta.url).pathname; fs.writeFileSync(S + 'corpo.bin', buf.subarray(0, o));
fs.writeFileSync(new URL('./juntas.json', import.meta.url), JSON.stringify({ J, REG, MUS }, (k, v) => typeof v === 'number' ? +v.toFixed(4) : v)); console.log(N, 'pontos', tri.length / 3, 'faces', (o / 1024 | 0) + ' KB');
