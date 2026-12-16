<?php
namespace App\Regras;

use App\Models\{Alerta, Cliente};

/** Registra a dor e avisa a equipe quando ela está alta ou subiu. Não diagnostica nem altera o treino. */
class SinalDoCorpo
{
    public static function registrar(Cliente $c, string $regiao, int $nota, string $momento = 'avulso'): ?Alerta
    {
        $anterior = $c->dores()->where('regiao', $regiao)->where('created_at', '>=', now()->subDays(14))->latest()->latest('id')->first();
        $c->dores()->create(compact('regiao', 'nota', 'momento'));

        $subiu = $anterior && $nota - $anterior->nota >= config('clinica.dor_subiu');
        if ($nota < config('clinica.dor_alta') && ! $subiu) return null;

        $quando = ['antes' => ' antes do exercício', 'durante' => ' durante o exercício', 'depois' => ' depois do exercício'][$momento] ?? '';
        $motivo = "Dor {$nota} de 10: ".config("clinica.regioes.$regiao").$quando.'.'
            .($anterior && $anterior->nota !== $nota ? " A nota anterior era {$anterior->nota}." : '');

        // Um aviso aberto por região: o novo relato atualiza o mesmo aviso em vez de empilhar.
        $aberto = $c->alertas()->whereNull('resolvido_em')->where('regiao', $regiao)->first() ?? new Alerta(['cliente_id' => $c->id, 'regiao' => $regiao]);
        $aberto->fill(compact('nota', 'motivo'))->save();
        $aberto->touch();
        return $aberto;
    }
}
