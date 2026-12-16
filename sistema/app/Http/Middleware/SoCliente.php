<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SoCliente
{
    public function handle(Request $r, Closure $next)
    {
        $u = Auth::guard('cliente')->user();
        if (! $u || ! $u->ativo || $u->papel !== 'cliente' || ! $u->cliente) return $r->expectsJson() ? abort(401) : redirect('/');
        Auth::shouldUse('cliente');
        $r->attributes->set('cliente', $u->cliente);
        if ($u->cliente->consentimento_versao !== config('clinica.consentimento_versao') && ! $r->is('app/consentimento')) return redirect('/app/consentimento');
        return $next($r);
    }
}
