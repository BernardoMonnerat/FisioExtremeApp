<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $guarded = ['id'];
    protected $casts = ["inicio" => "datetime", "fim" => "datetime"];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function profissional() { return $this->belongsTo(User::class, "profissional_id"); }
    public function servico() { return $this->belongsTo(Servico::class); }
    public function agendamento() { return $this->belongsTo(Agendamento::class); }
}
