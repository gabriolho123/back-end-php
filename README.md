# API Petshop - PHP 8 Puro + PostgreSQL

Projeto de API REST para sistema de Petshop desenvolvido em **PHP puro** (sem frameworks) e **PostgreSQL**, ideal para disciplina de Programação Backend em ADS.

## Objetivos de Aprendizado

- Estruturação de projeto PHP seguindo boas práticas
- API RESTful com métodos HTTP corretos
- Conexão PDO com PostgreSQL
- Versionamento de API (`/v1`)
- Respostas em JSON

## Requisitos

- **PHP 8.1+** com extensões: `pdo`, `pdo_pgsql`, `json`
- **PostgreSQL**
- Composer (opcional, para autoload)

## Estrutura do Projeto

```
projeto back end/
├── config/           # Configurações
│   ├── database.php  # Conexão PostgreSQL
│   └── env.php       # Carregador de .env
├── routes/
│   ├── api.php           # Documentação das rotas
│   └── script_banco.sql  # Schema do banco (executar no PostgreSQL)
├── public/               # Ponto de entrada
│   ├── index.php         # Entry point da API
│   └── .htaccess         # Rewrite para Apache
├── src/
│   ├── Controllers/  # Controllers REST
│   ├── Database/     # Conexão PDO
│   └── Router.php    # Roteador HTTP
├── router.php        # Para servidor embutido PHP
├── .env              # Variáveis de ambiente
└── composer.json
```

## Rotas da API (prefixo /v1)

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | /v1/racas | Listar raças |
| POST | /v1/racas | Criar raça |
| GET | /v1/racas/{id} | Ver raça |
| PUT/PATCH | /v1/racas/{id} | Atualizar raça |
| DELETE | /v1/racas/{id} | Excluir raça |

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | /v1/clientes | Listar clientes |
| POST | /v1/clientes | Criar cliente |
| GET | /v1/clientes/{id} | Ver cliente |
| PUT/PATCH | /v1/clientes/{id} | Atualizar cliente |
| DELETE | /v1/clientes/{id} | Excluir cliente |

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | /v1/animais | Listar animais |
| POST | /v1/animais | Criar animal |
| GET | /v1/animais/{id} | Ver animal |
| PUT/PATCH | /v1/animais/{id} | Atualizar animal |
| DELETE | /v1/animais/{id} | Excluir animal |

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | /v1/servicos | Listar serviços |
| POST | /v1/servicos | Criar serviço |
| GET | /v1/servicos/{id} | Ver serviço |
| PUT/PATCH | /v1/servicos/{id} | Atualizar serviço |
| DELETE | /v1/servicos/{id} | Excluir serviço |

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | /v1/agendamentos | Listar agendamentos |
| POST | /v1/agendamentos | Criar agendamento |
| GET | /v1/agendamentos/{id} | Ver agendamento |
| PUT/PATCH | /v1/agendamentos/{id} | Atualizar agendamento |
| DELETE | /v1/agendamentos/{id} | Excluir agendamento |

## Padrões Aplicados

- ✅ **Prefixo /v1** – versionamento da API
- ✅ **RESTful** – recursos nomeados no plural (racas, clientes, animais...)
- ✅ **Métodos HTTP** – GET, POST, PUT, PATCH, DELETE
- ✅ **Respostas JSON** – Content-Type: application/json
- ✅ **Route Model Binding** – IDs passados aos controllers (equivalente conceitual)
