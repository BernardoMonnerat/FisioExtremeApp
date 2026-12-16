<?php
namespace App\Regras;

use App\Models\Cliente;
use Illuminate\Support\Carbon;

/** O mês da pessoa em números que ela mesma registrou. Só conta o que melhorou; o resto fica com o profissional. */
class Retrospectiva
{
    public static function de(Cliente $c, Carbon $mes): array
    {
        $entre = [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()];
        $t = $c->treinos()->whereBetween('created_at', $entre)->orderBy('created_at')->get(); $dias = $t->groupBy(fn ($x) => $x->created_at->toDateString());
        $semana = $dias->keys()->groupBy(fn ($d) => Carbon::parse($d)->startOfWeek(Carbon::MONDAY)->toDateString())->map->count()->sortDesc();
        $dor = null; $d = $c->dores()->whereBetween('created_at', $entre)->orderBy('created_at')->orderBy('id')->get()->groupBy('regiao')->filter(fn ($g) => $g->count() > 1)
            ->map(fn ($g, $r) => ['regiao' => config("clinica.regioes.$r"), 'de' => $g->first()->nota, 'para' => $g->last()->nota])->sortByDesc(fn ($x) => $x['de'] - $x['para'])->first();
        if ($d && $d['para'] < $d['de']) $dor = $d;
        $mov = $c->medidas()->whereBetween('created_at', $entre)->orderBy('created_at')->orderBy('id')->get()->groupBy(fn ($m) => $m->movimento.$m->lado)
            ->map(fn ($g) => ['nome' => config("clinica.movimentos.{$g[0]->movimento}.nome"), 'ganho' => $g->last()->graus - $g->first()->graus, 'agora' => $g->last()->graus])->sortByDesc('ganho')->first();
        $marcos = $c->marcos()->whereBetween('created_at', $entre)->latest()->get();
        return ['treinos' => $t->count(), 'dias' => $dias->count(), 'minutos' => (int) round($t->sum('segundos') / 60), 'camera' => (int) $t->sum('camera'), 'calendario' => $dias->keys()->map(fn ($d) => (int) substr($d, 8))->all(),
            'semana' => $semana->isEmpty() ? null : ['de' => Carbon::parse($semana->keys()->first()), 'dias' => $semana->first()], 'dor' => $dor, 'movimento' => $mov && $mov['ganho'] > 0 ? $mov : null,
            'marcos' => $marcos->sortByDesc('marcante')->take(4)->values(), 'melhoras' => $marcos->count(), 'medalhas' => $c->medalhas()->whereBetween('created_at', $entre)->pluck('chave')->all(),
            'sessoes' => $c->agendamentos()->where('estado', 'concluido')->whereBetween('inicio', $entre)->count()];
    }

    /** Há o que contar? Evita abrir uma retrospectiva vazia. */
    public static function vale(Cliente $c, Carbon $mes): bool { return $c->treinos()->whereBetween('created_at', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])->count() >= 3; }
}
