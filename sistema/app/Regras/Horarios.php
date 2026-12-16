<?php
namespace App\Regras;

use App\Models\{Agendamento, Bloqueio, Interessado, Pedido, Servico, User, Vaga};
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Horarios
{
    public static function ocupado(int $prof, CarbonInterface $ini, CarbonInterface $fim, ?int $ignorar = null): bool
    {
        return Agendamento::ativos()->where('profissional_id', $prof)->where('inicio', '<', $fim)->where('fim', '>', $ini)
            ->when($ignorar, fn ($q) => $q->where('id', '!=', $ignorar))->exists();
    }

    /** O cliente já tem outra coisa marcada nesse horário? */
    public static function clienteOcupado(int $cliente, CarbonInterface $ini, CarbonInterface $fim, ?int $ignorar = null): bool
    {
        return Agendamento::ativos()->where('cliente_id', $cliente)->where('inicio', '<', $fim)->where('fim', '>', $ini)
            ->when($ignorar, fn ($q) => $q->where('id', '!=', $ignorar))->exists();
    }

    /** Horas de atendimento da pessoa naquele dia: a grade dela ou, sem grade, a da clínica. @return array<array{0:int,1:int}> */
    public static function turnos(int $prof, CarbonInterface $dia): array
    {
        if ($dia->isWeekend() || Bloqueio::em($prof, $dia)) return [];
        $g = User::find($prof)?->grade;
        return $g === null ? config('clinica.turnos') : ($g[$dia->dayOfWeekIso] ?? []);
    }

    /** Horários livres na página pública, juntando a equipe: ['09:00' => id do profissional]. A recepção pode trocar quem atende. */
    public static function publicos(Servico $s, CarbonInterface $dia): array
    {
        $h = [];
        foreach (User::whereIn('papel', ['dona', 'profissional'])->where('ativo', true)->orderBy('id')->pluck('id') as $p)
            foreach (self::livres($p, $s, $dia) as $x) if ($x->gte(now()->addHours(config('clinica.agendar_antes_horas')))) $h[$x->format('H:i')] ??= $p;
        ksort($h);
        return $h;
    }

    /** Um interessado pediu esse horário pela página e ainda não teve resposta. */
    public static function reservado(int $prof, CarbonInterface $ini, CarbonInterface $fim, ?int $menos = null): ?Interessado
    {
        return Interessado::abertos()->where('profissional_id', $prof)->where('inicio', '<', $fim)->where('fim', '>', $ini)->when($menos, fn ($q) => $q->where('id', '!=', $menos))->first();
    }

    /** @return Carbon[] horários livres do dia, já sem vagas em oferta e pedidos pendentes */
    public static function livres(int $prof, Servico $s, CarbonInterface $dia): array
    {
        $base = Carbon::parse($dia->toDateString());
        $cruza = fn ($q) => $q->where('profissional_id', $prof)->whereDate('inicio', $base->toDateString())->get(['inicio', 'fim']);
        $cheios = $cruza(Agendamento::ativos())
            ->concat($cruza(Vaga::whereIn('estado', ['aberta', 'reservada'])))
            ->concat($cruza(Pedido::where('estado', 'pendente')))
            ->concat($cruza(Interessado::abertos()->whereNotNull('inicio')));
        $livres = [];
        foreach (self::turnos($prof, $dia) as [$de, $ate]) {
            for ($h = $base->copy()->setTime($de, 0); $h->copy()->addMinutes($s->minutos) <= $base->copy()->setTime($ate, 0); $h = $h->copy()->addMinutes(60)) {
                $fim = $h->copy()->addMinutes($s->minutos);
                if ($h->isFuture() && ! $cheios->contains(fn ($x) => $x->inicio < $fim && $x->fim > $h)) $livres[] = $h->copy();
            }
        }
        return $livres;
    }

    /** Depois do expediente e no fim de semana, o painel já abre no próximo dia de trabalho. */
    public static function diaPadrao(): Carbon
    {
        $turnos = config('clinica.turnos');
        $d = now()->startOfDay();
        if (now()->hour >= end($turnos)[1]) $d->addDay();
        while ($d->isWeekend()) $d->addDay();
        return $d;
    }
}
