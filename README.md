<div align="center">

<img src="public/icons/icon-192.png" alt="DoaFácil" width="96" height="96">

# DoaFácil

**Conectando doadores a causas da sua comunidade.**

Plataforma web para divulgação de campanhas solidárias e gestão de doações de itens físicos.

**Aplicação publicada:** [https://doafacil.35-209-22-105.sslip.io](https://doafacil.35-209-22-105.sslip.io)

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![PWA](https://img.shields.io/badge/PWA-ready-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white)
![Google Cloud](https://img.shields.io/badge/Google_Cloud-Compute_Engine-4285F4?style=for-the-badge&logo=googlecloud&logoColor=white)

[Sobre](#-sobre) •
[Funcionalidades](#-funcionalidades) •
[Como executar](#-como-executar) •
[Contas de acesso](#-contas-de-acesso) •
[API REST](#-api-rest) •
[Produção](#-produção) •
[Documentação acadêmica](#-documentação-acadêmica) •
[Tecnologias](#%EF%B8%8F-tecnologias) •
[Segurança](#-segurança) •
[Autor](#-autor)

</div>

---

## 💚 Sobre

O **DoaFácil** aproxima quem quer ajudar de quem precisa. Instituições da comunidade publicam campanhas com os itens de que precisam, e os doadores encontram essas campanhas, registram o que vão doar e acompanham a entrega até a confirmação.

- 🔎 **Encontre uma campanha** — busque por título ou item necessário e filtre por instituição ou cidade.
- 🎁 **Registre sua doação** — informe o item, a quantidade e a unidade em poucos passos, sem taxas.
- ✅ **Acompanhe a entrega** — a instituição confirma o recebimento e o status é atualizado no seu painel.

---

## ✨ Funcionalidades

### Por perfil

| Perfil | O que pode fazer |
| :--- | :--- |
| 🛡️ **Administrador** | Cadastra instituições e representantes, gerencia perfis, vínculos e situação dos usuários e acompanha campanhas e doações de toda a plataforma. |
| 🏢 **Instituição** | Atualiza os dados das instituições que representa, publica e edita campanhas com capa e galeria de imagens e confirma o recebimento das doações. |
| 🙋 **Doador** | Pesquisa campanhas, registra doações, consulta o histórico e cancela doações ainda pendentes. |

### Da plataforma

- 📊 **Painel por perfil** com indicadores, doações recentes e atalhos.
- 🖼️ **Campanhas com capa e galeria** de até 8 imagens, com visualização em tela cheia.
- 👤 **Meu perfil** com foto, dados pessoais e troca de senha.
- 🌗 **Tema claro e escuro**, automático ou escolhido nas preferências.
- 📱 **Layout responsivo** do celular a monitores largos.
- 📲 **PWA** instalável (opção **Instalar aplicativo** no portal), com aviso de conexão quando estiver offline.
- 🔌 **API REST v1** para consultar campanhas e instituições públicas.
- 🚧 **Páginas de erro personalizadas** (403, 404, 419, 429, 500 e 503).

---

## 🚀 Como executar

### Pré-requisitos

- [Git](https://git-scm.com/)
- [Docker](https://www.docker.com/) com Docker Compose

### Passo a passo

**1. Clone o repositório e entre na pasta**

```sh
git clone https://github.com/ArthurDeMarcoF/doa-facil.git
cd doa-facil
```

**2. Crie o arquivo de configuração**

```sh
# Linux, macOS ou Git Bash
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env
```

**3. Suba o ambiente e prepare a aplicação**

```sh
docker compose up -d --build
docker compose exec --user www-data app composer install
docker compose exec app php artisan key:generate
docker compose exec --user www-data app php artisan migrate
```

**4. Popule o banco com os dados iniciais**

```sh
docker compose exec --user www-data app php artisan db:seed
```

> [!NOTE]
> O seeder cria as contas de acesso, uma instituição, uma campanha e exemplos de doações pendentes, recebidas e canceladas. Ele pode ser executado novamente sem duplicar registros. Mantenha `APP_ENV=local` no `.env`.

**5. Acesse**

| Endereço | Descrição |
| :--- | :--- |
| [http://localhost:8080](http://localhost:8080) | Página inicial |
| [http://localhost:8080/login](http://localhost:8080/login) | Login |
| [http://localhost:8080/up](http://localhost:8080/up) | Verificação de saúde da aplicação |

> [!TIP]
> Se a porta `8080` estiver ocupada, altere `APP_PORT` e `APP_URL` no `.env` antes de subir os serviços.

<details>
<summary><strong>Comandos úteis</strong></summary>

<br>

| Ação | Comando |
| :--- | :--- |
| Iniciar o ambiente | `docker compose up -d` |
| Parar o ambiente | `docker compose down` |
| Ver o estado das migrações | `docker compose exec --user www-data app php artisan migrate:status` |
| Ver os logs | `docker compose logs -f app` |

Os volumes do Docker preservam os dados do MySQL, os arquivos enviados e as dependências do Composer entre reinicializações. O MySQL aplica as credenciais do `.env` apenas na primeira inicialização de um volume vazio.

</details>

---

## 🔑 Contas de acesso

Depois de rodar o seeder, entre em [http://localhost:8080/login](http://localhost:8080/login) com uma das contas abaixo.

| Perfil | Nome | E-mail | Senha |
| :--- | :--- | :--- | :--- |
| 🛡️ Administrador | Admin | `admin@doafacil.test` | `DoaFacilDemo!2026` |
| 🏢 Instituição | Instituição | `institution@doafacil.test` | `DoaFacilDemo!2026` |
| 🙋 Doador | Doador | `donor@doafacil.test` | `DoaFacilDemo!2026` |

A conta de instituição representa a **Associação Comunitária Caminhos do Vale**. Também é possível criar uma nova conta de doador em [`/cadastro`](http://localhost:8080/cadastro).

> [!IMPORTANT]
> Essas credenciais são destinadas apenas ao ambiente local.

---

## 🔌 API REST

A API pública usa os mesmos dados MySQL do portal e responde em JSON. As listagens têm pesquisa, filtros e paginação.

| Método | Endpoint |
| :--- | :--- |
| `GET` | `/api/v1/campanhas` |
| `GET` | `/api/v1/campanhas/{id}` |
| `GET` | `/api/v1/instituicoes` |
| `GET` | `/api/v1/instituicoes/{id}` |

Exemplo local `http://localhost:8080/api/v1/campanhas?search=arroz&per_page=2`. [Parâmetros, respostas e demonstração no Insomnia](docs/API.md)

## 🌐 Produção

O DoaFácil está publicado no **Google Cloud Platform** em [https://doafacil.35-209-22-105.sslip.io](https://doafacil.35-209-22-105.sslip.io).

| Item | Valor |
| :--- | :--- |
| Serviço | Compute Engine, instância `doafacil`, região `us-central1` (Iowa), zona `us-central1-f` |
| Máquina | `e2-medium`: 2 vCPUs compartilhadas e 4 GB de memória |
| Sistema e disco | Ubuntu 24.04 LTS Minimal e disco permanente padrão de 30 GB |
| Contêineres | Docker Engine 29.10.2 e Docker Compose 5.8.1 |
| Pilha | Caddy (HTTPS e proxy reverso), Nginx, Laravel 13 com PHP 8.4 e MySQL 8.4 |
| DNS | sslip.io |
| Custeio | Créditos de avaliação gratuita do Google Cloud |

A configuração independente em `compose.prod.yaml` usa o Caddy para receber as conexões HTTPS, o Nginx para servir os arquivos públicos e o Laravel/PHP-FPM e o MySQL em redes internas. Banco, uploads e certificados usam volumes persistentes.

**Verificado na implantação** (informado pelo responsável): build das três imagens de produção, quatro contêineres `healthy`, migrations aplicadas, página inicial, login e API com HTTP 200 (a API com JSON), certificado HTTPS funcionando e acesso pelo navegador. Um HTTP 500 inicial foi causado pela falta da tabela `sessions` e corrigido por migration.

**Ainda pendente na URL publicada:** login com contas dos três perfis, dados de demonstração, API com registros, responsividade nas cinco larguras e instalação do PWA em dispositivo físico.

[Infraestrutura implantada](docs/infraestrutura/infraestrutura-gcp.md) · [Guia de publicação, dados fictícios e backup](docs/DEPLOY.md)

## 📲 Instalação do PWA

Abra o portal em HTTPS, em [https://doafacil.35-209-22-105.sslip.io](https://doafacil.35-209-22-105.sslip.io), ou em `localhost` para ensaio no desktop. Quando o navegador permite, o botão discreto **Instalar aplicativo** aparece no rodapé do portal e no menu do painel, e não aparece com o app já instalado. No Chrome para Android, use esse botão ou a opção de instalação do menu. No Safari para iOS, use **Compartilhar → Adicionar à Tela de Início** e habilite **Abrir como App da Web** quando disponível. Reabra pelo ícone **DoaFácil**. A instalação em dispositivos físicos ainda não foi testada. [Instalação, cache e comportamento offline](docs/PWA.md) · [Demonstração da responsividade](docs/RESPONSIVIDADE.md)

## 🎓 Documentação acadêmica

| Entrega | Evidência |
| :--- | :--- |
| 1 · Proposta e infraestrutura | [UML de pacotes](docs/diagramas/uml-pacotes.png), [implantação](docs/diagramas/implantacao.png), [DevOps](docs/diagramas/devops.png) e [proposta de infraestrutura](docs/infraestrutura/infraestrutura-deploy.md), documentos históricos. A [infraestrutura implantada no Google Cloud](docs/infraestrutura/infraestrutura-gcp.md) é a versão atual. |
| 2 · MVP | [Auditoria técnica](docs/AUDITORIA_FINAL.md). |
| 3 · Entrega final | [Matriz acadêmica](docs/ENTREGA_FINAL.md), [arquitetura atual](docs/diagramas/ARQUITETURA_ATUAL.md), [API](docs/API.md) e [roteiro de apresentação](docs/apresentacao/ROTEIRO.md). |

---

## 🛠️ Tecnologias

| Camada | Tecnologia |
| :--- | :--- |
| Back-end | PHP 8.4 e Laravel 13 |
| Front-end | Blade, CSS e JavaScript sem frameworks adicionais |
| Banco de dados | MySQL 8.4 LTS |
| Servidor web | Nginx 1.30 |
| Infraestrutura | Docker Compose, Caddy para HTTPS e Google Cloud Compute Engine (Ubuntu 24.04 LTS) em produção |
| PWA | Manifesto e service worker |
| API | Laravel API Resources e JSON |

### Estrutura do projeto

```text
doa-facil/
├── app/                 # Controllers, models, policies e serviços
├── database/            # Migrations e seeders
├── docker/              # Imagens PHP, Nginx e Caddy
├── docs/                # Documentação técnica e das três entregas
├── public/              # CSS, JavaScript, ícones, manifesto e service worker
├── resources/views/     # Páginas, layouts e componentes Blade
└── routes/              # Rotas web e API REST
```

---

## 🔒 Segurança

- **Controle de acesso** por policies e gates do Laravel, considerando perfil, vínculo com a instituição e dono do registro.
- **Proteção CSRF** em todos os formulários.
- **Limite de tentativas** no login, no cadastro e na troca de senha.
- **Senhas com hash** e validação de dados no servidor.
- **Imagens em armazenamento privado**, com validação de tipo, tamanho e dimensões, entregues apenas a quem tem permissão.

Os controles verificados estão detalhados na [auditoria técnica](docs/AUDITORIA_FINAL.md).

---

## 👤 Autor

<table>
  <tr>
    <td align="center">
      <a href="https://github.com/ArthurDeMarcoF">
        <img src="https://github.com/ArthurDeMarcoF.png" width="100" alt="Arthur De Marco Faggion"><br>
        <sub><b>Arthur De Marco Faggion</b></sub>
      </a>
    </td>
  </tr>
</table>

[![GitHub](https://img.shields.io/badge/GitHub-ArthurDeMarcoF-181717?style=flat-square&logo=github)](https://github.com/ArthurDeMarcoF)
