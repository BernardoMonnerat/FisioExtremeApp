<?php
namespace App\Regras;

use App\Models\{Ajuste, Cliente};
use Illuminate\Support\Carbon;

/** Medalhas e desafio do mês, contados com o que a pessoa já registrou. Descansar não tira nada: a conta é por semana. */
class Medalhas
{
    /** @return array<string, array{0:int,1:int}> chave => [quanto já fez, quanto precisa] */
    public static function contas(Cliente $c): array
    {
        $t = $c->treinos()->where('interrompido', false)->orderBy('created_at')->get(['created_at', 'camera', 'segundos']);
        $semanas = $t->groupBy(fn ($x) => $x->created_at->copy()->startOfWeek(Carbon::MONDAY)->toDateString());
        $dias = $semanas->map(fn ($g) => $g->map(fn ($x) => $x->created_at->toDateString())->unique()->count());
        $seguidas = $melhor = 0; $ant = null;
        foreach ($semanas->keys() as $s) { $seguidas = $ant && Carbon::parse($ant)->addWeek()->toDateString() === $s ? $seguidas + 1 : 1; $melhor = max($melhor, $seguidas); $ant = $s; }
        $graus = $c->medidas()->orderBy('created_at')->orderBy('id')->get()->groupBy(fn ($m) => $m->movimento.$m->lado)->map(fn ($g) => $g->max('graus') - $g->first()->graus)->max() ?? 0;
        $n = $t->count(); $meta = self::meta();
        return ['primeiro' => [$n, 1], 'treinos10' => [$n, 10], 'treinos25' => [$n, 25], 'treinos50' => [$n, 50], 'semana3' => [(int) $dias->max(), 3], 'semanas4' => [$melhor, 4],
            'desafio' => [(int) $t->groupBy(fn ($x) => $x->created_at->format('Y-m'))->map(fn ($g) => $g->map(fn ($x) => $x->created_at->toDateString())->unique()->count())->max(), $meta],
            'hora' => [intdiv((int) $t->sum('segundos'), 60), 60], 'medida' => [$c->medidas()->count(), 1], 'graus10' => [max(0, $graus), 10], 'camera' => [(int) $t->sum('camera'), 50],
            'marco' => [$c->marcos()->where('marcante', true)->count(), 1], 'meta' => [$c->metas()->whereNotNull('alcancada_em')->count(), 1], 'pausa' => [$c->pausas()->count(), 5]];
    }

    /** Entrega as que faltavam. @return array<array{chave:string,nome:string,icone:string}> só as novas */
    public static function conferir(Cliente $c): array
    {
        $tem = $c->medalhas()->pluck('chave')->all(); $novas = [];
        foreach (self::contas($c) as $k => [$n, $de]) if ($n >= $de && ! in_array($k, $tem, true) && $c->medalhas()->firstOrCreate(['chave' => $k])->wasRecentlyCreated) $novas[] = ['chave' => $k, 'nome' => config("novidades.medalhas.$k.0"), 'icone' => config("novidades.medalhas.$k.2")];
        return $novas;
    }

    public static function meta(): int { return (int) Ajuste::ler('desafio_dias', (string) config('novidades.desafio_dias')); }

    /** @return array{feitos:int,meta:int,faltam:int,resta:int} dias treinados no mês e dias que ainda restam nele */
    public static function desafio(Cliente $c): array
    {
        $f = $c->treinos()->where('interrompido', false)->where('created_at', '>=', now()->startOfMonth())->get(['created_at'])->map(fn ($t) => $t->created_at->toDateString())->unique()->count();
        return ['feitos' => $f, 'meta' => $m = self::meta(), 'faltam' => max(0, $m - $f), 'resta' => now()->daysInMonth - now()->day];
    }
}
