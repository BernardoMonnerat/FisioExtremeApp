<?php
namespace App\Regras;

use App\Models\{Agendamento, Cliente, Espera, Oferta, Vaga};
use Illuminate\Support\Facades\DB;

/** Desmarcou → a vaga é oferecida à lista de espera → quem aceitar primeiro reserva → a equipe confirma. */
class Encaixe
{
    public static function desmarcar(Agendamento $a): ?Vaga
    {
        return DB::transaction(function () use ($a) {
            $a = Agendamento::lockForUpdate()->findOrFail($a->id);
            if (! in_array($a->estado, ['marcado', 'confirmado', 'a_caminho', 'atrasado'], true)) return null;
            $a->update(['estado' => 'desmarcado']);
            if ($a->inicio->isPast()) return null;
            $vaga = Vaga::create(['agendamento_id' => $a->id, 'profissional_id' => $a->profissional_id, 'servico_id' => $a->servico_id, 'inicio' => $a->inicio, 'fim' => $a->fim]);
            self::oferecer($vaga, $a->cliente_id);
            return $vaga;
        });
    }

    /** Oferece a quem espera pelo serviço nesse período, por ordem de chegada. */
    public static function oferecer(Vaga $v, ?int $menos = null): int
    {
        $menos ??= $v->agendamento_id ? Agendamento::find($v->agendamento_id)?->cliente_id : null;
        $periodo = $v->inicio->hour < 12 ? 'manha' : 'tarde';
        $jaForam = $v->ofertas()->pluck('cliente_id');
        $fila = Espera::where('ativa', true)->where('servico_id', $v->servico_id)->whereIn('periodo', ['qualquer', $periodo])
            ->where('cliente_id', '!=', $menos ?? 0)->whereNotIn('cliente_id', $jaForam)->orderBy('id')->get()->unique('cliente_id')
            ->reject(fn ($e) => Horarios::clienteOcupado($e->cliente_id, $v->inicio, $v->fim))
            ->take(config('clinica.ofertas_por_vaga'));
        foreach ($fila as $e) $v->ofertas()->create(['cliente_id' => $e->cliente_id]);
        return $fila->count();
    }

    public static function aceitar(Oferta $o): bool
    {
        return DB::transaction(function () use ($o) {
            $v = Vaga::lockForUpdate()->findOrFail($o->vaga_id);
            $o->refresh();
            if ($v->estado !== 'aberta' || $o->estado !== 'oferecida' || $v->inicio->isPast()
                || Horarios::clienteOcupado($o->cliente_id, $v->inicio, $v->fim)) return false;
            $v->update(['estado' => 'reservada', 'cliente_id' => $o->cliente_id]);
            $o->update(['estado' => 'aceita']);
            $v->ofertas()->where('id', '!=', $o->id)->where('estado', 'oferecida')->update(['estado' => 'encerrada']);
            return true;
        });
    }

    public static function confirmar(Vaga $v): ?Agendamento
    {
        return DB::transaction(function () use ($v) {
            $v = Vaga::lockForUpdate()->findOrFail($v->id);
            if ($v->estado !== 'reservada' || Horarios::ocupado($v->profissional_id, $v->inicio, $v->fim)
                || Horarios::clienteOcupado($v->cliente_id, $v->inicio, $v->fim)) return null;
            $v->update(['estado' => 'preenchida']);
            $v->ofertas()->where('cliente_id', $v->cliente_id)->update(['estado' => 'confirmada']);
            Espera::where('cliente_id', $v->cliente_id)->where('servico_id', $v->servico_id)->update(['ativa' => false]);
            return Agendamento::create(['cliente_id' => $v->cliente_id, 'profissional_id' => $v->profissional_id, 'servico_id' => $v->servico_id, 'inicio' => $v->inicio, 'fim' => $v->fim, 'estado' => 'confirmado']);
        });
    }

    /** A equipe não confirmou: a vaga volta a abrir para o resto da fila. */
    public static function liberar(Vaga $v): void
    {
        DB::transaction(function () use ($v) {
            $v = Vaga::lockForUpdate()->findOrFail($v->id);
            if ($v->estado !== 'reservada') return;
            $v->ofertas()->where('cliente_id', $v->cliente_id)->update(['estado' => 'recusada']);
            $v->ofertas()->where('estado', 'encerrada')->update(['estado' => 'oferecida']);
            $v->update(['estado' => 'aberta', 'cliente_id' => null]);
            self::oferecer($v);
        });
    }
}
