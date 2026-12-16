<?php
namespace App\Regras;

use App\Models\{Alerta, Cliente, DuvidaVideo, User};
use Illuminate\Support\Collection;

/** Quem precisa de um olhar hoje, sempre com o motivo. */
class Atencao
{
    public static function lista(User $u): Collection
    {
        $ids = Cliente::visiveis($u)->pluck('id');
        $dor = Alerta::with('cliente.user')->whereNull('resolvido_em')->whereIn('cliente_id', $ids)->latest('updated_at')->get()
            ->map(fn ($a) => (object) ['tipo' => 'dor', 'cliente' => $a->cliente, 'motivo' => $a->motivo, 'quando' => $a->updated_at, 'alerta' => $a]);

        $outros = Cliente::with(['user', 'plano'])->whereIn('id', $ids)
            ->withMax('treinos', 'created_at')
            ->withMax(['agendamentos as ultima_vinda' => fn ($q) => $q->where('estado', 'concluido')], 'inicio')
            ->withCount(['agendamentos as marcados' => fn ($q) => $q->futuros()])->get()
            ->flatMap(function ($c) {
                $r = [];
                if ($c->plano) {
                    $ref = max($c->treinos_max_created_at ?? '', (string) $c->plano->created_at);
                    $dias = (int) \Illuminate\Support\Carbon::parse($ref)->diffInDays(now());
                    if ($dias >= config('clinica.dias_sem_treino')) $r[] = (object) ['tipo' => 'treino', 'cliente' => $c, 'motivo' => "Sem registrar exercícios em casa há {$dias} dias.", 'alerta' => null];
                }
                if ($c->ultima_vinda && ! $c->marcados) {
                    $dias = (int) \Illuminate\Support\Carbon::parse($c->ultima_vinda)->diffInDays(now());
                    if ($dias >= config('clinica.dias_sumido')) $r[] = (object) ['tipo' => 'sumiu', 'cliente' => $c, 'motivo' => "Última sessão há {$dias} dias e nada marcado.", 'alerta' => null];
                }
                return $r;
            });
        $videos = DuvidaVideo::with(['cliente.user', 'exercicio'])->whereNull('respondido_em')->whereIn('cliente_id', $ids)->oldest()->get()
            ->map(fn ($v) => (object) ['tipo' => 'video', 'cliente' => $v->cliente, 'motivo' => "Mandou um vídeo para você conferir: {$v->exercicio->nome}.", 'alerta' => null]);
        return $dor->concat($videos)->concat($outros)->values();
    }
}
