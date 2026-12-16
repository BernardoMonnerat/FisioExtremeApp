<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SoEquipe
{
    /** painel = qualquer pessoa da equipe; painel:clinico = só quem cuida da saúde. */
    public function handle(Request $r, Closure $next, ?string $nivel = null)
    {
        $u = Auth::guard('web')->user();
        if (! $u || ! $u->ativo || ! $u->equipe()) return $r->expectsJson() ? abort(401) : redirect('/');
        abort_if($nivel === 'clinico' && ! $u->clinico(), 403, 'Esta parte é só para os profissionais.');
        abort_if($nivel === 'balcao' && ! $u->balcao(), 403, 'Esta parte é só para a recepção e a direção.');
        abort_if($nivel === 'dona' && $u->papel !== 'dona', 403, 'Esta parte é só para a direção.');
        Auth::shouldUse('web');
        return $next($r);
    }
}
