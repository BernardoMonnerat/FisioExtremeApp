<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Alerta extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['resolvido_em' => 'datetime', 'motivo' => 'encrypted', 'conduta' => 'encrypted'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
}
