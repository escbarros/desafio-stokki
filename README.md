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
| `docker/` | Configurações do nginx, PHP, supervisor e Postgres usadas pelos containers |
| `docs/` | Diagramas da arquitetura e do banco |

## Como rodar


| Container | Função |
| --- | --- |
| `web` | nginx + PHP-FPM, serve o painel e a API na porta 8080 |
| `worker` | fila  |
| `postgres` | Banco de dados  |
| `redis` | Fila, cache e sessão |

Na primeira vez:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec web composer install
docker compose exec web php artisan key:generate
docker compose exec web php artisan migrate --seed
```

Depois disso:

| Endereço | O que abre |
| --- | --- |
| http://localhost:8080 | Painel |
| http://localhost:8080/api/v1 | API |

Para parar: `docker compose down`. Para apagar também os dados do banco: `docker compose down -v`.

## Como rodar os testes

Os testes usam o banco `stokki_test` e o Redis do Compose, então os containers precisam estar de pé:

```bash
docker compose exec web php artisan test
```

