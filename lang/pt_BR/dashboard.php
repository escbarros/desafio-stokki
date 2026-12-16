<?php

return [

    'summary' => 'Resumo do dashboard.',
    'timeseries' => 'Série do dashboard.',
    'top_products' => 'Produtos mais vendidos.',
    'top_customers' => 'Clientes que mais compraram.',

    'panel' => [
        'orders_count' => 'Pedidos',
        'revenue_total' => 'Total vendido',
        'average_ticket' => 'Ticket médio',
        'chart_title' => 'Pedidos e total vendido',
        'granularity' => 'Granularidade',
        'granularities' => [
            'day' => 'Dia',
            'week' => 'Semana',
            'month' => 'Mês',
        ],
        'from' => 'De',
        'to' => 'Até',
        'apply' => 'Atualizar',
        'loading' => 'Carregando...',
        'error' => 'Não foi possível carregar os dados do dashboard.',
        'empty' => 'Nenhum pedido no período.',
    ],

    'validation' => [
        'max_range' => [
            'day' => 'O intervalo para a granularidade diária deve ter no máximo 92 dias.',
            'week' => 'O intervalo para a granularidade semanal deve ter no máximo 2 anos.',
            'month' => 'O intervalo para a granularidade mensal deve ter no máximo 5 anos.',
        ],
    ],

];
