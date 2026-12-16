<?php
namespace App\Http\Controllers;

use App\Models\{Cliente, Dica, DuvidaVideo, Exercicio, Marco, Meta, Treino};
use App\Regras\{Medalhas, Retrospectiva};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Lado do cliente: o que melhorou, marcos, metas de vida, medalhas, pausa de 3 minutos, dicas e vídeo de dúvida. */
class ProgressoController
{
    private function eu(): Cliente { return request()->attributes->get('cliente'); }

    private function meu($m) { abort_unless($m->cliente_id === $this->eu()->id, 404); return $m; }

    /** Últimas telas do treino: esforço, melhoras e marco. Devolve o que comemorar. */
    public function fim(Request $r, Treino $treino)
    {
        $t = $this->meu($treino); $areas = array_keys(config('novidades.areas'));
        $d = $r->validate(['esforco' => ['nullable', Rule::in(array_keys(config('novidades.esforco')))], 'melhoras' => 'nullable|array|max:12', 'melhoras.*.area' => ['required', Rule::in($areas)], 'melhoras.*.texto' => 'required|string|max:200',
            'marco' => 'nullable|string|max:200', 'marco_area' => ['nullable', Rule::in($areas)]]);
        if (! $t->esforco && ! empty($d['esforco'])) $t->update(['esforco' => $d['esforco']]);
        if (! $this->eu()->marcos()->where('treino_id', $t->id)->exists()) { // tocar duas vezes não repete
            foreach ($d['melhoras'] ?? [] as $m) $this->eu()->marcos()->create($m + ['treino_id' => $t->id]);
            if (filled($d['marco'] ?? null)) $this->eu()->marcos()->create(['treino_id' => $t->id, 'area' => $d['marco_area'] ?? 'vida', 'texto' => $d['marco'], 'marcante' => true]);
        }
        return ['ok' => true, 'medalhas' => Medalhas::conferir($this->eu()), 'desafio' => Medalhas::desafio($this->eu()), 'total' => $this->eu()->treinos()->where('interrompido', false)->count(), 'minutos' => max(1, (int) round($t->segundos / 60)), 'melhoras' => $this->eu()->marcos()->where('treino_id', $t->id)->count()];
    }

    public function diario()
    {
        $c = $this->eu();
        return view('app.diario', ['c' => $c, 'metas' => $c->metas()->with('notas')->orderByRaw('alcancada_em is not null')->latest('id')->get(), 'marcos' => $c->marcos()->latest()->latest('id')->take(60)->get()->groupBy(fn ($m) => $m->created_at->format('Y-m')), 'grandes' => $c->marcos()->where('marcante', true)->count()]);
    }

    public function anotar(Request $r)
    {
        $d = $r->validate(['area' => ['required', Rule::in(array_keys(config('novidades.areas')))], 'texto' => 'required|string|max:200', 'marcante' => 'nullable|boolean'], [], ['texto' => 'o que melhorou']);
        $this->eu()->marcos()->create(['marcante' => $r->boolean('marcante')] + $d); Medalhas::conferir($this->eu());
        return redirect('/app/diario')->with('ok', $r->boolean('marcante') ? 'Marco guardado. Parabéns!' : 'Melhora anotada.');
    }

    public function destacar(Marco $marco) { $this->meu($marco)->update(['marcante' => ! $marco->marcante]); Medalhas::conferir($this->eu()); return back()->with('ok', $marco->marcante ? 'Guardado como marco.' : 'Deixou de ser marco, mas continua na lista.'); }

    public function apagarMarco(Marco $marco) { $this->meu($marco)->delete(); return back()->with('ok', 'Anotação apagada.'); }

    public function novaMeta(Request $r)
    {
        $d = $r->validate(['texto' => 'required|string|max:120', 'nota' => 'required|integer|between:0,10'], [], ['texto' => 'meta']);
        if ($this->eu()->metas()->whereNull('alcancada_em')->count() >= 3) return back()->withErrors('Você já tem 3 metas abertas. Alcance ou apague uma antes de criar outra.');
        $this->eu()->metas()->create(['texto' => $d['texto']])->notas()->create(['nota' => $d['nota']]);
        return redirect('/app/diario')->with('ok', 'Meta criada. Toda semana o app pergunta como está.');
    }

    public function notaMeta(Request $r, Meta $meta)
    {
        $m = $this->meu($meta); $d = $r->validate(['nota' => 'required|integer|between:0,10']); abort_if($m->alcancada_em, 422, 'Essa meta já foi alcançada.');
        $antes = $m->nota(); $m->notas()->create($d);
        return back()->with('ok', $d['nota'] > $antes ? "Subiu de {$antes} para {$d['nota']}. Continue assim." : 'Anotado. Cada semana é diferente.');
    }

