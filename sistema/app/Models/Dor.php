<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Dor extends Model
{
    protected $guarded = ['id'];
    protected $table = 'dores';
    public function cliente() { return $this->belongsTo(Cliente::class); }
}
