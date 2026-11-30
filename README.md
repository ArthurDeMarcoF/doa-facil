# DoaFácil

O DoaFácil é um MVP acadêmico da UNOESC para divulgação de campanhas sociais e gerenciamento de doações. A primeira etapa prepara o ambiente local, a página inicial em Blade e a base PWA.

## Requisitos

- Docker com Docker Compose e suporte a contêineres Linux.
- Git para trabalhar com o repositório.

O ambiente usa PHP 8.4 com Laravel 13, Nginx 1.30 e MySQL 8.4 LTS. O Composer roda no contêiner PHP, e o Nginx serve o CSS e o JavaScript diretamente.

## Primeira execução

Na raiz do repositório, copie o arquivo de configuração.

```powershell
Copy-Item .env.example .env
```

No Bash, use `cp .env.example .env`. Em seguida, execute os comandos abaixo.

```sh
docker compose up -d --build
docker compose exec --user www-data app composer install
docker compose exec app php artisan key:generate
docker compose exec --user www-data app php artisan migrate
```

Abra [http://localhost:8080](http://localhost:8080). A rota [`/up`](http://localhost:8080/up) verifica se o Laravel responde. Para conferir a conexão com o MySQL e o estado das migrações, rode `docker compose exec --user www-data app php artisan migrate:status`.

Se a porta 8080 estiver ocupada, ajuste `APP_PORT` e `APP_URL` no `.env` antes de subir os serviços. Os valores do `.env.example` são destinados ao desenvolvimento local.

## Uso no dia a dia

- Rode `docker compose up -d` para retomar o ambiente e `docker compose down` para pará-lo.
- O Docker mantém os dados do MySQL, o armazenamento do Laravel, o cache de inicialização e as dependências do Composer em volumes nomeados. Parar os serviços com `docker compose down` preserva esses dados.
- O MySQL aplica as credenciais do `.env` na primeira inicialização de um volume vazio. Alterações posteriores de senha precisam ser aplicadas também no banco.
- Após o primeiro acesso online, a página inicial pode ser aberta offline quando o navegador concluir a instalação do service worker. Navegadores compatíveis também podem instalar o DoaFácil a partir de `localhost` ou de uma origem HTTPS.
