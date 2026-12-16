<?php
namespace App\Regras;

use App\Models\Cliente;

/** Tudo o que o sistema guarda de uma pessoa, para entregar quando ela pedir (LGPD). */
class Copia
{
    public static function de(Cliente $c): array
    {
        $c->load(['user', 'servico', 'profissional']);
        return ['agenda' => $c->agendamentos()->with(['servico', 'profissional'])->orderByDesc('inicio')->get(), 'dores' => $c->dores()->latest()->get(), 'treinos' => $c->treinos()->latest()->get(), 'medidas' => $c->medidas()->latest()->get(),
            'evolucoes' => $c->evolucoes()->latest()->get(), 'vendas' => $c->vendas()->latest('id')->get(), 'documentos' => $c->documentos()->latest()->get(), 'fotos' => $c->fotos()->latest()->get(),
            'marcos' => $c->marcos()->latest()->get(), 'metas' => $c->metas()->with('notas')->latest()->get(), 'videos' => $c->videos()->with('exercicio')->latest()->get(), 'pausas' => $c->pausas()->latest()->get(), 'medalhas' => $c->medalhas()->latest()->get(),
            'planos' => $c->planos()->with('itens.exercicio')->latest()->get(), 'avaliacoes' => \App\Models\Avaliacao::where('cliente_id', $c->id)->latest()->get()];
    }
}
