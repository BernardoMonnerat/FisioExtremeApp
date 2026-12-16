<?php
namespace App\Regras;

/** Na TV da recepção aparece só o primeiro nome e a inicial do último: "Maria da Silva Souza" vira "Maria S." */
class Chamada
{
    public static function nome(string $n): string
    {
        $p = array_values(array_filter(preg_split('/\s+/', trim($n)), fn ($x) => ! in_array(mb_strtolower($x), ['de', 'da', 'do', 'das', 'dos', 'e'], true)));
        return count($p) < 2 ? ($p[0] ?? '') : $p[0].' '.mb_strtoupper(mb_substr(end($p), 0, 1)).'.';
    }
}
