<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['nascimento' => 'date', 'consentiu_em' => 'datetime', 'objetivo_em' => 'datetime', 'fotos_em' => 'datetime', 'objetivo' => 'encrypted', 'queixa' => 'encrypted', 'restricoes' => 'encrypted'];
    public function profissional() { return $this->belongsTo(User::class, "profissional_id"); }
    public function servico() { return $this->belongsTo(Servico::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function agendamentos() { return $this->hasMany(Agendamento::class); }
    public function planos() { return $this->hasMany(Plano::class); }
    public function plano() { return $this->hasOne(Plano::class)->where('ativo', true)->latestOfMany(); }
    public function treinos() { return $this->hasMany(Treino::class); }
    public function medidas() { return $this->hasMany(Medida::class); }
    public function dores() { return $this->hasMany(Dor::class); }
    public function alertas() { return $this->hasMany(Alerta::class); }
    public function evolucoes() { return $this->hasMany(Evolucao::class); }
    public function documentos() { return $this->hasMany(Documento::class); }
    public function vendas() { return $this->hasMany(Venda::class); }
    public function fotos() { return $this->hasMany(Foto::class); }
    public function marcos() { return $this->hasMany(Marco::class); }
    public function metas() { return $this->hasMany(Meta::class); }
    public function medalhas() { return $this->hasMany(Medalha::class); }
    public function pausas() { return $this->hasMany(Pausa::class); }
    public function videos() { return $this->hasMany(DuvidaVideo::class); }
    /** Cria o acesso ao app e a ficha. @return array{0: self, 1: string} cliente e senha inicial */
    public static function cadastrar(array $d): array
    {
        $senha = \Illuminate\Support\Str::password(10, true, true, false);
        return [\Illuminate\Support\Facades\DB::transaction(function () use ($d, $senha) {
            $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'telefone' => $d['telefone'] ?? null, 'password' => $senha, 'papel' => 'cliente']);
            return self::create(['user_id' => $u->id, 'nascimento' => $d['nascimento'] ?? null, 'profissional_id' => $d['profissional_id'], 'servico_id' => $d['servico_id']]);
        }), $senha];
    }
    public function esperas() { return $this->hasMany(Espera::class); }
    /** Depois de um aviso de dor, o treino espera a equipe resolver (ou 24 horas). */
    public function pausado(): bool { return $this->alertas()->whereNull('resolvido_em')->where('updated_at', '>=', now()->subDay())->exists(); }
    public function nome(): string { return $this->user->name; }
    public function primeiro(): string { return explode(' ', $this->user->name)[0]; }
    public function saldo(): int { return max(0, $this->sessoes_total - $this->sessoes_usadas); }
    /** Dona e recepção enxergam todos (a recepção só o cadastro); profissional, só os próprios. */
    public function scopeVisiveis(Builder $q, User $u): void { if ($u->papel === 'profissional') $q->where('profissional_id', $u->id); }
}
