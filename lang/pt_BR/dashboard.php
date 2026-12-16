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
        'period' => 'Período',
        'presets' => [
            '7d' => '7 dias',
            '30d' => '30 dias',
            '90d' => '90 dias',
            '12m' => '12 meses',
            'all' => 'Tudo',
        ],
        'all_time' => 'Todo o período',
        'top_products' => 'Produtos mais vendidos',
        'top_customers' => 'Clientes que mais compraram',
        'product' => 'Produto',
        'customer' => 'Cliente',
        'quantity' => 'Quantidade',
        'revenue' => 'Faturamento',
        'search_products' => 'Buscar produto',
        'search_customers' => 'Buscar cliente',
        'previous' => 'Anterior',
        'next' => 'Próxima',
        'page_of' => 'Página :page de :last (:total)',
        'empty_ranking' => 'Nenhum resultado no período.',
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
