<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Protecao
{
    public function handle(Request $r, Closure $next)
    {
        $res = $next($r);
        $res->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $res->headers->set('X-Content-Type-Options', 'nosniff');
        $res->headers->set('Referrer-Policy', 'same-origin');
        $res->headers->set('Content-Security-Policy', "connect-src 'self' blob: data:"); // nenhuma tela envia dados para outro endereço
        $res->headers->set('X-Robots-Tag', 'noindex');
        $res->headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()');
        // Páginas com dados de saúde nunca ficam guardadas no aparelho.
        if (! $res->headers->has('Accept-Ranges')) $res->headers->set('Cache-Control', 'no-store, private');
        return $res;
    }
}
