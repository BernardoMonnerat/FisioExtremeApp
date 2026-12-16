@extends('impressos.base')
@section('titulo', 'Dados de '.$c->nome())
@section('papel')
<div><h1>{{ $completo ? 'Cópia dos dados' : 'Meus dados' }}</h1><p class="suave">{{ $c->nome() }}. Gerado em {{ now()->format('d/m/Y \à\s H:i') }}.{{ $completo ? '' : ' O registro técnico das sessões pode ser pedido à clínica.' }}</p></div>
<section><h2>Cadastro</h2><table>@foreach (['Nome' => $c->nome(), 'E-mail' => $c->user->email, 'Telefone' => $c->user->telefone, 'Nascimento' => $c->nascimento?->format('d/m/Y'), 'Emergência' => trim($c->emergencia_nome.' '.$c->emergencia_telefone), 'Objetivo' => $c->objetivo, 'Queixa' => $c->queixa, 'Cuidados' => $c->restricoes, 'Autorizou o uso dos dados em' => $c->consentiu_em?->format('d/m/Y'), 'Autorizou fotos em' => $c->fotos_em?->format('d/m/Y')] as $t => $v)<tr><th>{{ $t }}</th><td>{{ $v ?: 'Não informado' }}</td></tr>@endforeach</table></section>
@foreach ([
 'Horários' => $agenda->map(fn ($x) => [$x->inicio->format('d/m/Y H:i'), $x->servico->nome.' com '.$x->profissional->name.'. '.$x->rotulo()]),
 'Treinos passados' => $planos->map(fn ($x) => [$x->created_at->format('d/m/Y'), $x->titulo.': '.$x->itens->map(fn ($i) => $i->exercicio->nome)->join(', ')]),
 'Treinos feitos em casa' => $treinos->map(fn ($x) => [$x->created_at->format('d/m/Y H:i'), $x->feitos.' de '.$x->total.' exercícios'.($x->esforco ? ', esforço '.mb_strtolower(config("novidades.esforco.{$x->esforco}")) : '').($x->duvida ? '. Dúvida: '.$x->duvida : '')]),
 'Notas de dor' => $dores->map(fn ($x) => [$x->created_at->format('d/m/Y H:i'), ucfirst(config("clinica.regioes.{$x->regiao}")).': '.$x->nota]),
 'Medidas de movimento' => $medidas->map(fn ($x) => [$x->created_at->format('d/m/Y'), config("clinica.movimentos.{$x->movimento}.nome").', '.$x->graus.' graus']),
 'Melhoras e marcos' => $marcos->map(fn ($x) => [$x->created_at->format('d/m/Y'), $x->area()['nome'].': '.$x->texto.($x->marcante ? ' (marco)' : '')]),
 'Metas de vida' => $metas->map(fn ($x) => [$x->created_at->format('d/m/Y'), $x->texto.'. Notas: '.$x->notas->pluck('nota')->join(', ').($x->alcancada_em ? '. Alcançada em '.$x->alcancada_em->format('d/m/Y') : '')]),
 'Vídeos de dúvida' => $videos->map(fn ($x) => [$x->created_at->format('d/m/Y'), $x->exercicio->nome.($x->texto ? '. '.$x->texto : '').($x->resposta ? '. Resposta: '.$x->resposta : '')]),
 'Medalhas' => $medalhas->map(fn ($x) => [$x->created_at->format('d/m/Y'), config("novidades.medalhas.{$x->chave}.0")]),
 'Pausas de 3 minutos' => $pausas->map(fn ($x) => [$x->created_at->format('d/m/Y H:i'), $x->segundos.' segundos']),
 'Sessões' => $evolucoes->map(fn ($x) => [$x->created_at->format('d/m/Y'), trim(($completo ? $x->texto.' ' : '').($x->orientacao ? 'Orientação: '.$x->orientacao : '')).' '.$x->assinatura]),
 'Pagamentos' => $vendas->map(fn ($x) => [$x->created_at->format('d/m/Y'), $x->descricao.', '.$x->valor().($x->pago_em ? ', pago em '.$x->pago_em->format('d/m/Y') : ', em aberto')]),
 'Opiniões enviadas' => $avaliacoes->map(fn ($x) => [$x->created_at->format('d/m/Y'), 'Nota '.$x->nota.($x->comentario ? '. '.$x->comentario : '')]),
 'Documentos e fotos guardados' => $documentos->map(fn ($x) => [$x->created_at->format('d/m/Y'), $x->nome])->concat($fotos->map(fn ($x) => [$x->created_at->format('d/m/Y'), 'Foto '.mb_strtolower(App\Models\Foto::ANGULOS[$x->angulo])])),
] as $t => $l)@if ($l->isNotEmpty())<section><h2>{{ $t }}</h2><table>@foreach ($l as [$q, $x])<tr><td style="width:150px">{{ $q }}</td><td>{{ $x }}</td></tr>@endforeach</table></section>@endif @endforeach
@endsection
