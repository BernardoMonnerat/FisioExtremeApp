<?php
namespace App\Regras;

use App\Models\Cliente;

/** O que o profissional precisa saber antes de chamar o cliente. Só junta o que foi registrado; não interpreta nem recomenda. */
class Resumo
{
    /** @return array<array{tom:string,texto:string}> tom: ruim, bom, neutro, fala */
    public static function de(Cliente $c): array
    {
        $r = [];
        foreach ($c->alertas()->whereNull('resolvido_em')->latest('updated_at')->take(2)->get() as $a) $r[] = ['tom' => 'ruim', 'texto' => $a->motivo];
        if ($c->restricoes) $r[] = ['tom' => 'ruim', 'texto' => $c->restricoes];

        if ($c->regiao) {
            $d = $c->dores()->where('regiao', $c->regiao)->where('created_at', '>=', now()->subDays(30))->orderBy('created_at')->orderBy('id')->get(['nota', 'created_at']);
            if ($d->count() > 1) {
                [$a, $b] = [$d->first(), $d->last()]; $dias = max(1, (int) $a->created_at->diffInDays($b->created_at)); $n = ucfirst(config('clinica.regioes.'.$c->regiao));
                $r[] = ['tom' => $b->nota < $a->nota ? 'bom' : ($b->nota > $a->nota ? 'ruim' : 'neutro'), 'texto' => $a->nota === $b->nota ? "{$n}: dor parada em {$b->nota}." : "{$n}: dor de {$a->nota} para {$b->nota} em {$dias} ".($dias === 1 ? 'dia.' : 'dias.')];
            }
        }
        if ($c->plano) {
            $t = $c->treinos()->where('created_at', '>=', now()->subDays(13)->startOfDay())->get();
            $dias = $t->groupBy(fn ($x) => $x->created_at->toDateString())->count(); $extra = [];
            if ($p = $t->where('interrompido', true)->count()) $extra[] = $p === 1 ? '1 ficou incompleto' : "{$p} ficaram incompletos";
            if ($l = $t->where('leve', true)->count()) $extra[] = $l === 1 ? '1 na versão leve' : "{$l} na versão leve";
            if ($k = $t->sum('camera')) $extra[] = $k === 1 ? '1 repetição contada pela câmera' : "{$k} repetições contadas pela câmera";
            $r[] = ['tom' => $dias >= 6 ? 'bom' : ($dias ? 'neutro' : 'ruim'), 'texto' => ($dias ? "Treinou em {$dias} dos últimos 14 dias" : 'Não treinou nos últimos 14 dias').($extra ? ' ('.implode(', ', $extra).').' : '.')];
        }
        $e = $c->treinos()->whereNotNull('esforco')->latest()->latest('id')->take(3)->pluck('esforco');
        if ($e->isNotEmpty()) $r[] = ['tom' => $e->first() === 'dificil' ? 'ruim' : 'neutro', 'texto' => 'Esforço nos últimos treinos: '.$e->map(fn ($x) => mb_strtolower(config("novidades.esforco.$x")))->join(', ').'.'];
        if ($m = $c->marcos()->latest()->latest('id')->first()) $r[] = ['tom' => 'bom', 'texto' => ($m->marcante ? 'Marco: ' : 'Percebeu: ').rtrim($m->texto, '.').' ('.$m->created_at->format('d/m').').'];
        foreach ($c->medidas()->where('created_at', '>=', now()->subDays(60))->orderBy('created_at')->orderBy('id')->get()->groupBy(fn ($m) => $m->movimento.$m->lado)->take(2) as $g) {
            $x = config('clinica.movimentos.'.$g[0]->movimento); $de = $g->first()->graus; $ate = $g->last()->graus;
            $r[] = ['tom' => $ate > $de ? 'bom' : 'neutro', 'texto' => $x['nome'].': '.($g->count() > 1 ? "de {$de}° para {$ate}°." : "{$ate}°.").' Medido em casa.'];
        }
        if ($q = $c->treinos()->whereNotNull('duvida')->whereNull('duvida_vista_em')->latest()->first()) $r[] = ['tom' => 'fala', 'texto' => $q->duvida];
        return $r;
    }
}
