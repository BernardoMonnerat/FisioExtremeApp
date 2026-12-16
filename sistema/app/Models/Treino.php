<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Treino extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['interrompido' => 'boolean', 'leve' => 'boolean', 'duvida' => 'encrypted', 'duvida_vista_em' => 'datetime'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
}
