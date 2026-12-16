<?php
namespace App\Http\Controllers;

use App\Models\{Acesso, Cliente, Dica, DuvidaVideo, Exercicio};
use App\Regras\{Mes, Sugestao};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Lado da clínica: vídeos de dúvida, treino sugerido, dicas, pausa de 3 minutos e resumo do mês. */
class AcompanharController
{
    private function so(Cliente $c): Cliente { abort_unless(Cliente::visiveis(request()->user('web'))->whereKey($c->id)->exists(), 404); return $c; }

    public function videos(Request $r)
    {
        DuvidaVideo::limpar(); $q = fn () => DuvidaVideo::with(['cliente.user', 'exercicio', 'profissional'])->whereIn('cliente_id', Cliente::visiveis($r->user('web'))->pluck('id'));
        return view('painel.videos', ['esperando' => $q()->whereNull('respondido_em')->oldest()->get(), 'feitos' => $q()->whereNotNull('respondido_em')->latest('respondido_em')->take(12)->get()]);
    }

    public function responder(Request $r, DuvidaVideo $video)
    {
        $this->so($video->cliente);
        $d = $r->validate(['veredito' => ['required', Rule::in(array_keys(DuvidaVideo::VEREDITOS))], 'resposta' => 'nullable|required_unless:veredito,certo|string|max:600'], ['resposta.required_unless' => 'Escreva o que a pessoa deve mudar.', 'veredito.required' => 'Escolha uma das três respostas.']);
        if (! $video->respondido_em) { $video->update($d + ['respondido_por' => $r->user('web')->id, 'respondido_em' => now()]); Acesso::anotar($r->user('web')->id, $video->cliente_id, 'respondeu vídeo de dúvida'); }
        return redirect('/painel/videos')->with('ok', 'Resposta enviada para o celular de '.$video->cliente->primeiro().'.');
    }

    public function sugestao(Cliente $cliente) { return Sugestao::para($this->so($cliente)); }

    public function pausa(Exercicio $exercicio) { abort_if($exercicio->cliente_id || ! $exercicio->desenho, 422); $exercicio->update(['pausa' => ! $exercicio->pausa]); return ['pausa' => $exercicio->pausa]; }

    public function dicas() { return view('painel.dicas', ['dicas' => Dica::orderByRaw('aprovada_em is not null')->orderBy('id')->get()]); }

    public function salvarDica(Request $r, ?Dica $dica = null)
    {
        $d = $r->validate(['titulo' => 'required|string|max:80', 'texto' => 'required|string|max:400', 'acao' => 'required|in:aprovar,guardar'], [], ['titulo' => 'título']);
        $ok = $d['acao'] === 'aprovar'; unset($d['acao']);
        ($dica ?? new Dica)->fill($d + ['aprovada_em' => $ok ? now() : null, 'aprovada_por' => $ok ? $r->user('web')->id : null])->save();
        return redirect('/painel/dicas')->with('ok', $ok ? 'Dica aprovada. Já aparece no app.' : 'Guardada. Só aparece no app depois de aprovada.');
    }

    public function apagarDica(Dica $dica) { $dica->delete(); return back()->with('ok', 'Dica apagada.'); }

    public function mes(Request $r)
    {
        $m = rescue(fn () => Carbon::createFromFormat('!Y-m', (string) $r->query('mes')), now()->startOfMonth(), false); if ($m->isFuture()) $m = now()->startOfMonth();
        return view('painel.mes', Mes::de($m));
    }
}
