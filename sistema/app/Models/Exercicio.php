<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Exercicio extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['pausa' => 'boolean'];
    public const NIVEIS = [1 => 'Leve', 2 => 'Médio', 3 => 'Forte'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function scopeDisponiveisPara(Builder $q, Cliente $c): void { $q->where(fn ($w) => $w->whereNull('cliente_id')->orWhere('cliente_id', $c->id)); }

    /** Coloca (ou atualiza) na biblioteca os exercícios de config/exercicios.php. O que a clínica escolheu para a pausa não muda. */
    public static function importar(): void
    {
        foreach (config('exercicios') as $d => [$nome, $grupo, $nivel, $posicao, $seg, $pausa, $como, $cuidado]) {
            $x = self::firstOrNew(['desenho' => $d, 'cliente_id' => null]); if (! $x->exists) $x->pausa = $pausa;
            $x->fill(compact('nome', 'grupo', 'nivel', 'posicao', 'como', 'cuidado') + ['segundos' => $seg])->save();
        }
    }
}