    public function alcancar(Meta $meta)
    {
        $m = $this->meu($meta); if ($m->alcancada_em) return back();
        $m->update(['alcancada_em' => now()]); $m->notas()->create(['nota' => 10]); $this->eu()->marcos()->create(['area' => 'vida', 'texto' => 'Meta alcançada: '.$m->texto, 'marcante' => true]); Medalhas::conferir($this->eu());
        return redirect('/app/diario')->with('ok', 'Meta alcançada. Parabéns!')->with('festa', true);
    }

    public function apagarMeta(Meta $meta) { $this->meu($meta)->delete(); return back()->with('ok', 'Meta apagada.'); }

    public function conquistas()
    {
        $c = $this->eu(); Medalhas::conferir($c); $mes = now()->startOfMonth();
        return view('app.conquistas', ['c' => $c, 'contas' => Medalhas::contas($c), 'ganhas' => $c->medalhas()->pluck('created_at', 'chave'), 'desafio' => Medalhas::desafio($c), 'meses' => collect([$mes, $mes->copy()->subMonth()])->filter(fn ($m) => Retrospectiva::vale($c, $m))->values()]);
    }

    public function retrospectiva(Request $r)
    {
        $c = $this->eu(); $mes = rescue(fn () => Carbon::createFromFormat('!Y-m', (string) $r->query('mes')), now()->startOfMonth(), false);
        if ($mes->isFuture() || ! Retrospectiva::vale($c, $mes)) return redirect('/app/conquistas')->withErrors('A retrospectiva aparece depois de 3 treinos no mês.');
        return view('app.retrospectiva', ['c' => $c, 'mes' => $mes, 'r' => Retrospectiva::de($c, $mes)]);
    }

    public function alongar()
    {
        if ($this->eu()->pausado()) return redirect('/app/exercicios');
        return view('app.alongar', ['itens' => Exercicio::whereNull('cliente_id')->where('pausa', true)->whereNotNull('desenho')->get()->shuffle()->unique('posicao')->concat(Exercicio::whereNull('cliente_id')->where('pausa', true)->whereNotNull('desenho')->get()->shuffle())->unique('id')->take(6)->sortBy(fn ($x) => $x->posicao === 'em pé')->values()]);
    }

    public function alongou(Request $r)
    {
        $d = $r->validate(['segundos' => 'required|integer|between:30,600']); $this->eu()->pausas()->create($d);
        return ['ok' => true, 'medalhas' => Medalhas::conferir($this->eu()), 'total' => $this->eu()->pausas()->count()];
    }

    public function dicas() { return view('app.dicas', ['dicas' => Dica::aprovadas()->orderByDesc('aprovada_em')->get()]); }

    // ——— vídeo de dúvida ———
    public function filmar(Exercicio $exercicio)
    {
        abort_unless(Exercicio::disponiveisPara($this->eu())->whereKey($exercicio->id)->exists(), 404);
        $vs = $this->eu()->videos()->with(['exercicio', 'profissional'])->latest('id')->take(10)->get(); $this->eu()->videos()->whereNotNull('respondido_em')->whereNull('visto_em')->update(['visto_em' => now()]);
        return view('app.duvida', ['x' => $exercicio, 'videos' => $vs]);
    }

    public function mandar(Request $r, Exercicio $exercicio)
    {
        abort_unless(Exercicio::disponiveisPara($this->eu())->whereKey($exercicio->id)->exists(), 404);
        $d = $r->validate(['video' => 'required|file|mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska|max:81920', 'texto' => 'nullable|string|max:400'], ['video.max' => 'O vídeo passa de 80 MB. Grave um trecho menor.'], ['video' => 'vídeo']);
        if ($this->eu()->videos()->whereNull('respondido_em')->count() >= 5) return back()->withErrors('Você já tem 5 vídeos esperando resposta. Aguarde o profissional responder.');
        $this->eu()->videos()->create(['exercicio_id' => $exercicio->id, 'arquivo' => $r->file('video')->store('duvidas', 'local'), 'tipo' => $r->file('video')->getMimeType(), 'texto' => $d['texto'] ?? null]);
        return redirect("/app/duvida/{$exercicio->id}")->with('ok', 'Vídeo enviado. A resposta aparece aqui e na tela inicial.');
    }

    public function apagarVideo(DuvidaVideo $video) { $v = $this->meu($video); $v->apagarArquivo(); $v->delete(); return back()->with('ok', 'Vídeo apagado.'); }
}
