<?php
namespace App\Regras;

use App\Models\{Agendamento, Avaliacao, Cliente, Interessado, Treino, User, Vaga};
use Illuminate\Support\Collection;

/** Visão da dona: agenda vazia, quem pode parar e o resultado do trabalho. Os pontos são uma conta simples e aparecem explicados. */
class Radar
{
    public static function ocupacao(): array
    {
        $prof = max(1, User::whereIn('papel', ['dona', 'profissional'])->where('ativo', true)->count()); $dias = []; $d = Horarios::diaPadrao();
        while (count($dias) < 5) { if (! $d->isWeekend()) $dias[] = $d->copy(); $d->addDay(); }
        $horas = collect(config('clinica.turnos'))->flatMap(fn ($t) => range($t[0], $t[1] - 1))->all();
        $ag = Agendamento::ativos()->whereBetween('inicio', [$dias[0]->copy()->startOfDay(), end($dias)->copy()->endOfDay()])->get(['inicio'])->countBy(fn ($a) => $a->inicio->format('Y-m-d H'));
        $ids = User::whereIn('papel', ['dona', 'profissional'])->where('ativo', true)->pluck('id'); $abre = array_map(fn ($d) => $ids->sum(fn ($i) => array_sum(array_map(fn ($t) => $t[1] - $t[0], Horarios::turnos($i, $d)))), $dias); $grade = []; $cheios = 0;
        foreach ($horas as $h) foreach ($dias as $d) { $n = min($prof, $ag[$d->format('Y-m-d').' '.sprintf('%02d', $h)] ?? 0); $grade[$h][] = $n; $cheios += $n; }
        $total = max(1, array_sum($abre));
        return ['dias' => $dias, 'grade' => $grade, 'prof' => $prof, 'pct' => min(100, (int) round(100 * $cheios / $total)), 'abre' => $abre, 'livres' => max(0, $total - $cheios), 'total' => $total];
    }

    public static function risco(): Collection
    {
        return Cliente::with(['user', 'profissional', 'plano'])->withMax('treinos', 'created_at')->withMax(['agendamentos as ultima' => fn ($q) => $q->where('estado', 'concluido')], 'inicio')
            ->withCount(['agendamentos as marcados' => fn ($q) => $q->futuros()->reorder(), 'agendamentos as faltas' => fn ($q) => $q->where('estado', 'faltou')->where('inicio', '>=', now()->subDays(30))])->get()
            ->map(function ($c) {
                $p = 0; $m = []; $soma = function (int $v, string $t) use (&$p, &$m) { $p += $v; $m[] = $t; };
                if (! $c->marcados) $soma(40, 'nada marcado');
                if ($c->ultima && ($d = (int) \Illuminate\Support\Carbon::parse($c->ultima)->diffInDays(now())) >= 14) $soma(25, "última sessão há {$d} dias");
                if ($c->faltas) $soma(15, $c->faltas === 1 ? 'faltou 1 vez no mês' : "faltou {$c->faltas} vezes no mês");
                if ($c->plano && ($d = (int) \Illuminate\Support\Carbon::parse(max($c->treinos_max_created_at ?? '', (string) $c->plano->created_at))->diffInDays(now())) >= 7) $soma(20, "sem treino em casa há {$d} dias");
                if ($c->sessoes_total && $c->saldo() <= 1) $soma(15, $c->saldo() ? 'última sessão do pacote' : 'pacote terminou');
                return (object) ['cliente' => $c, 'pontos' => min(100, $p), 'motivos' => $m, 'nivel' => $p >= 60 ? 'alto' : 'medio'];
            })->filter(fn ($x) => $x->pontos >= 30)->sortByDesc('pontos')->values();
    }

    public static function mensagem(Cliente $c): string
    {
        return "Oi, {$c->primeiro()}! Aqui é da ".config('clinica.nome').'. Senti sua falta por aqui. Como você está? Tenho horários esta semana, quer que eu separe um para você?';
    }

    public static function resultado(): array
    {
        $pares = Cliente::with(['dores' => fn ($q) => $q->where('created_at', '>=', now()->subDays(60))->orderBy('created_at')->orderBy('id')])->get()
            ->flatMap(fn ($c) => $c->dores->groupBy('regiao')->filter(fn ($g) => $g->count() > 1)->map(fn ($g) => [$g->first()->nota, $g->last()->nota])->values());
        return ['de' => $pares->isEmpty() ? null : round($pares->avg(0), 1), 'para' => $pares->isEmpty() ? null : round($pares->avg(1), 1), 'casos' => $pares->count(), 'melhoraram' => $pares->filter(fn ($p) => $p[1] < $p[0])->count(),
            'treinos' => Treino::where('created_at', '>=', now()->subDays(7))->count(), 'treinos_antes' => Treino::whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])->count(),
            'nota' => ($av = Avaliacao::where('created_at', '>=', now()->subDays(60))->get())->isEmpty() ? null : round($av->avg('nota'), 1), 'notas' => $av->count(), 'comentarios' => Avaliacao::with('cliente.user')->where('created_at', '>=', now()->subDays(60))->latest()->get()->filter(fn ($a) => filled($a->comentario) || $a->nota <= 6)->take(4),
            'interessados' => ($in = Interessado::where('created_at', '>=', now()->subDays(60))->get())->count(), 'viraram' => $in->where('etapa', 'agendado')->count(), 'canais' => $in->countBy('canal')->sortDesc(),
            'vagas' => Vaga::where('estado', 'preenchida')->where('updated_at', '>=', now()->subDays(30))->count()];
    }
}
