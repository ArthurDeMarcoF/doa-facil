# DoaFácil

O DoaFácil é um MVP acadêmico da UNOESC para divulgação de campanhas sociais e gerenciamento de doações. O projeto inclui o ambiente local, uma página inicial em Blade, a base PWA e a modelagem relacional de usuários, instituições, campanhas e doações.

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

## Dados de demonstração

Em um ambiente já configurado, atualize o autoload do Composer e aplique as migrações antes de popular o banco.

```sh
docker compose exec --user www-data app composer dump-autoload
docker compose exec --user www-data app php artisan migrate
docker compose exec --user www-data app php artisan db:seed
```

Com `APP_ENV=local`, o seeder cria uma instituição, uma campanha e exemplos de doações pendente, recebida e cancelada. As contas são `admin@doafacil.test`, `institution@doafacil.test` e `donor@doafacil.test`, todas com a senha local `DoaFacilDemo!2026`. Uma nova execução preserva os registros de demonstração já existentes.

## Autenticação e campanhas públicas

- Use `/login` para entrar com uma conta existente e `/cadastro` para criar uma conta de doador. O login encaminha ao painel do perfil, onde está a opção **Sair**.
- Na página inicial e em `/campanhas`, visitantes podem pesquisar campanhas abertas e vigentes por título ou necessidade e filtrar por instituição ou cidade. Ao selecionar **Registrar doação**, o visitante entra na conta e retorna à campanha.

## Uso no dia a dia

- Rode `docker compose up -d` para retomar o ambiente e `docker compose down` para pará-lo.
- O Docker mantém os dados do MySQL, o armazenamento do Laravel, o cache de inicialização e as dependências do Composer em volumes nomeados. Parar os serviços com `docker compose down` preserva esses dados.
- O MySQL aplica as credenciais do `.env` na primeira inicialização de um volume vazio. Alterações posteriores de senha precisam ser aplicadas também no banco.
- Após a instalação do service worker, a página inicial pode ser aberta offline e exibe um aviso para restabelecer a conexão e consultar as campanhas disponíveis. Navegadores compatíveis também podem instalar o DoaFácil a partir de `localhost` ou de uma origem HTTPS.
