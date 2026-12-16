<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Interessado extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['inicio' => 'datetime', 'fim' => 'datetime', 'proximo_contato' => 'date', 'observacao' => 'encrypted'];
    public const ETAPAS = ['novo' => 'Novo', 'contato' => 'Em conversa', 'agendado' => 'Virou cliente', 'perdido' => 'Não veio'];
    public const CANAIS = ['site' => 'Página de agendamento', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'indicacao' => 'Indicação', 'telefone' => 'Telefone', 'presencial' => 'Na clínica'];
    public const MOTIVOS = ['Achou caro', 'Sem resposta', 'Foi para outro lugar', 'Horário não serviu', 'Desistiu', 'Outro'];
    public function servico() { return $this->belongsTo(Servico::class); }
    public function profissional() { return $this->belongsTo(User::class, 'profissional_id'); }
    public function primeiro(): string { return explode(' ', $this->nome)[0]; }
    public function scopeAbertos(Builder $q): void { $q->whereIn('etapa', ['novo', 'contato']); }
    /** Sem resposta há mais de um dia, ou com o próximo contato vencido. */
    public function atrasado(): bool { return $this->etapa === 'novo' ? $this->created_at->lt(now()->subDay()) : $this->etapa === 'contato' && $this->proximo_contato?->lte(today()); }
    /** Resposta pronta para o WhatsApp. */
    public function mensagem(): string
    {
        $oi = "Oi, {$this->primeiro()}! Aqui é da ".config('clinica.nome').'. '; $s = $this->servico?->nome;
        if ($this->etapa === 'agendado') return $oi.'Está tudo certo'.($this->inicio?->isFuture() ? ': '.$this->inicio->translatedFormat('l, d/m').' às '.$this->inicio->format('H:i') : '').'. Esperamos você!';
        if ($this->inicio?->isFuture()) return $oi."Recebi seu pedido de {$s} para {$this->inicio->translatedFormat('l, d/m')}, às {$this->inicio->format('H:i')}. Posso confirmar?";
        return $oi.($s ? "Vi seu interesse em {$s}. " : '').'Quer que eu veja um horário para você conhecer a clínica?';
    }
}
