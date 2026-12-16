# Arquitetura do DoaFácil

Os arquivos da Entrega 1 foram preservados como recebidos. A proposta de GitHub Actions aparece no diagrama DevOps histórico. O fluxo usado na entrega final é manual, e a implantação ocorreu no Google Cloud (Compute Engine). Os diagramas deste documento representam o ambiente atual. Os PNGs mostram a proposta histórica. [UML de pacotes original](uml-pacotes.png) · [Implantação original](implantacao.png) · [DevOps original](devops.png) · [Infraestrutura original](../infraestrutura/infraestrutura-deploy.md) · [Infraestrutura implantada](../infraestrutura/infraestrutura-gcp.md)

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

## Topologia de produção implantada

Diagrama atual da implantação no Google Cloud. O diagrama histórico da Entrega 1 permanece em [implantacao.png](implantacao.png). [Infraestrutura implantada](../infraestrutura/infraestrutura-gcp.md)

```mermaid
flowchart LR
    User["Navegador / PWA / Insomnia"] -->|"DNS sslip.io"| DNS["doafacil.35-209-22-105.sslip.io"]
    DNS -->|"HTTPS · TCP 443"| Caddy
    subgraph GCP["Google Cloud · Compute Engine · instância doafacil · us-central1-f"]
        subgraph VM["e2-medium · 2 vCPUs compartilhadas · 4 GB · Ubuntu 24.04 LTS Minimal · disco de 30 GB"]
            subgraph Docker["Docker Engine 29.10.2 · Compose 5.8.1 · projeto doafacil-prod"]
                Caddy["Caddy · TLS automático e proxy reverso"] -->|"HTTP · rede edge"| Nginx["Nginx · arquivos públicos"]
                Nginx -->|"FastCGI · rede fpm"| Laravel["Laravel 13 · PHP 8.4 FPM"]
                Laravel -->|"SQL · rede data"| MySQL["MySQL 8.4"]
                MySQL --> DB[("mysql-data")]
                Laravel --> Uploads[("app-files")]
                Caddy --> TLS[("caddy-data")]
            end
        end
    end
```

O Caddy é o único serviço com portas publicadas (TCP 80 e 443). O TCP 80 atende ao redirecionamento para HTTPS e à validação do certificado. A aplicação confia no endereço interno do Caddy para interpretar os cabeçalhos de encaminhamento. Os quatro containers ficaram em estado `healthy` na implantação. [Compose de produção](../../compose.prod.yaml)

### Topologia preparada antes da implantação

A versão anterior deste diagrama previa uma VPS Linux genérica, ainda sem provedor definido. Foi substituída pelo ambiente acima.

```mermaid
flowchart LR
    User["Navegador / PWA / Insomnia"] -->|"HTTPS · TCP 443"| Caddy
    subgraph VPS["VPS Linux · Docker Compose (previsto)"]
        Caddy["Caddy · ACME e proxy reverso"] -->|"HTTP · rede edge"| Nginx["Nginx · arquivos públicos"]
        Nginx -->|"FastCGI · rede fpm"| Laravel["Laravel 13 · PHP-FPM 8.4"]
        Laravel -->|"SQL · rede data"| MySQL["MySQL 8.4"]
        MySQL --> DB[("mysql-data")]
        Laravel --> Uploads[("app-files")]
        Caddy --> TLS[("caddy-data")]
    end
```

## Fluxo de publicação

Diagrama DevOps atual, com o fluxo manual realizado. O diagrama histórico, que propunha GitHub Actions, permanece em [devops.png](devops.png). Não há pipeline de CI/CD configurado no repositório.

```mermaid
flowchart LR
    Dev["Desenvolvimento local · Docker Compose"] -->|"commit e push"| Git["GitHub · ArthurDeMarcoF/doa-facil"]
    Git -->|"código do repositório"| VM["Compute Engine · instância doafacil"]
    VM --> Build["docker compose build · caddy, nginx e app"]
    Build --> Up["docker compose up · quatro containers healthy"]
    Up --> Migrate["php artisan migrate --force"]
    Migrate --> Publish["Caddy · HTTPS em sslip.io"]
    Publish --> Verify["Verificação: página inicial, login e API"]
```

A VM executa o build das imagens, aplica as migrations e publica pelo Caddy. A migration adicional da tabela `sessions` corrigiu o HTTP 500 encontrado na primeira subida. Páginas, login e API responderam HTTP 200 depois da correção. O guia descreve a operação e a preservação de volumes em atualizações. [Guia de publicação](../DEPLOY.md) · [Validações e pendências](../infraestrutura/infraestrutura-gcp.md#validações-registradas-na-implantação)
