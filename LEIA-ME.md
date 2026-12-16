# Aplicativo Fisio Xtreme (demonstração)

**Abrir:** `~/fisioxtreme-app/scripts/abrir.sh`. **Fechar:** `~/fisioxtreme-app/scripts/fechar.sh`. Endereço: http://localhost:8100

## Roteiro para mostrar à Inglid (5 minutos)
Clique em **Abrir a tela dividida** e depois em **Recomeçar do zero**.
1. **Encaixe:** no painel, em Meu dia, linha das 17:00 (Marcos), toque em Mudar e em "Desmarcar e oferecer a vaga". No celular, a vaga aparece para a Lúcia. Aceite e confirme no painel.
2. **Treino guiado:** no celular, toque em Começar, dê a nota 3 e inicie. Aumente o som: a contagem é falada.
3. **Sinal do corpo:** durante o exercício, toque em "Senti dor" e dê nota 8. O app manda parar e o aviso chega ao painel.
4. **Gravar e enviar:** em Clientes, abra a Lúcia, toque em Gravar e enviar e filme. O vídeo entra no treino dela.

5. **Corpo em 3D:** no celular, em Corpo, gire com o dedo e toque onde dói. Depois abra "Medir meu movimento" e arraste a barra.
6. **Evolução:** mostra o caminho até o objetivo e o corpo antes e agora.
7. **Radar (só a dona vê):** horários livres, quem pode estar parando, com mensagem pronta, e a queda da dor.
8. **Montar treino:** na ficha da Lúcia, toque em um músculo do corpo e aparecem só os exercícios dele.
9. **Câmera que conta:** no treino, toque em "Contar com a câmera". Deixe o corpo inteiro aparecer, de lado, a uns 3 passos. Neste computador ela usa a webcam.

### Recepção e direção
10. **Página de agendamento:** abra http://localhost:8100/agendar e peça um horário. Em Interessados, toque em "Aceitar ou mudar", ponha um e-mail e aceite: a pessoa vira cliente e o horário entra na agenda.
11. **Mensagens:** lembretes, atrasos de pagamento, aniversários e quem sumiu, com o texto pronto. Ninguém recebe nada sozinho.
12. **TV da recepção:** em Meu dia, abra "TV da recepção" e toque em Começar com som. Num horário de hoje: Mudar, Chegou, escolha a sala e Chamar na TV. Só funciona com horários do próprio dia.
13. **Ficha da Lúcia:** fotos antes e depois, pacotes e pagamentos, relatório e declaração para imprimir.
14. **Clínica (só a dona):** horários de cada profissional, Pix, link do Google, textos e quem abriu as fichas.

## Antes de usar com clientes de verdade
- Preencher em Clínica: chave Pix, link do Google e horários de cada profissional. Confirmar os nomes das salas (config/clinica.php).
- Dizer quais profissionais fazem quais serviços: hoje a página oferece o primeiro que estiver livre, e a recepção troca ao aceitar.
- Testar um Pix de valor baixo com a chave verdadeira. O sistema não sabe sozinho quando o Pix caiu: a recepção marca Recebi.
- Confirmar horários, serviços, regra de remarcação e registro profissional.
- Responsável técnico: validar limites de dor, versão leve, metas em graus, textos, exercícios e modelos.
- Advogado: revisar a autorização de uso de dados.
- Hospedagem com endereço seguro (https), cópia de segurança diária, DEMO desligado e senhas reais.
- A câmera que conta foi testada com o boneco em vídeo, não com pessoas: testar com gente de verdade, roupas e luz diferentes. No celular, também precisa do endereço https.
- Medir com o sensor do celular precisa do endereço https; até lá, usa-se a barra do boneco.
- Ainda não existe: aviso no celular com o app fechado, troca de senha e envio automático por WhatsApp.
