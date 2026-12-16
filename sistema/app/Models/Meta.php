<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Meta extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['texto' => 'encrypted', 'alcancada_em' => 'datetime'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function notas() { return $this->hasMany(MetaNota::class)->orderBy('created_at')->orderBy('id'); }
    public function nota(): int { return (int) ($this->notas->last()?->nota ?? 0); }
    /** A pergunta volta uma vez por semana. */
    public function perguntar(): bool { return ! $this->alcancada_em && (! ($u = $this->notas->last()) || $u->created_at->lt(now()->subDays(6)->startOfDay())); }
}
