# Desafio Stokki: gestão de pedidos

Aplicação Laravel para gerenciar os pedidos de uma loja de informática, com painel AdminLTE, API REST e exportação CSV assíncrona, preparada para mais de 1 milhão de pedidos.

> Em desenvolvimento. Este README será completado ao final do projeto.

## Stack

| Item | Versão |
| --- | --- |
| PHP | 8.5 |
| Laravel | 13 |
| PostgreSQL | 17 |
| Redis | 7 |
| AdminLTE | 4 |

## Estrutura do repositório

| Pasta | Conteúdo |
| --- | --- |
| `app/`, `config/`, `database/`, `routes/`, `resources/`, `tests/` | Aplicação Laravel |
| `docs/` | Diagramas da arquitetura e do banco |

## Qualidade

| Comando | O que faz |
| --- | --- |
| `vendor/bin/pint` | Formata o código (preset Laravel) |
| `vendor/bin/phpstan analyse` | Análise estática com Larastan, nível 5 |
| `php artisan test` | Testes unitários e de integração |
