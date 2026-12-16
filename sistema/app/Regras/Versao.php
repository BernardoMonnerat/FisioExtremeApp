<?php
namespace App\Regras;

use App\Models\{Agendamento, Alerta, Avaliacao, Cliente, Interessado, DuvidaVideo, Medida, Oferta, Pedido, Treino, Vaga, Venda};

/** Resumo do que está na tela. A página nasce com o seu; quando o do servidor muda, ela se atualiza. */
class Versao
{
    public static function cliente(Cliente $c): string
    {
        return md5(json_encode([
            $c->agendamentos()->pluck('estado', 'id'), Oferta::where('cliente_id', $c->id)->pluck('estado', 'id'), Pedido::where('cliente_id', $c->id)->pluck('estado', 'id'),
            $c->planos()->where('ativo', true)->max('id'), $c->planos()->max('updated_at'), $c->evolucoes()->count(), $c->treinos()->count(), $c->pausado(), $c->medidas()->count(), $c->objetivo_em?->timestamp, Venda::where('cliente_id', $c->id)->pluck('pago_em', 'id'), Avaliacao::where('cliente_id', $c->id)->count(), $c->videos()->pluck('respondido_em', 'id'),
        ]));
    }

    public static function painel(): string
    {
        return md5(json_encode([
            Agendamento::where('inicio', '>', now()->subDay())->pluck('estado', 'id'), Vaga::pluck('estado', 'id'), Oferta::pluck('estado', 'id'),
            Pedido::pluck('estado', 'id'), Alerta::whereNull('resolvido_em')->pluck('updated_at', 'id'), Treino::count(), Medida::count(), Interessado::pluck('etapa', 'id'), Agendamento::max('chamado_em'), DuvidaVideo::whereNull('respondido_em')->pluck('id'),
        ]));
    }
}
