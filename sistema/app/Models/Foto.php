<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O arquivo fica cifrado no disco; só MidiaController abre. */
class Foto extends Model
{
    protected $guarded = ['id'];
    public const ANGULOS = ['frente' => 'De frente', 'costas' => 'De costas', 'lado_d' => 'Lado direito', 'lado_e' => 'Lado esquerdo'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
}
