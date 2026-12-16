<?php
use App\Http\Controllers\{AcompanharController, AppController, BalcaoController, ClinicaController, EntradaController, MidiaController, PainelController, ProgressoController, PublicoController};
use Illuminate\Support\Facades\Route;

Route::get('/', [EntradaController::class, 'tela'])->name('login');
Route::post('/entrar', [EntradaController::class, 'entrar'])->middleware('throttle:8,1');
Route::post('/sair/{porta}', [EntradaController::class, 'sair'])->whereIn('porta', ['app', 'painel']);

// Página aberta: quem ainda não é cliente pede um horário
Route::get('/agendar', [PublicoController::class, 'tela']);
Route::get('/agendar/horarios', [PublicoController::class, 'horarios'])->middleware('throttle:40,1');
Route::post('/agendar', [PublicoController::class, 'pedir'])->middleware('throttle:5,10');

// Só existem com DEMO=true
Route::get('/apresentacao', [EntradaController::class, 'apresentacao']);
Route::post('/demo/entrar/{id}', [EntradaController::class, 'demo'])->whereNumber('id');
Route::post('/demo/reiniciar', [EntradaController::class, 'reiniciar']);

Route::get('/midia/exercicio/{exercicio}', [MidiaController::class, 'exercicio']);
Route::get('/midia/foto/{foto}', [MidiaController::class, 'foto']);
Route::get('/midia/video/{video}', [MidiaController::class, 'video']);
Route::get('/midia/documento/{documento}', [MidiaController::class, 'documento']);

Route::prefix('app')->middleware('app.cliente')->controller(AppController::class)->group(function () {
    Route::get('/', 'hoje');
    Route::get('/consentimento', 'consentimento');
    Route::post('/consentimento', 'consentir');
    Route::get('/novidades', 'novidades');
    Route::get('/agenda', 'agenda');
    Route::get('/agenda/horarios', 'horarios');
    Route::post('/agenda/pedir', 'pedir');
    Route::post('/agenda/{agendamento}/estado', 'estado');
    Route::post('/agenda/{agendamento}/desmarcar', 'desmarcar');
    Route::post('/espera', 'esperar');
    Route::post('/espera/{espera}/sair', 'sairDaEspera');
    Route::post('/ofertas/{oferta}/{resposta}', 'responderOferta')->whereIn('resposta', ['aceitar', 'recusar']);
    Route::get('/exercicios', 'exercicios');
    Route::get('/treino', 'treino');
    Route::post('/treino', 'terminar');
    Route::get('/corpo', 'corpo');
    Route::post('/corpo', 'sentir');
    Route::get('/jornada', 'jornada');
    Route::get('/medir', 'medir');
    Route::post('/medidas', 'medida');
    Route::get('/ficha', 'ficha');
    Route::post('/avaliar', 'avaliar');
    Route::get('/agenda/{agendamento}/declaracao', 'declaracao');
    Route::post('/fotos', 'autorizarFotos');
    Route::get('/meus-dados', 'meusDados');
    Route::post('/documentos', 'documento');
});

Route::prefix('app')->middleware('app.cliente')->controller(ProgressoController::class)->group(function () {
    Route::post('/treino/{treino}/fim', 'fim');
    Route::get('/diario', 'diario');
    Route::post('/diario', 'anotar');
    Route::post('/marcos/{marco}/destacar', 'destacar');
    Route::post('/marcos/{marco}/apagar', 'apagarMarco');
    Route::post('/metas', 'novaMeta');
    Route::post('/metas/{meta}/nota', 'notaMeta');
    Route::post('/metas/{meta}/alcancar', 'alcancar');
    Route::post('/metas/{meta}/apagar', 'apagarMeta');
    Route::get('/conquistas', 'conquistas');
    Route::get('/retrospectiva', 'retrospectiva');
    Route::get('/pausa', 'alongar');
    Route::post('/pausa', 'alongou');
    Route::get('/dicas', 'dicas');
    Route::get('/duvida/{exercicio}', 'filmar');
    Route::post('/duvida/{exercicio}', 'mandar')->middleware('throttle:10,10');
    Route::post('/videos/{video}/apagar', 'apagarVideo');
});

