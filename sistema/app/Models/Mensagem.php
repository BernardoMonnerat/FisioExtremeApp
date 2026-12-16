<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Guarda que a mensagem saiu, para ninguém receber duas vezes. O texto não fica salvo. */
class Mensagem extends Model
{
    protected $table = 'mensagens';
    protected $guarded = ['id'];
}
