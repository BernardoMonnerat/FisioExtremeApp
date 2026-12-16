<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Plano extends Model
{
    /** Tempo aproximado do treino: 4 s por repetição, mais os descansos. */
    public function minutos(): int { return max(1, (int) round($this->itens->sum(fn ($i) => $i->series * (($i->segundos ?: $i->repeticoes * 4) + $i->descanso)) / 60)); }
    protected $guarded = ['id'];
    protected $casts = ['ativo' => 'boolean', 'orientacoes' => 'encrypted'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function profissional() { return $this->belongsTo(User::class, "profissional_id"); }
    public function itens() { return $this->hasMany(PlanoItem::class)->orderBy('ordem'); }
}