// Vídeos de dúvida, treino sugerido, dicas e resumo do mês
Route::prefix('painel')->middleware('painel')->controller(AcompanharController::class)->group(function () {
    Route::middleware('painel:clinico')->group(function () {
        Route::get('/videos', 'videos');
        Route::post('/videos/{video}', 'responder');
        Route::get('/clientes/{cliente}/sugestao', 'sugestao');
        Route::post('/exercicios/{exercicio}/pausa', 'pausa');
        Route::get('/dicas', 'dicas');
        Route::post('/dicas/{dica?}', 'salvarDica')->whereNumber('dica');
        Route::post('/dicas/{dica}/apagar', 'apagarDica');
    });
    Route::get('/mes', 'mes')->middleware('painel:dona');
});

Route::prefix('painel')->middleware('painel')->controller(PainelController::class)->group(function () {
    Route::get('/', 'dia');
    Route::get('/novidades', 'novidades');
    Route::get('/agenda', 'agenda');
    Route::post('/agenda', 'marcar');
    Route::post('/agenda/{agendamento}/estado', 'estado');
    Route::post('/pedidos/{pedido}/{resposta}', 'responderPedido')->whereIn('resposta', ['aprovar', 'recusar']);
    Route::get('/encaixes', 'encaixes');
    Route::post('/vagas/{vaga}/{acao}', 'vaga')->whereIn('acao', ['confirmar', 'liberar', 'procurar']);
    Route::get('/clientes', 'clientes');
    Route::post('/clientes', 'novoCliente');
    Route::get('/clientes/{cliente}', 'cliente');

    Route::middleware('painel:clinico')->group(function () {
        Route::get('/radar', 'radar');
        Route::post('/clientes/{cliente}/objetivo', 'objetivo');
        Route::post('/clientes/{cliente}/ficha', 'salvarFicha');
        Route::post('/clientes/{cliente}/evolucao', 'evoluir');
        Route::post('/clientes/{cliente}/duvidas', 'duvidasVistas');
        Route::get('/clientes/{cliente}/treino', 'montar');
        Route::post('/clientes/{cliente}/treino', 'salvarTreino');
        Route::post('/alertas/{alerta}/resolver', 'resolver');
        Route::get('/exercicios', 'exercicios');
        Route::post('/exercicios', 'gravar');
    });
});

// Balcão: contatos, mensagens, pagamentos e chamada
Route::prefix('painel')->middleware('painel')->controller(BalcaoController::class)->group(function () {
    Route::post('/agenda/{agendamento}/chamar', 'chamar');
    Route::get('/agenda/{agendamento}/declaracao', 'declaracao');
    Route::middleware('painel:balcao')->group(function () {
        Route::get('/interessados', 'interessados');
        Route::post('/interessados', 'novoInteressado');
        Route::post('/interessados/{interessado}', 'mover');
        Route::post('/interessados/{interessado}/cliente', 'virarCliente');
        Route::get('/mensagens', 'mensagens');
        Route::post('/mensagens', 'mensagemEnviada');
        Route::post('/clientes/{cliente}/vendas', 'vender');
        Route::post('/vendas/{venda}/{acao}', 'venda')->whereIn('acao', ['receber', 'cancelar', 'reabrir']);
        Route::post('/bloqueios', 'bloquear');
        Route::post('/bloqueios/{bloqueio}/abrir', 'desbloquear');
        Route::get('/tv', 'tv');
        Route::get('/tv/chamadas', 'chamadas');
    });
});

// Saúde (fotos e relatório) e direção (ajustes, acessos, cópia dos dados)
Route::prefix('painel')->middleware('painel')->controller(ClinicaController::class)->group(function () {
    Route::middleware('painel:clinico')->group(function () {
        Route::post('/clientes/{cliente}/fotos', 'foto');
        Route::post('/fotos/{foto}/apagar', 'apagarFoto');
        Route::get('/clientes/{cliente}/relatorio', 'relatorio');
    });
    Route::middleware('painel:dona')->group(function () {
        Route::get('/clinica', 'ajustes');
        Route::post('/clinica', 'salvarAjustes');
        Route::post('/clinica/grade/{user}', 'salvarGrade');
        Route::get('/acessos', 'acessos');
        Route::get('/clientes/{cliente}/dados', 'dados');
    });
});
