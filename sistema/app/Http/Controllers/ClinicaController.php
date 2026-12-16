<?php
namespace App\Http\Controllers;

use App\Models\{Acesso, Ajuste, Cliente, Foto, User};
use App\Regras\{Copia, Jornada};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Crypt, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Fotos e relatório (quem cuida da saúde) e as partes só da direção. */
class ClinicaController
{
    private function so(Cliente $c): Cliente { abort_unless(Cliente::visiveis(request()->user('web'))->whereKey($c->id)->exists(), 404); return $c; }

    public function foto(Request $r, Cliente $cliente)
    {
        $c = $this->so($cliente); abort_unless($c->fotos_em, 403, 'A pessoa ainda não autorizou fotos no aplicativo.');
        $d = $r->validate(['angulo' => ['required', Rule::in(array_keys(Foto::ANGULOS))], 'foto' => 'required|file|mimetypes:image/jpeg|max:8192'], ['foto.*' => 'Escolha uma foto de até 8 MB.']);
        $arq = 'fotos/'.Str::uuid().'.bin';
        Storage::disk('local')->put($arq, Crypt::encryptString(self::semRastro(file_get_contents($d['foto']->getRealPath()))));
        $c->fotos()->create(['angulo' => $d['angulo'], 'arquivo' => $arq, 'user_id' => $r->user('web')->id]);
        Acesso::anotar($r->user('web')->id, $c->id, 'guardou foto');
        return $r->expectsJson() ? ['ok' => true] : back()->with('ok', 'Foto guardada.');
    }

    /** Tira do arquivo o que a câmera escreve junto (lugar, aparelho, data). */
    public static function semRastro(string $j): string
    {
        $s = "\xFF\xD8"; $i = 2; $n = strlen($j);
        while ($i + 4 <= $n && $j[$i] === "\xFF") {
            $m = ord($j[$i + 1]); if ($m === 0xDA) break;
            $t = unpack('n', $j, $i + 2)[1] + 2;
            if (! (($m >= 0xE1 && $m <= 0xEF) || $m === 0xFE)) $s .= substr($j, $i, $t);
            $i += $t;
        }
        return $s.substr($j, $i);
    }

    public function apagarFoto(Request $r, Foto $foto)
    {
        $c = $this->so($foto->cliente); Storage::disk('local')->delete($foto->arquivo); $foto->delete();
        Acesso::anotar($r->user('web')->id, $c->id, 'apagou foto');
        return back()->with('ok', 'Foto apagada.');
    }

    public function relatorio(Request $r, Cliente $cliente)
    {
        $c = $this->so($cliente); Acesso::anotar($r->user('web')->id, $c->id, 'gerou relatório');
        return view('impressos.relatorio', ['c' => $c, 'quem' => $r->user('web'), 'etapas' => Jornada::etapas($c)] + Copia::de($c));
    }

    public function ajustes()
    {
        return view('painel.clinica', ['equipe' => User::whereIn('papel', ['dona', 'profissional'])->where('ativo', true)->orderBy('id')->get(), 'a' => Ajuste::pluck('valor', 'chave')]);
    }

    public function salvarAjustes(Request $r)
    {
        $d = $r->validate(['pix_chave' => ['nullable', 'string', 'max:77', 'regex:/^([^\s@]+@[^\s@]+\.[^\s@]+|\d{11}|\d{14}|\+55\d{10,11}|[0-9a-fA-F]{8}(-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12})$/'], 'pix_nome' => 'nullable|string|max:25', 'google' => 'nullable|url:https|max:300', 'desafio_dias' => 'nullable|integer|between:4,25'] + collect(config('mensagens'))->mapWithKeys(fn ($m, $k) => ["msg_$k" => 'nullable|string|max:600'])->all(),
            ['pix_chave.regex' => 'Confira a chave Pix: e-mail, CPF ou CNPJ só com números, telefone como +5522999999999 ou a chave aleatória.', 'google.url' => 'O link do Google precisa começar com https.']);
        foreach ($d as $k => $v) Ajuste::gravar($k, str_starts_with($k, 'msg_') && trim((string) $v) === config('mensagens.'.substr($k, 4).'.texto') ? null : $v);
        return back()->with('ok', 'Ajustes salvos.');
    }

    public function salvarGrade(Request $r, User $user)
    {
        abort_unless($user->clinico(), 404);
        $d = $r->validate(['g' => 'required|array:1,2,3,4,5', 'g.*' => 'array:0,1,2,3', 'g.*.*' => 'nullable|integer|between:5,23']); $g = [];
        for ($i = 1; $i <= 5; $i++) {
            $x = $d['g'][$i] ?? []; $g[$i] = []; $fim = 0;
            foreach ([[0, 1], [2, 3]] as [$de, $ate]) {
                $a = $x[$de] ?? null; $b = $x[$ate] ?? null; if ($a === null && $b === null) continue;
                if ($a === null || $b === null || $b <= $a || $a < $fim) return back()->withErrors('Confira os horários: cada turno precisa de começo e fim, sem um entrar no outro.');
                $g[$i][] = [(int) $a, (int) $b]; $fim = $b;
            }
        }
        $user->update(['grade' => $g]);
        return back()->with('ok', 'Horários de '.$user->primeiro().' salvos.');
    }

    public function acessos(Request $r)
    {
        return view('painel.acessos', ['itens' => Acesso::with(['user', 'cliente.user'])->when($r->integer('cliente'), fn ($q, $c) => $q->where('cliente_id', $c))->latest('id')->paginate(60)->withQueryString(), 'de' => $r->integer('cliente') ? Cliente::with('user')->find($r->integer('cliente')) : null]);
    }

    public function dados(Request $r, Cliente $cliente)
    {
        Acesso::anotar($r->user('web')->id, $cliente->id, 'gerou cópia dos dados');
        return view('impressos.dados', ['c' => $cliente, 'completo' => true] + Copia::de($cliente));
    }
}
