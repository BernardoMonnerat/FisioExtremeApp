<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O que a dona muda sozinha: chave Pix, link do Google e textos das mensagens. */
class Ajuste extends Model
{
    protected $guarded = [];
    protected $primaryKey = 'chave'; protected $keyType = 'string';
    public $incrementing = false; public $timestamps = false;
    public static function ler(string $k, ?string $padrao = null): ?string { $v = self::where('chave', $k)->value('valor'); return filled($v) ? $v : $padrao; }
    public static function gravar(string $k, ?string $v): void { self::updateOrCreate(['chave' => $k], ['valor' => $v]); }
}
