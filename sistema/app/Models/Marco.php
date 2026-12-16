<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Marco extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['texto' => 'encrypted', 'marcante' => 'boolean'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function area(): array { return config("novidades.areas.{$this->area}"); }
}
