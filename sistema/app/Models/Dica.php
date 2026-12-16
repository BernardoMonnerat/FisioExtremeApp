<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Dica extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['aprovada_em' => 'datetime'];
    public function scopeAprovadas(Builder $q): void { $q->whereNotNull('aprovada_em'); }
    /** A mesma dica o dia todo; muda no dia seguinte. */
    public static function doDia(): ?self { $n = self::aprovadas()->count(); return $n ? self::aprovadas()->orderBy('id')->skip((int) now()->format('z') % $n)->first() : null; }
}
