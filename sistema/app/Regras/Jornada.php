<?php
namespace App\Regras;

use App\Models\Cliente;
use Illuminate\Support\Collection;

/** O caminho do cliente até o objetivo, sempre com números que ele mesmo registrou. Quem encerra é o profissional. */
class Jornada
{
    public static function movimento(Cliente $c): ?string
    {
        $r = preg_replace('/_[de]$/', '', (string) $c->regiao);
        return collect(config('clinica.movimentos'))->search(fn ($m) => in_array($r, $m['regioes'], true)) ?: null;
    }

    public static function etapas(Cliente $c): Collection
    {
        $n = fn ($v) => max(0, min(100, (int) round($v)));
        $primeira = $c->agendamentos()->where('estado', 'concluido')->orderBy('inicio')->first();
        $e = [['icone' => 'clipboard-pen', 'titulo' => 'Primeira sessão', 'texto' => $primeira ? 'Feita em '.$primeira->inicio->translatedFormat('j \d\e F').'.' : 'Seu caminho começa na avaliação.', 'pct' => $primeira ? 100 : 0]];

        if ($c->regiao) {
            $dores = $c->dores()->where('regiao', $c->regiao)->orderBy('created_at')->orderBy('id')->pluck('nota'); $alvo = config('clinica.jornada_dor');
            [$de, $ate] = [$dores->first(), $dores->last()]; $nome = config('clinica.regioes.'.$c->regiao);
            $e[] = ['icone' => 'activity', 'titulo' => 'Aliviar a dor', 'texto' => $de === null ? "Marque a primeira nota: {$nome}." : ($ate <= $alvo ? "A dor está em {$ate}: {$nome}. Começou em {$de}." : "Está em {$ate}: {$nome}. A meta é {$alvo} ou menos."),
                'pct' => $de === null ? 0 : ($ate <= $alvo ? 100 : $n(100 * ($de - $ate) / max(1, $de - $alvo)))];
        }
        if ($c->plano) {
            $feitos = $c->treinos()->count(); $meta = config('clinica.jornada_treinos');
            $e[] = ['icone' => 'dumbbell', 'titulo' => 'Criar constância', 'texto' => $feitos >= $meta ? "{$feitos} treinos em casa. Meta cumprida." : "{$feitos} de {$meta} treinos em casa.", 'pct' => $n(100 * $feitos / $meta)];
        }
        if ($m = self::movimento($c)) {
            $x = config("clinica.movimentos.$m"); $u = $c->medidas()->where('movimento', $m)->latest()->latest('id')->first();
            $e[] = ['icone' => 'angulo', 'titulo' => 'Ganhar movimento', 'texto' => $u ? "{$x['nome']}: {$u->graus}° de {$x['meta']}°." : "{$x['nome']}: faça a primeira medida.", 'pct' => $u ? $n(100 * $u->graus / $x['meta']) : 0, 'link' => '/app/medir'];
        }
        if (! $c->plano && $c->sessoes_total) $e[] = ['icone' => 'calendar-days', 'titulo' => 'Completar as sessões', 'texto' => "{$c->sessoes_usadas} de {$c->sessoes_total} sessões.", 'pct' => $n(100 * $c->sessoes_usadas / $c->sessoes_total)];
        $e[] = ['icone' => 'flag', 'titulo' => $c->objetivo ? rtrim($c->objetivo, '.') : 'Seu objetivo', 'texto' => $c->objetivo_em ? 'Objetivo alcançado em '.$c->objetivo_em->translatedFormat('j \d\e F').'.' : 'O profissional confirma com você na clínica.', 'pct' => $c->objetivo_em ? 100 : 0, 'final' => true];

        $achou = false;
        return collect($e)->map(function ($x) use (&$achou) {
            $x['feito'] = $x['pct'] >= 100; $x['atual'] = ! $x['feito'] && ! $achou; if ($x['atual']) $achou = true;
            return (object) ($x + ['link' => null, 'final' => false]);
        });
    }

    public static function total(Collection $etapas): int { return (int) round($etapas->avg('pct')); }
}
