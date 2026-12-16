<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Evolucao extends Model
{
    protected $guarded = ['id'];
    protected $table = 'evolucoes';
    protected $casts = ['texto' => 'encrypted', 'orientacao' => 'encrypted'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function profissional() { return $this->belongsTo(User::class, "profissional_id"); }
}
