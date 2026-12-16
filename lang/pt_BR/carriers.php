<?php

return [

    'validation' => [
        'cnpj' => 'O campo :attribute deve ser um CNPJ válido.',
        'state' => 'O campo :attribute deve ser uma UF válida.',
    ],

    'messages' => [
        'listed' => 'Transportadoras listadas.',
        'found' => 'Transportadora encontrada.',
        'created' => 'Transportadora criada.',
        'reactivated' => 'Transportadora reativada.',
        'updated' => 'Transportadora atualizada.',
        'deleted' => 'Transportadora excluída.',
    ],

    'attributes' => [
        'name' => 'nome',
        'cnpj' => 'CNPJ',
        'zip_code' => 'CEP',
        'state' => 'UF',
        'city' => 'cidade',
        'neighborhood' => 'bairro',
        'street' => 'rua',
        'number' => 'número',
        'complement' => 'complemento',
        'search' => 'busca',
        'cursor' => 'cursor',
        'per_page' => 'itens por página',
    ],

];
