<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Venda extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['vence_em' => 'date', 'pago_em' => 'datetime'];
    public const FORMAS = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function scopeAbertas(Builder $q): void { $q->whereNull('pago_em'); }
    public static function reais(int $centavos): string { return 'R$ '.number_format($centavos / 100, 2, ',', '.'); }
    public function valor(): string { return self::reais($this->centavos); }
    public function vencida(): bool { return ! $this->pago_em && $this->vence_em->lt(today()); }
}
