<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlanoItem extends Model
{
    protected $guarded = ['id'];
    protected $table = 'plano_itens';
    public $timestamps = false;
    public function exercicio() { return $this->belongsTo(Exercicio::class); }
    public function medida(): string { return $this->series.($this->series === 1 ? ' série de ' : ' séries de ').($this->segundos ? $this->segundos.' s' : $this->repeticoes); }
}
