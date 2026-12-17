# Desafio Stokki: gestão de pedidos

Aplicação Laravel para gerenciar os pedidos de uma loja de informática, com painel AdminLTE, API REST e exportação CSV assíncrona, preparada para mais de 1 milhão de pedidos.


## Stack

| Item | Versão |
| --- | --- |
| PHP | 8.5 |
| Laravel | 13 |
| PostgreSQL | 17 |
| Redis | 7 |
| AdminLTE | 4 |

## O que foi feito

- **Painel AdminLTE** com menu Dashboard, Pedidos e Transportadoras.
- **Dashboard**: quantidade de pedidos, total vendido, ticket médio e gráfico de pedidos e faturamento por dia, semana ou mês, com filtro de datas.
- **Pedidos**: CRUD com 50 itens por página, busca por nome do cliente, total calculado automaticamente (preço do produto × quantidade) e exportação CSV.
- **Transportadoras**: CRUD com CNPJ validado e endereço preenchido pelo CEP via ViaCEP.
- **Exportação CSV assíncrona**: o pedido de exportação vira um job na fila, que escreve o arquivo em lotes e entrega um link de download temporário. Exportações iguais sem mudança nos dados são reaproveitadas.
- **API REST** em `/api/v1`: listar, consultar e criar pedidos; CRUD de transportadoras; métricas do dashboard; exportações; consulta de CEP.
- **MCP** em `/mcp` para consultar e criar pedidos e ver métricas a partir de um assistente.
- **Desempenho com 1 milhão de pedidos**: paginação por cursor, índices compostos para a busca por cliente e para os filtros de data, e cache das métricas no Redis, invalidado a cada escrita.
- **Qualidade**: testes com PHPUnit, Pint e Larastan rodando no GitHub Actions a cada pull request.

## Endpoints da API

| Método | Rota | Descrição |
| --- | --- | --- |
| GET | `/api/v1/orders` | Lista pedidos (`search`, `per_page`, `cursor`) |
| GET | `/api/v1/orders/{id}` | Consulta um pedido |
| POST | `/api/v1/orders` | Cria um pedido |
| PUT/DELETE | `/api/v1/orders/{id}` | Atualiza ou exclui um pedido |
| GET/POST/PUT/DELETE | `/api/v1/carriers` | CRUD de transportadoras |
| GET | `/api/v1/customers`, `/api/v1/products` | Listas para os selects |
| GET | `/api/v1/dashboard/summary`, `/api/v1/dashboard/timeseries` | Métricas do dashboard |
| GET/POST | `/api/v1/exports`, `/api/v1/exports/{id}` | Cria e acompanha exportações CSV |
| GET | `/api/v1/zip-codes/{cep}` | Consulta de CEP (ViaCEP) |

Todas as respostas seguem o envelope `{code, message, data, error, meta}`.

A documentação interativa (OpenAPI, gerada pelo Scramble a partir das rotas, Form Requests e API Resources) fica em http://localhost:8080/docs/api, e o documento OpenAPI em `/docs/api.json`.

## MCP

A aplicação expõe um servidor MCP em `POST /mcp` para consultar pedidos e métricas a partir de um assistente como o Claude.

| Tool | Descrição |
| --- | --- |
| `search-orders` | Lista pedidos por nome do cliente, cliente ou transportadora, com cursor e total |
| `get-order` | Consulta um pedido por ID |
| `create-order` | Cria um pedido, com total calculado pelo preço e quantidade |
| `get-dashboard-summary` | Total de pedidos, faturamento e ticket médio |
| `get-top-products`, `get-top-customers` | Rankings por período, com busca, ordenação e paginação |

Para usar no Claude Code com os containers de pé:

```bash
claude mcp add --transport http --scope user stokki http://localhost:8080/mcp
```

## Estrutura do repositório

| Pasta | Conteúdo |
| --- | --- |
| `app/`, `config/`, `database/`, `routes/`, `resources/`, `tests/` | Aplicação Laravel |
| `docker/` | Configurações do nginx, PHP, supervisor e Postgres usadas pelos containers |
| `docs/` | Diagramas da arquitetura e do banco |

## Como rodar

Pré-requisito: Docker com Docker Compose.

| Container | Função |
| --- | --- |
| `web` | nginx + PHP-FPM, serve o painel e a API na porta 8080 |
| `worker` | Processa a fila (exportações CSV) |
| `postgres` | Banco de dados |
| `redis` | Fila, cache e sessão |

Na primeira vez:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec web composer install
docker compose exec web php artisan key:generate
docker compose exec -u www-data web php artisan migrate --seed
```

O seed cria clientes, produtos, transportadoras e 1 milhão de pedidos distribuídos nos últimos dois anos; leva cerca de 20 segundos.

Depois disso:

| Endereço | O que abre |
| --- | --- |
| http://localhost:8080 | Painel |
| http://localhost:8080/api/v1 | API |
| http://localhost:8080/mcp | Servidor MCP |
| http://localhost:8080/docs/api | Documentação da API |

Para parar: `docker compose down`. Para apagar também os dados do banco: `docker compose down -v`.

## Como rodar os testes

Os testes usam o banco `stokki_test` e o Redis do Compose, então os containers precisam estar de pé:

```bash
docker compose exec web php artisan test
```

