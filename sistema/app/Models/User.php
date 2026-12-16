<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'password', 'papel', 'telefone', 'registro', 'ativo', 'grade'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'ativo' => 'boolean', 'grade' => 'array'];

    public function cliente() { return $this->hasOne(Cliente::class); }
    public function equipe(): bool { return in_array($this->papel, ['profissional', 'recepcao', 'dona'], true); }
    /** Quem pode ver e escrever informação de saúde. */
    public function clinico(): bool { return in_array($this->papel, ['profissional', 'dona'], true); }
    /** Agenda de todos, dinheiro e contatos: dona e recepção. */
    public function balcao(): bool { return in_array($this->papel, ['recepcao', 'dona'], true); }
    public function primeiro(): string { return explode(' ', $this->name)[0]; }
}
