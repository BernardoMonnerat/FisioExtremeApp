# Fisio Xtreme: aplicativo do cliente + painel da clínica (Cantagalo-RJ)

Laravel 13 + MySQL 8.4, sem etapa de montagem do visual (CSS e JS puros em public/). Roda no Podman, pois o computador não tem PHP.
- Abrir: `../scripts/abrir.sh` → http://localhost:8100 (só neste computador). Fechar: `../scripts/fechar.sh`.
- Testes: `podman exec fisio-app php artisan test` (usam banco próprio na memória).
- Recomeçar a demonstração: botão na tela dividida ou `podman exec fisio-app php artisan db:seed --force`. APAGA tudo; só roda com DEMO=true.
- Regras: app/Regras (Encaixe, SinalDoCorpo, Horarios, Atencao, Versao, Jornada, Resumo, Radar). Valores da clínica: config/clinica.php (há itens "A CONFIRMAR"). Modelos de treino: config/modelos.php.
- Balcão: BalcaoController (interessados, mensagens, vendas, dias fechados, TV), ClinicaController (fotos, relatório, ajustes, grade, acessos), PublicoController (/agendar, aberta). Regras: Mensagens (textos em config/mensagens.php, trocados em `ajustes`), Pix, Chamada, Copia. Horário pedido em `interessados.inicio` fica reservado em Horarios::livres. Fotos cifradas no disco. Testes: tests/Feature/BalcaoTest.php.
- Níveis de permissão nas rotas: painel, painel:balcao (dona e recepção), painel:clinico, painel:dona.
- Duas portas de entrada na mesma sessão: guarda `cliente` (/app) e `web` (/painel). Papéis: dona, profissional (só os próprios clientes), recepcao (sem dados de saúde), cliente.
- Textos de saúde ficam cifrados com a APP_KEY: perder a chave é perder os dados. Vídeos e documentos só saem por MidiaController.
- O visual adapta peças do 21st.dev (glassy-dashboard, seletor de horários, Magic UI). Logo é provisória até a clínica autorizar.
- Corpo 3D próprio (sem biblioteca nem modelo de terceiros): public/js/corpo3d.js (`Corpo.montar`, poses e exercícios em `E`) lê public/3d/corpo.bin, gerado por `node ../ferramentas/corpo/gerar.mjs`. Na tela: `<div data-corpo="ponte">` com altura no CSS. Notas de dor pintadas: `<div data-dor='{"joelho_d":3}'>`. Exercício novo = entrada em `E` + linha no seeder com o mesmo `desenho`.
- Câmera que conta (public/js/camera.js + public/camera, MediaPipe guardado aqui, ver public/camera/LEIA.md): ângulos e limites em `REGRAS`, por `desenho`. Não atende gato, rolar, panturrilha nem exercícios com vídeo. Vídeo nunca sai do aparelho; o banco só guarda treinos.camera (total). Teste da contagem: `node ../ferramentas/camera/testar.mjs`.
- Medir movimento (public/js/medir.js): o sensor do celular só funciona em https; no endereço local vale a barra do boneco.
- Responder em português simples.

## Visual (azul, inspirado no "Prime App")
- Cores e peças em `public/css/base.css` (variáveis no `:root`, `.q`, `.vai-linha`, `.abas`, `.selo`); cliente em `app.css`, painel em `painel.css`. Letra Archivo (larga nos títulos). Laranja só para pendência e músculo aceso.
- Cliente: `.faixa` azul + `.conteudo` por cima; menu Início, Agenda, Treino, Corpo, Perfil. Corpo tem abas (corpo, medir, jornada) e a Agenda usa `?aba=marcar|feitas`.
- Painel: menu lateral com nomes; ficha do cliente em abas (`role=tablist`, função no fim de `comum.js`).
- Mudou css, js ou letra: suba o número do cache em `public/sw.js`. A foto do celular na entrada é `public/img/app.webp`.
- O visual verde anterior está em `../copia-visual-verde/`.

## Novidades de 16/12/2026
- Biblioteca: `config/exercicios.php` (65; chave = desenho do corpo3d.js) → `Exercicio::importar()`. Textos, níveis e `config/sugestoes.php` A VALIDAR pelo responsável técnico.
- Cliente: `ProgressoController` (fim do treino, /app/diario metas e marcos, /app/conquistas, /app/retrospectiva, /app/pausa, /app/dicas, /app/duvida/{exercicio}). Painel: `AcompanharController` (/painel/videos, /painel/dicas, /painel/mes só dona, sugestão em montar treino).
- Regras: `Medalhas` (desafio do mês = ajuste `desafio_dias`, só treino completo conta), `Retrospectiva` (a partir de 3 treinos), `Sugestao` (rascunho, nunca envia sozinho), `Mes`. Listas em `config/novidades.php`.
- Vídeo de dúvida fica em storage privado `duvidas/` e some 30 dias após a resposta (`DuvidaVideo::limpar`, roda ao abrir /painel/videos). Dica só aparece aprovada.
- Movimento: classe `entra` no html só na carga (não repete quando `data-vivo` troca); `data-conta` conta números; `festa()` papel picado; respeita `prefers-reduced-motion`.
- Cópia de antes: `copia-antes-16-12/`.
