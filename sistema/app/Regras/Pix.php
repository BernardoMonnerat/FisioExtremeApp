<?php
namespace App\Regras;

use App\Models\{Ajuste, Venda};
use Illuminate\Support\Str;

/** Pix copia e cola (BR Code do Banco Central) com a chave da clínica. Quem confirma o recebimento é a recepção. */
class Pix
{
    public static function codigo(Venda $v): ?string
    {
        $chave = Ajuste::ler('pix_chave'); if (! $chave) return null;
        $f = fn (string $id, string $x) => $id.str_pad((string) strlen($x), 2, '0', STR_PAD_LEFT).$x;
        $limpo = fn (string $x, int $n) => trim(substr(preg_replace('/[^A-Za-z0-9 ]/', '', Str::ascii($x)), 0, $n));
        $s = $f('00', '01').$f('26', $f('00', 'br.gov.bcb.pix').$f('01', $chave)).$f('52', '0000').$f('53', '986').$f('54', number_format($v->centavos / 100, 2, '.', ''))
            .$f('58', 'BR').$f('59', $limpo(Ajuste::ler('pix_nome', config('clinica.nome')), 25)).$f('60', $limpo(explode(',', config('clinica.cidade'))[0], 15)).$f('62', $f('05', 'FX'.$v->id)).'6304';
        return $s.self::crc($s);
    }

    public static function crc(string $s): string
    {
        $c = 0xFFFF;
        foreach (str_split($s) as $l) { $c ^= ord($l) << 8; for ($i = 0; $i < 8; $i++) $c = ($c & 0x8000 ? ($c << 1) ^ 0x1021 : $c << 1) & 0xFFFF; }
        return strtoupper(str_pad(dechex($c), 4, '0', STR_PAD_LEFT));
    }
}
