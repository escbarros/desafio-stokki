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

    'panel' => [
        'search_placeholder' => 'Buscar por nome ou CNPJ',
        'search' => 'Buscar',
        'clear' => 'Limpar',
        'new' => 'Nova transportadora',
        'edit_title' => 'Editar transportadora',
        'new_title' => 'Nova transportadora',
        'empty' => 'Nenhuma transportadora encontrada.',
        'actions' => 'Ações',
        'edit' => 'Editar',
        'delete' => 'Excluir',
        'confirm_delete' => 'Excluir a transportadora :name?',
        'save' => 'Salvar',
        'cancel' => 'Cancelar',
        'previous' => 'Anterior',
        'next' => 'Próxima',
        'columns' => [
            'name' => 'Nome',
            'cnpj' => 'CNPJ',
            'zip_code' => 'CEP',
            'location' => 'Cidade/UF',
        ],
        'zip_lookup' => [
            'loading' => 'Buscando endereço...',
            'not_found' => 'CEP não encontrado. Preencha o endereço manualmente.',
            'failed' => 'Não foi possível consultar o CEP. Preencha o endereço manualmente.',
        ],
    ],

];
