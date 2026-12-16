<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avaliacao extends Model
{
    protected $table = 'avaliacoes';
    protected $guarded = ['id'];
    protected $casts = ['comentario' => 'encrypted'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function agendamento() { return $this->belongsTo(Agendamento::class); }
}
