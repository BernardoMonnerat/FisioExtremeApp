<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Documento extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['nome' => 'encrypted'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
}
