<?php

return [

    'summary' => 'Resumo do dashboard.',
    'timeseries' => 'Série do dashboard.',

    'validation' => [
        'max_range' => [
            'day' => 'O intervalo para a granularidade diária deve ter no máximo 92 dias.',
            'week' => 'O intervalo para a granularidade semanal deve ter no máximo 2 anos.',
            'month' => 'O intervalo para a granularidade mensal deve ter no máximo 5 anos.',
        ],
    ],

];
