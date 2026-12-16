<?php
namespace App\Regras;

use App\Models\{Agendamento, Ajuste, Avaliacao, Cliente, Mensagem, Venda};
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Quem precisa receber uma mensagem agora, com o texto pronto. Cada uma sai uma vez só. */
class Mensagens
{
    public static function texto(string $tipo, array $dados): string
    {
        return strtr(Ajuste::ler("msg_$tipo", config("mensagens.$tipo.texto")), collect($dados + ['clinica' => config('clinica.nome')])->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => $v])->all());
    }

    private static function dia(CarbonInterface $d): string { return $d->isToday() ? 'hoje' : ($d->isTomorrow() ? 'amanhã' : $d->translatedFormat('l, d/m')); }

    public static function fila(): Collection
    {
        $f = collect();
        $por = function (string $tipo, Cliente $c, string $chave, string $motivo, array $dados = []) use ($f) { $f->push((object) ['tipo' => $tipo, 'cliente' => $c, 'chave' => "$tipo-$chave", 'motivo' => $motivo, 'texto' => self::texto($tipo, ['nome' => $c->primeiro()] + $dados)]); };

        // Véspera: os horários do próximo dia de trabalho que ainda faltam confirmar.
        $ate = now()->startOfDay()->addDay(); while ($ate->isWeekend()) $ate->addDay();
        foreach (Agendamento::with(['cliente.user', 'servico'])->where('estado', 'marcado')->whereBetween('inicio', [now(), $ate->copy()->endOfDay()])->orderBy('inicio')->get() as $a)
            $por('lembrete', $a->cliente, $a->id.'-'.$a->inicio->format('mdH'), ucfirst(self::dia($a->inicio)).' às '.$a->inicio->format('H:i'), ['dia' => self::dia($a->inicio), 'hora' => $a->inicio->format('H:i')]);

        foreach (Venda::with('cliente.user')->abertas()->whereDate('vence_em', '<', today())->orderBy('vence_em')->get() as $v)
            $por('pagamento', $v->cliente, $v->id.'-'.(int) ceil(max(1, $v->vence_em->diffInDays(today())) / 7), $v->valor().', venceu em '.$v->vence_em->format('d/m'), ['valor' => $v->valor(), 'dia' => $v->vence_em->format('d/m')]);

        $cs = Cliente::with('user')->withMax(['agendamentos as ultima' => fn ($q) => $q->where('estado', 'concluido')], 'inicio')->withMax(['agendamentos as falta' => fn ($q) => $q->where('estado', 'faltou')], 'inicio')
            ->withCount(['agendamentos as marcados' => fn ($q) => $q->futuros()->reorder(), 'agendamentos as feitas' => fn ($q) => $q->where('estado', 'concluido')])->get();
        $opinou = Avaliacao::pluck('agendamento_id');
        foreach ($cs as $c) {
            $ult = $c->ultima ? Carbon::parse($c->ultima) : null; $falta = $c->falta ? Carbon::parse($c->falta) : null;
            if ($falta?->gte(now()->subDays(7)) && ! $c->marcados) $por('faltou', $c, $c->id.'-'.$falta->format('ymd'), 'Faltou em '.$falta->format('d/m').' e não tem nada marcado');
            elseif ($ult && ! $c->marcados && ($d = (int) $ult->diffInDays(now())) >= config('clinica.dias_sumido')) $por('retorno', $c, $c->id.'-'.$ult->format('ymd'), "Última sessão há {$d} dias");
            if ($c->sessoes_total && $c->saldo() <= 1 && ($c->marcados || $ult?->gte(now()->subDays(config('clinica.dias_sumido'))))) $por('pacote', $c, $c->id.'-'.$c->sessoes_total.'-'.$c->saldo(), $c->saldo() ? 'Resta 1 sessão' : 'As sessões terminaram');
            if ((int) $c->feitas === 1 && $ult?->between(now()->subDays(3), now()->subHours(18))) $por('comecou', $c, (string) $c->id, 'Primeira sessão em '.$ult->format('d/m'));
            elseif ($ult?->between(now()->subDays(3), now()) && ($a = $c->agendamentos()->where('estado', 'concluido')->latest('inicio')->first()) && ! $opinou->contains($a->id)
                && ! Avaliacao::where('cliente_id', $c->id)->where('created_at', '>=', now()->subDays(30))->exists()) $por('pesquisa', $c, $c->id.'-'.now()->format('ym'), 'Sessão em '.$ult->format('d/m'));
            if ($c->nascimento?->format('m-d') === today()->format('m-d')) $por('aniversario', $c, $c->id.'-'.today()->year, 'Faz '.$c->nascimento->age.' anos hoje');
        }
        $foram = Mensagem::whereIn('chave', $f->pluck('chave'))->pluck('chave')->flip();
        return $f->reject(fn ($m) => $foram->has($m->chave))->groupBy('tipo')->sortBy(fn ($g, $t) => array_search($t, array_keys(config('mensagens')), true));
    }
}
