<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Acesso extends Model
{
    protected $guarded = ['id'];
    public $timestamps = false;
    protected $casts = ['created_at' => 'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public static function anotar(int $user, int $cliente, string $acao): void { self::create(['user_id' => $user, 'cliente_id' => $cliente, 'acao' => $acao, 'created_at' => now()]); }
}
