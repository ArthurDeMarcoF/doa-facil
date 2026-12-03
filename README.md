# DoaFácil

O DoaFácil conecta doadores a campanhas de arrecadação de instituições da comunidade. As instituições divulgam os itens de que precisam e confirmam as entregas. Os doadores pesquisam campanhas abertas, registram contribuições de itens e acompanham o recebimento pela plataforma.

O portal público permite buscar campanhas vigentes por título ou necessidade e filtrar os resultados por instituição ou cidade. Cada campanha apresenta os itens solicitados, o período de arrecadação e o contato da instituição.

## Recursos por perfil

| Perfil | Recursos |
| --- | --- |
| Administrador | Cadastra instituições e representantes, gerencia vínculos e permissões de usuários e acompanha campanhas e doações de todas as instituições. |
| Instituição | Atualiza os dados das instituições que representa, publica e gerencia suas campanhas e confirma o recebimento de doações. |
| Doador | Registra contribuições, consulta o comprovante e o histórico e pode cancelar doações pendentes. |

## Tecnologias

- **Aplicação** · PHP 8.4 e Laravel 13, com interfaces em Blade.
- **Infraestrutura** · MySQL 8.4 LTS e Nginx 1.30, orquestrados com Docker Compose. O Composer roda no contêiner PHP e o Nginx serve os arquivos estáticos.
- **PWA** · Manifesto e service worker para instalação em navegadores compatíveis e exibição de um aviso offline quando a navegação perder a conexão. A instalação está disponível em `localhost` ou HTTPS.

## Execução local com Docker

Use Git e Docker com Docker Compose e suporte a contêineres Linux. Na raiz do repositório, copie a configuração local.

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

Com o ambiente em execução, a rota `/up` verifica se o Laravel responde. Para conferir a conexão com o MySQL e o estado das migrações, rode `docker compose exec --user www-data app php artisan migrate:status`. [Abrir o DoaFácil](http://localhost:8080) · [Verificar a aplicação](http://localhost:8080/up)

Se a porta 8080 estiver ocupada, ajuste `APP_PORT` e `APP_URL` no `.env` antes de subir os serviços. Os valores do `.env.example` são destinados ao desenvolvimento local.

### Contas de acesso

Depois de subir o ambiente e rodar o seeder (comandos abaixo), entre em [http://localhost:8080/login](http://localhost:8080/login) com uma das contas:

| Perfil | Nome | E-mail | Senha | O que dá para fazer |
| --- | --- | --- | --- | --- |
| Administrador | Helena Ribeiro | `admin@doafacil.test` | `DoaFacilDemo!2026` | Gerenciar instituições, usuários e representantes, e acompanhar todas as campanhas e doações. |
| Instituição | Mariana Duarte | `institution@doafacil.test` | `DoaFacilDemo!2026` | Publicar e editar campanhas da Associação Comunitária Caminhos do Vale e confirmar o recebimento das doações. |
| Doador | Rafael Nunes | `donor@doafacil.test` | `DoaFacilDemo!2026` | Pesquisar campanhas, registrar doações e acompanhar o status de cada uma. |

Também é possível criar uma nova conta de doador em `/cadastro`.

Para criar esses dados, mantenha `APP_ENV=local` e execute os comandos abaixo em um ambiente já configurado.

```sh
docker compose exec --user www-data app composer dump-autoload
docker compose exec --user www-data app php artisan migrate
docker compose exec --user www-data app php artisan db:seed
```

O seeder cria as três contas, uma instituição, uma campanha e exemplos de doações pendentes, recebidas e canceladas. Execuções posteriores reaproveitam os registros existentes. As contas são exclusivas do ambiente local. O login abre o painel do perfil, com a opção **Sair** no menu da conta. Se você entrar a partir de **Registrar doação**, o portal retorna à campanha selecionada.

### Operação local

- Use `docker compose up -d` para iniciar o ambiente e `docker compose down` para pará-lo. Os volumes nomeados preservam os dados do MySQL, o armazenamento do Laravel, o cache de inicialização e as dependências do Composer.
- O MySQL aplica as credenciais do `.env` na primeira inicialização de um volume vazio. Alterações posteriores de senha precisam ser aplicadas também no banco.

## Estrutura do repositório

| Diretório | Conteúdo |
| --- | --- |
| `app/` | Controladores, modelos, policies e serviços. |
| `routes/` | Rotas públicas e autenticadas. |
| `resources/views/` | Páginas, layouts e componentes Blade. |
| `database/` | Migrações e dados de demonstração. |
| `public/` | CSS, JavaScript, ícones, manifesto e service worker. |
| `docker/` | Imagem PHP e configuração do Nginx. |
| `docs/` | Relatório de auditoria e roteiro de testes manuais. |

## Segurança

- As policies e gates do Laravel controlam o acesso por perfil, vínculo institucional e titularidade do registro.
- As operações de escrita por formulário usam proteção CSRF. O login tem limites de tentativas por IP e por combinação de e-mail e IP.
- As senhas são armazenadas em hash. O backend valida dados e uploads, e o service worker armazena apenas recursos públicos previstos para o aviso offline.

O relatório documenta os controles verificados e a configuração de HTTPS. [Auditoria técnica](docs/AUDITORIA_FINAL.md)

## Autor

[Arthur De Marco Faggion](https://github.com/ArthurDeMarcoF)
