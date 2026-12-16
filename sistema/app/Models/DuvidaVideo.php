<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Vídeo do cliente fazendo o exercício. Fica fora da pasta pública e é apagado 30 dias depois da resposta; a conversa continua. */
class DuvidaVideo extends Model
{
    protected $guarded = ['id'];
    protected $table = 'duvida_videos';
    protected $casts = ['texto' => 'encrypted', 'resposta' => 'encrypted', 'respondido_em' => 'datetime', 'visto_em' => 'datetime'];
    public const VEREDITOS = ['certo' => 'Está certo', 'ajustar' => 'Precisa ajustar', 'parar' => 'Pare por enquanto'];
    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function exercicio() { return $this->belongsTo(Exercicio::class); }
    public function profissional() { return $this->belongsTo(User::class, 'respondido_por'); }
    public function apagarArquivo(): void { if ($this->arquivo) { Storage::disk('local')->delete($this->arquivo); $this->update(['arquivo' => null]); } }
    public static function limpar(): void { self::whereNotNull('arquivo')->where('respondido_em', '<', now()->subDays(30))->get()->each->apagarArquivo(); }
}
