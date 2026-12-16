# Arquitetura do DoaFácil

Os arquivos da Entrega 1 foram preservados como recebidos. A proposta de GitHub Actions aparece no diagrama DevOps histórico. O fluxo preparado para a entrega final é manual. [UML de pacotes original](uml-pacotes.png) · [Implantação original](implantacao.png) · [DevOps original](devops.png) · [Infraestrutura original](../infraestrutura/infraestrutura-deploy.md)

A cópia histórica foi conferida com os arquivos do commit de origem. [Documentação da Entrega 1 no GitHub](https://github.com/ArthurDeMarcoF/doafacil/tree/d8d80b24cdc12874a4d5f3db1b9b4b6c90d1e37e/docs)

## Aplicação

```mermaid
flowchart LR
    Portal["Navegador e PWA"] --> Web["Rotas web e controllers"]
    Web --> Views["Blade, CSS e JavaScript"]
    Web --> Rules["Policies e serviços"]
    Client["Cliente HTTP / Insomnia"] --> API["Rotas e controllers REST v1"]
    API --> Resources["API Resources → JSON"]
    Rules --> Models["Models Eloquent"]
    Web --> Models
    API --> Models
    Models --> DB[("MySQL")]
    Rules --> Storage[("Armazenamento privado")]
```

A API reutiliza `Campaign::publiclyVisible()` e as relações entre campanhas e instituições. O portal e a API leem o mesmo banco. [Rotas web](../../routes/web.php) · [Rotas da API](../../routes/api.php)

## Topologia de produção preparada

```mermaid
flowchart LR
    User["Navegador / PWA / Insomnia"] -->|"HTTPS · TCP 443"| Caddy
    subgraph VPS["VPS Linux · Docker Compose"]
        Caddy["Caddy · ACME e proxy reverso"] -->|"HTTP · rede edge"| Nginx["Nginx · arquivos públicos"]
        Nginx -->|"FastCGI · rede fpm"| Laravel["Laravel 13 · PHP-FPM 8.4"]
        Laravel -->|"SQL · rede data"| MySQL["MySQL 8.4"]
        MySQL --> DB[("mysql-data")]
        Laravel --> Uploads[("app-files")]
        Caddy --> TLS[("caddy-data")]
    end
```

A porta TCP 80 recebe o redirecionamento HTTP e pode atender à validação do certificado. A aplicação confia no endereço interno do Caddy para interpretar os cabeçalhos de encaminhamento. [Compose de produção](../../compose.prod.yaml)

## Fluxo de publicação

```mermaid
flowchart LR
    Git["GitHub · referência revisada"] -->|SSH e checkout| Operator["Operador na VPS"]
    Operator --> Build["Docker Compose · build das imagens"]
    Build --> Migration["Inicialização e migrations"]
    Migration --> Publish["Caddy · acesso HTTPS"]
    Publish --> Verify["Verificação de saúde, API e portal"]
```

O guia descreve a operação e a preservação de volumes em atualizações. A VPS, o DNS e a emissão de certificado dependem da implantação. [Guia de publicação](../DEPLOY.md)
