<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Artisan, Auth};

class EntradaController
{
    public function tela()
    {
        return view('entrada', ['demos' => config('clinica.demo') ? $this->demos() : collect()]);
    }

    private function demos() { return User::where('email', 'like', '%@exemplo.test')->where('ativo', true)->orderByRaw("papel = 'cliente'")->orderBy('id')->get(); }

    public function entrar(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required'], [], ['email' => 'e-mail', 'password' => 'senha']);
        $porta = User::where('email', $d['email'])->value('papel') === 'cliente' ? 'cliente' : 'web';
        if (! Auth::guard($porta)->attempt($d + ['ativo' => true], true)) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'E-mail ou senha não conferem.']);
        }
        $r->session()->regenerate();
        return redirect($porta === 'cliente' ? '/app' : '/painel');
    }

    public function sair(Request $r, string $porta)
    {
        Auth::guard($porta === 'app' ? 'cliente' : 'web')->logout();
        $r->session()->regenerateToken();
        return redirect('/');
    }

    public function apresentacao()
    {
        abort_unless(config('clinica.demo'), 404);
        $u = $this->demos();
        // Deixa as duas portas abertas para a tela dividida funcionar sem digitar nada.
        if (! Auth::guard('web')->check()) Auth::guard('web')->login($u->firstWhere('papel', 'dona'));
        if (! Auth::guard('cliente')->check()) Auth::guard('cliente')->login($u->firstWhere('papel', 'cliente'));
        return view('apresentacao');
    }

    public function demo(Request $r, int $id)
    {
        abort_unless(config('clinica.demo'), 404);
        $u = $this->demos()->firstWhere('id', $id) ?? abort(404);
        Auth::guard($u->papel === 'cliente' ? 'cliente' : 'web')->login($u);
        $r->session()->regenerate();
        return redirect($u->papel === 'cliente' ? '/app' : '/painel');
    }

    public function reiniciar()
    {
        abort_unless(config('clinica.demo') && app()->environment('local', 'testing'), 404);
        Artisan::call('db:seed', ['--force' => true]);
        return redirect('/apresentacao');
    }
}
