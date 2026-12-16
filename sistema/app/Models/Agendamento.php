<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Agendamento extends Model
{
    protected $guarded = ['id'];
    protected $casts = ["inicio" => "datetime", "fim" => "datetime", "chamado_em" => "datetime"];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function profissional() { return $this->belongsTo(User::class, "profissional_id"); }
    public function servico() { return $this->belongsTo(Servico::class); }
    public const ATIVOS = ['marcado', 'confirmado', 'a_caminho', 'atrasado', 'chegou', 'concluido'];
    public const ROTULOS = ['marcado' => 'Falta confirmar', 'confirmado' => 'Confirmado', 'a_caminho' => 'A caminho', 'atrasado' => 'Vai atrasar', 'chegou' => 'Na recepção', 'concluido' => 'Atendido', 'faltou' => 'Faltou', 'desmarcado' => 'Desmarcado'];
    public function rotulo(): string { return $this->estado === 'chegou' && $this->chamado_em ? 'Em atendimento' : (self::ROTULOS[$this->estado] ?? $this->estado); }
    public function scopeAtivos(Builder $q): void { $q->whereIn('estado', self::ATIVOS); }
    public function scopeFuturos(Builder $q): void { $q->ativos()->where('estado', '!=', 'concluido')->where('fim', '>', now())->orderBy('inicio'); }
}
