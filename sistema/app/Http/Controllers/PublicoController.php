<?php
namespace App\Http\Controllers;

use App\Models\{Interessado, Servico, User};
use App\Regras\Horarios;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Página de agendamento para quem ainda não é cliente. O horário fica reservado até a recepção responder. */
class PublicoController
{
    public function tela() { return view('agendar', ['servicos' => Servico::orderBy('nome')->get(), 'feito' => session('pedido')]); }

    public function horarios(Request $r)
    {
        $s = Servico::findOrFail($r->validate(['servico' => 'required|integer'])['servico']); $dias = [];
        for ($i = 0; $i < config('clinica.agendar_dias'); $i++) {
            $d = now()->startOfDay()->addDays($i); if ($d->isWeekend()) continue;
            if ($h = array_keys(Horarios::publicos($s, $d))) $dias[] = ['data' => $d->toDateString(), 'semana' => $d->translatedFormat('D'), 'dia' => $d->format('d'), 'extenso' => $d->translatedFormat('l, j \d\e F'), 'horas' => $h];
            if (count($dias) === 10) break;
        }
        return ['dias' => $dias];
    }

    public function pedir(Request $r)
    {
        if (filled($r->input('empresa'))) return redirect('/agendar')->with('pedido', 'ok'); // campo escondido: só robô preenche
        $d = $r->validate(['servico_id' => 'required|exists:servicos,id', 'dia' => 'required|date_format:Y-m-d', 'hora' => 'required|date_format:H:i', 'nome' => 'required|string|min:3|max:120', 'telefone' => ['required', 'string', 'max:30', 'regex:/^\D*(\d\D*){10,13}$/'], 'aceito' => 'accepted'],
            ['telefone.regex' => 'Confira o WhatsApp, com DDD.', 'aceito.accepted' => 'Marque a autorização para a clínica responder.', 'hora.required' => 'Escolha um horário.'], ['servico_id' => 'serviço', 'telefone' => 'WhatsApp']);
        $s = Servico::findOrFail($d['servico_id']); $ini = Carbon::parse("{$d['dia']} {$d['hora']}");
        if ($ini->gt(now()->addDays(config('clinica.agendar_dias')))) return back()->withInput()->withErrors('Escolha um dos horários da lista.');
        $tel = preg_replace('/\D/', '', $d['telefone']); if (strlen($tel) > 11 && str_starts_with($tel, '55')) $tel = substr($tel, 2);
        $ok = DB::transaction(function () use ($s, $ini, $d, $tel) {
            User::where('papel', 'dona')->lockForUpdate()->first(); // um pedido por vez: dois visitantes não levam o mesmo horário
            $ja = Interessado::abertos()->where('telefone', $tel)->first();
            $prof = Horarios::publicos($s, $ini)[$ini->format('H:i')] ?? null; if (! $prof) return false;
            $novo = ['nome' => $d['nome'], 'servico_id' => $s->id, 'profissional_id' => $prof, 'inicio' => $ini, 'fim' => $ini->copy()->addMinutes($s->minutos)];
            $ja ? $ja->update($novo) : Interessado::create($novo + ['telefone' => $tel, 'canal' => 'site']); // a mesma pessoa troca o pedido, não ocupa dois horários
            return true;
        });
        return $ok ? redirect('/agendar')->with('pedido', $s->nome.', '.$ini->translatedFormat('l, j \d\e F').' às '.$ini->format('H:i')) : back()->withInput()->withErrors('Esse horário acabou de ser ocupado. Escolha outro, por favor.');
    }
}
