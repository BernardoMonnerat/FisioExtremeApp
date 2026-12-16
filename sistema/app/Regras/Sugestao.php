<?php
namespace App\Regras;

use App\Models\{Cliente, Exercicio};

/** Rascunho de treino para o profissional revisar. Regras simples e à vista, em config/sugestoes.php: não é uma prescrição. */
class Sugestao
{
    /** @return array{titulo:string,nivel:int,itens:array,porque:string[]} */
    public static function para(Cliente $c): array
    {
        $zona = preg_replace('/_[de]$/', '', (string) $c->regiao); $nome = $c->regiao ? config('clinica.regioes.'.$c->regiao) : null; $porque = [];
        $feitos = $c->treinos()->where('interrompido', false)->count(); $ult = $c->treinos()->latest()->latest('id')->take(3)->get();
        $dor = $c->regiao ? $c->dores()->where('regiao', $c->regiao)->where('created_at', '>=', now()->subDays(30))->latest()->latest('id')->value('nota') : null;

        $nivel = $feitos >= 20 ? 3 : ($feitos >= 6 ? 2 : 1); $porque[] = $feitos ? "{$feitos} ".($feitos === 1 ? 'treino completo' : 'treinos completos').' em casa.' : 'Ainda não treinou em casa: começa pelo nível leve.';
        if ($ult->where('esforco', 'facil')->count() >= 2 && $nivel < 3) { $nivel++; $porque[] = 'Marcou os últimos treinos como fáceis: sobe um nível.'; }
        if ($ult->where('esforco', 'dificil')->isNotEmpty() && $nivel > 1) { $nivel--; $porque[] = 'Marcou um treino recente como difícil: desce um nível.'; }
        if ($c->nascimento?->age >= 65 && $nivel > 2) { $nivel = 2; $porque[] = 'Tem 65 anos ou mais: fica no máximo no nível médio.'; }
        if ($dor !== null && $dor >= 5) { $nivel = 1; $porque[] = "Dor {$dor} em {$nome}: fica no nível leve."; }

        $fora = ['exercicios' => [], 'posicoes' => []];
        foreach (config('sugestoes.evitar') as $palavra => $x) if (str_contains(mb_strtolower((string) $c->restricoes), $palavra)) { $fora['exercicios'] = [...$fora['exercicios'], ...($x['exercicios'] ?? [])]; $fora['posicoes'] = [...$fora['posicoes'], ...($x['posicoes'] ?? [])]; $porque[] = "A ficha cita “{$palavra}”: alguns exercícios ficaram de fora."; }
        $bib = Exercicio::whereNull('cliente_id')->whereNotNull('desenho')->get()->keyBy('desenho')->reject(fn ($x) => in_array($x->desenho, $fora['exercicios'], true) || in_array($x->posicao, $fora['posicoes'], true));

        // A lista da região no nível certo; se sobrar pouco, completa com o nível de baixo e depois com a lista geral.
        $listas = config("sugestoes.regioes.$zona") ?? config('sugestoes.geral'); $geral = config('sugestoes.geral'); $nomes = [];
        for ($n = $nivel; $n >= 1; $n--) if (count($nomes) < 5) $nomes = array_unique([...$nomes, ...array_filter($listas[$n], fn ($d) => $bib->has($d))]);
        if (count($nomes) < 4) $nomes = array_unique([...$nomes, ...array_filter($geral[1], fn ($d) => $bib->has($d))]);
        $itens = collect($nomes)->take(6)->map(fn ($d) => $bib[$d])->map(fn ($x) => ['id' => $x->id, 's' => $nivel === 1 ? 2 : 3, 'r' => $x->segundos ? 0 : ($nivel === 1 ? 8 : 10), 't' => $x->segundos, 'd' => $nivel === 1 ? 40 : 30, 'n' => ''])->values()->all();
        return ['titulo' => $nome ? 'Cuidar de: '.$nome : 'Movimento em casa', 'nivel' => $nivel, 'itens' => $itens, 'porque' => [$nome ? 'Região principal da ficha: '.$nome.'.' : 'A ficha não tem região principal: usa a lista geral.', ...$porque]];
    }
}
