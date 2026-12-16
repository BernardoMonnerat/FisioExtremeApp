<?php
return [
    'desafio_dias' => 12, // dias de treino no mês; a dona muda em Clínica
    // O que a pessoa pode ter percebido no fim do treino. Só o que ela mesma sente; não é avaliação clínica.
    'areas' => [
        'treino' => ['nome' => 'No treino', 'icone' => 'dumbbell', 'opcoes' => ['Fiz com menos esforço', 'Consegui fazer todas as séries', 'Aguentei mais tempo', 'Fiquei mais firme', 'Precisei de menos apoio']],
        'corpo' => ['nome' => 'No corpo', 'icone' => 'person-standing', 'opcoes' => ['Corpo mais solto', 'Me sinto mais forte', 'Alcancei mais longe', 'Menos inchaço', 'Postura melhor']],
        'dor' => ['nome' => 'Na dor', 'icone' => 'activity', 'opcoes' => ['Doeu menos hoje', 'Passei o dia sem dor', 'A dor passou mais rápido', 'Precisei de menos remédio']],
        'vida' => ['nome' => 'No dia a dia', 'icone' => 'house', 'opcoes' => ['Dormi melhor', 'Subi a escada com facilidade', 'Caminhei mais', 'Tive mais disposição', 'Voltei a fazer algo que tinha parado']],
    ],
    'esforco' => ['facil' => 'Fácil', 'bom' => 'Bom', 'dificil' => 'Difícil'],
    'metas' => ['Subir a escada sem parar', 'Brincar no chão com as crianças', 'Caminhar 30 minutos', 'Dormir a noite toda', 'Carregar as compras', 'Trabalhar sem dor', 'Voltar a praticar meu esporte', 'Me vestir sem ajuda'],
    // [nome, como se ganha, ícone]
    'medalhas' => [
        'primeiro' => ['Primeiro treino', 'Faça o primeiro treino em casa', 'flag'],
        'treinos10' => ['10 treinos', 'Complete 10 treinos', 'dumbbell'],
        'treinos25' => ['25 treinos', 'Complete 25 treinos', 'dumbbell'],
        'treinos50' => ['50 treinos', 'Complete 50 treinos', 'dumbbell'],
        'semana3' => ['Semana firme', 'Treine em 3 dias da mesma semana', 'calendar-days'],
        'semanas4' => ['Um mês de constância', 'Treine toda semana, por 4 semanas', 'repeat'],
        'desafio' => ['Desafio do mês', 'Cumpra o desafio de um mês', 'star'],
        'hora' => ['1 hora de movimento', 'Some 60 minutos de treino', 'timer'],
        'medida' => ['Primeira medida', 'Meça seu movimento', 'ruler'],
        'graus10' => ['10 graus a mais', 'Ganhe 10 graus em um movimento', 'angulo'],
        'camera' => ['Olho na câmera', 'Conte 50 repetições com a câmera', 'camera'],
        'marco' => ['Primeiro marco', 'Guarde um marco seu', 'trending-up'],
        'meta' => ['Meta de vida', 'Alcance uma meta sua', 'heart-pulse'],
        'pausa' => ['Pausa em dia', 'Faça 5 pausas de 3 minutos', 'clock'],
    ],
];
