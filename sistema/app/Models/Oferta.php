<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Oferta extends Model
{
    protected $guarded = ['id'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function vaga() { return $this->belongsTo(Vaga::class); }
}
