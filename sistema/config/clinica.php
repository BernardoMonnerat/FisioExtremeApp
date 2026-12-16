<?php
// Regras da clínica. Os valores marcados com (A CONFIRMAR) são suposições da demonstração.
return [
    'nome' => 'Fisio Xtreme',
    'cidade' => 'Cantagalo, RJ',
    'whatsapp' => '5522997259897',
    'mapa' => 'https://www.google.com/maps/search/?api=1&query=Fisio+Xtreme+Cantagalo+RJ',
    'demo' => (bool) env('DEMO', false),

    'turnos' => [[8, 12], [13, 19]],      // A CONFIRMAR: horas de atendimento, segunda a sexta
    'salas' => ['Sala 1', 'Sala 2', 'Estúdio'], // A CONFIRMAR: nomes das salas, usados na chamada da TV
    'agendar_antes_horas' => 3,           // A CONFIRMAR: a página pública só oferece horários depois disso
    'agendar_dias' => 21,                 // até quantos dias à frente a página pública mostra
    'remarcar_ate_horas' => 12,           // A CONFIRMAR: depois disso, só pelo WhatsApp
    'ofertas_por_vaga' => 3,              // quantas pessoas da lista recebem a mesma vaga

    // A VALIDAR pelo responsável técnico da clínica.
    'dor_alta' => 7,                      // nota que sempre avisa a equipe
    'dor_subiu' => 3,                     // aumento em relação à última nota que avisa a equipe
    'dias_sem_treino' => 7,
    'dias_sumido' => 21,

    'versao_leve' => [4, 6],              // A CONFIRMAR com o responsável técnico: com essa nota antes de começar, o app oferece metade das séries; acima disso não treina
    'jornada_dor' => 3,
    'jornada_treinos' => 12,
    // Movimentos que o cliente mede em casa. Metas A CONFIRMAR com o responsável técnico, são gerais: o profissional ajusta o que vale para cada pessoa.
    'movimentos' => [
        'joelho' => ['nome' => 'Dobrar o joelho', 'meta' => 120, 'max' => 145, 'onde' => 'na frente da canela', 'como' => 'Sente na cadeira com a perna esticada. Encoste o celular na canela, toque em Começar e dobre o joelho até onde for confortável.', 'regioes' => ['joelho', 'coxa', 'canela', 'panturrilha', 'pe']],
        'ombro' => ['nome' => 'Elevar o braço', 'meta' => 160, 'max' => 180, 'onde' => 'na palma da mão', 'como' => 'Em pé, braço solto ao lado do corpo e celular na mão. Toque em Começar e suba o braço esticado à frente.', 'regioes' => ['ombro', 'braco', 'antebraco', 'mao', 'pescoco', 'costas']],
        'quadril' => ['nome' => 'Elevar a perna esticada', 'meta' => 75, 'max' => 110, 'onde' => 'em cima da coxa', 'como' => 'Deite de costas com as pernas esticadas. Encoste o celular na coxa, toque em Começar e suba a perna sem dobrar.', 'regioes' => ['posterior', 'gluteo', 'lombar', 'pelve']],
    ],

    'consentimento_versao' => 'demo-1',

    'regioes' => [
        'cabeca' => 'cabeça', 'pescoco' => 'pescoço', 'peito' => 'peito', 'abdomen' => 'abdômen', 'pelve' => 'pelve',
        'ombro_d' => 'ombro direito', 'ombro_e' => 'ombro esquerdo', 'braco_d' => 'braço direito', 'braco_e' => 'braço esquerdo',
        'antebraco_d' => 'antebraço direito', 'antebraco_e' => 'antebraço esquerdo', 'mao_d' => 'mão direita', 'mao_e' => 'mão esquerda',
        'coxa_d' => 'coxa direita', 'coxa_e' => 'coxa esquerda', 'joelho_d' => 'joelho direito', 'joelho_e' => 'joelho esquerdo',
        'canela_d' => 'canela direita', 'canela_e' => 'canela esquerda', 'pe_d' => 'pé direito', 'pe_e' => 'pé esquerdo',
        'costas' => 'parte alta das costas', 'lombar' => 'lombar', 'gluteo_d' => 'glúteo direito', 'gluteo_e' => 'glúteo esquerdo',
        'posterior_d' => 'parte de trás da coxa direita', 'posterior_e' => 'parte de trás da coxa esquerda',
        'panturrilha_d' => 'panturrilha direita', 'panturrilha_e' => 'panturrilha esquerda',
    ],
];
