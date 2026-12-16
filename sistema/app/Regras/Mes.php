<?php
namespace App\Regras;

use App\Models\{Agendamento, Avaliacao, Cliente, Interessado, Treino, Venda};
use Illuminate\Support\Carbon;

/** Fechamento do mês para a dona, ao lado do mês anterior. Mês em andamento compara com os mesmos dias do anterior. */
class Mes
{
    private static function contar(Carbon $de, Carbon $ate): array
    {
        $ag = Agendamento::whereBetween('inicio', [$de, $ate])->pluck('estado'); $feitos = $ag->filter(fn ($e) => $e === 'concluido')->count(); $faltas = $ag->filter(fn ($e) => $e === 'faltou')->count();
        return ['entrou' => (int) Venda::whereBetween('pago_em', [$de, $ate])->sum('centavos'), 'feitos' => $feitos, 'faltas' => $faltas, 'desmarcados' => $ag->filter(fn ($e) => $e === 'desmarcado')->count(), 'pct_faltas' => $feitos + $faltas ? (int) round(100 * $faltas / ($feitos + $faltas)) : 0,
            'novos' => Cliente::whereBetween('created_at', [$de, $ate])->count(), 'interessados' => Interessado::whereBetween('created_at', [$de, $ate])->count(), 'treinos' => Treino::whereBetween('created_at', [$de, $ate])->count(), 'nota' => ($n = Avaliacao::whereBetween('created_at', [$de, $ate])->avg('nota')) === null ? null : round($n, 1)];
    }

    public static function de(Carbon $mes): array
    {
        $ini = $mes->copy()->startOfMonth(); $atual = $ini->isSameMonth(now()); $fim = $atual ? now() : $ini->copy()->endOfMonth();
        $ai = $ini->copy()->subMonthNoOverflow(); $af = $atual ? $ai->copy()->setDay(min(now()->day, $ai->daysInMonth))->setTimeFrom(now()) : $ai->copy()->endOfMonth();
        $semanas = []; for ($d = $ini->copy(); $d->lte($ini->copy()->endOfMonth()); $d->addDays(7)) { $ate = $d->copy()->addDays(6)->endOfDay()->min($ini->copy()->endOfMonth()); $semanas[] = ['de' => $d->copy(), 'ate' => $ate, 'valor' => (int) Venda::whereBetween('pago_em', [$d->copy()->startOfDay(), $ate])->sum('centavos'), 'feitos' => Agendamento::where('estado', 'concluido')->whereBetween('inicio', [$d->copy()->startOfDay(), $ate])->count()]; }
        $servicos = Agendamento::with('servico')->where('estado', 'concluido')->whereBetween('inicio', [$ini, $fim])->get()->countBy(fn ($a) => $a->servico->nome)->sortDesc();
        $equipe = Agendamento::with('profissional')->where('estado', 'concluido')->whereBetween('inicio', [$ini, $fim])->get()->countBy(fn ($a) => $a->profissional->name)->sortDesc();
        return ['ini' => $ini, 'atual' => $atual, 'agora' => self::contar($ini, $fim), 'antes' => self::contar($ai, $af), 'mes_antes' => $ai, 'semanas' => $semanas, 'servicos' => $servicos, 'equipe' => $equipe, 'aberto' => (int) Venda::abertas()->sum('centavos')];
    }
}
