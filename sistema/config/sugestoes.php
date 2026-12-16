<?php
// Rascunho de treino por região da dor. É só um ponto de partida para o profissional. A VALIDAR pelo responsável técnico.
$perna = [1 => ['perna', 'chute', 'ponte', 'panturrilha', 'ostra', 'abrir'], 2 => ['sentar', 'ponte', 'agachar', 'pernalado', 'equilibrio', 'alongapanturrilha'], 3 => ['degrau', 'afundo', 'ponteuma', 'passolado', 'equilibrio', 'alongacoxa']];
$lombar = [1 => ['respirar', 'bacia', 'joelho', 'gato', 'joelhoslado', 'ponte'], 2 => ['gato', 'ponte', 'perdigueiro', 'inseto', 'dobradica', 'crianca'], 3 => ['perdigueiro', 'ponteuma', 'pranchalado', 'prancha', 'nadador', 'crianca']];
$ombro = [1 => ['pendulo', 'antebraco', 'remada', 'braco', 'soltarombros', 'bracocruzado'], 2 => ['anjo', 'paredeempurra', 'remada', 'lateral', 'rosca', 'bracocruzado'], 3 => ['empurraalto', 'paredeempurra', 'tricepstras', 'anjo', 'perdigueiro', 'abrirpeito']];
$pescoco = [1 => ['queixo', 'pescocogira', 'pescocolado', 'soltarombros', 'remada'], 2 => ['queixo', 'anjo', 'remada', 'abrirpeito', 'pescocolado'], 3 => ['queixo', 'anjo', 'paredeempurra', 'perdigueiro', 'abrirpeito']];
$quadril = [1 => ['ostra', 'ponte', 'bacia', 'abrir', 'atras', 'joelho'], 2 => ['pernalado', 'coice', 'ponte', 'sentar', 'quatro4', 'frentequadril'], 3 => ['ponteuma', 'passolado', 'afundo', 'coice', 'equilibrio', 'frentequadril']];
$tornozelo = [1 => ['bomba', 'pontape', 'pontasentado', 'panturrilha', 'alongapanturrilha'], 2 => ['panturrilha', 'equilibrio', 'linha', 'sentar', 'alongapanturrilha'], 3 => ['equilibrio', 'degrau', 'passolado', 'panturrilha', 'alongapanturrilha']];
$posterior = [1 => ['ponte', 'calcanhar', 'atrascadeira', 'atras', 'joelho'], 2 => ['ponte', 'dobradica', 'calcanhar', 'coice', 'atrascadeira'], 3 => ['ponteuma', 'dobradica', 'afundo', 'coice', 'atrascadeira']];
return [
    'regioes' => ['joelho' => $perna, 'coxa' => $perna, 'canela' => $tornozelo, 'panturrilha' => $tornozelo, 'pe' => $tornozelo, 'gluteo' => $quadril, 'pelve' => $quadril, 'posterior' => $posterior, 'lombar' => $lombar, 'abdomen' => $lombar,
        'ombro' => $ombro, 'braco' => $ombro, 'antebraco' => $ombro, 'mao' => $ombro, 'peito' => $ombro, 'costas' => $pescoco, 'pescoco' => $pescoco, 'cabeca' => $pescoco],
    'geral' => [1 => ['respirar', 'marcha', 'sentar', 'remada', 'ponte', 'panturrilha'], 2 => ['agachar', 'ponte', 'perdigueiro', 'paredeempurra', 'equilibrio', 'gato'], 3 => ['afundo', 'ponteuma', 'prancha', 'empurraalto', 'passolado', 'crianca']],
    // Palavra escrita em "Restrições e cuidados" => exercícios e posições que saem do rascunho.
    'evitar' => [
        'gestante' => ['posicoes' => ['de bruços', 'deitado'], 'exercicios' => ['abdominal', 'inseto', 'cem', 'pranchalado']],
        'grávida' => ['posicoes' => ['de bruços', 'deitado'], 'exercicios' => ['abdominal', 'inseto', 'cem', 'pranchalado']],
        'agachamento' => ['exercicios' => ['agachar', 'parede', 'afundo', 'degrau']],
        'acima da cabeça' => ['exercicios' => ['empurraalto', 'anjo', 'braco', 'inclinar']],
        'prótese de quadril' => ['exercicios' => ['quatro4', 'borboleta', 'joelho', 'frentequadril']],
        'pressão alta' => ['exercicios' => ['prancha', 'pranchalado', 'pranchajoelho', 'cem']],
        'osteoporose' => ['exercicios' => ['abdominal', 'rolar', 'cem', 'girar', 'joelhoslado']],
        'tontura' => ['exercicios' => ['pescocogira', 'pescocolado', 'linha', 'equilibrio']],
    ],
];
