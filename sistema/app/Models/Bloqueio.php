<?php
namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Bloqueio extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['de' => 'date', 'ate' => 'date'];
    public function profissional() { return $this->belongsTo(User::class, 'profissional_id'); }
    public static function em(int $prof, CarbonInterface $dia): ?self
    {
        return self::whereDate('de', '<=', $dia->toDateString())->whereDate('ate', '>=', $dia->toDateString())->where(fn ($q) => $q->whereNull('profissional_id')->orWhere('profissional_id', $prof))->first();
    }
}
