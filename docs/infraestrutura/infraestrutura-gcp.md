# Infraestrutura implantada no Google Cloud

Este documento descreve o ambiente em que o DoaFácil foi efetivamente publicado para a entrega final. A proposta original, anterior à escolha do provedor, continua preservada em [Infraestrutura de Deploy e Publicação](infraestrutura-deploy.md). Os procedimentos de operação estão no [guia de publicação](../DEPLOY.md) e os diagramas em [Arquitetura atual](../diagramas/ARQUITETURA_ATUAL.md).

**URL pública:** <https://doafacil.35-209-22-105.sslip.io>

## Ambiente

| Item | Valor |
| --- | --- |
| Provedor | Google Cloud Platform |
| Serviço | Compute Engine (máquina virtual) |
| Instância | `doafacil` |
| Região e zona | `us-central1` (Iowa) · `us-central1-f` |
| Tipo de máquina | `e2-medium` · 2 vCPUs compartilhadas · 4 GB de memória |
| Sistema operacional | Ubuntu 24.04 LTS Minimal |
| Armazenamento | Disco permanente padrão de 30 GB |
| Docker Engine | 29.10.2 |
| Docker Compose | 5.8.1 |
| DNS | sslip.io (o nome embute o IP público: `35-209-22-105` corresponde a `35.209.22.105`) |
| HTTPS | Caddy, com certificado obtido automaticamente |
| Modalidade de custeio | Créditos da avaliação gratuita do Google Cloud |

## Pilha de software

| Camada | Tecnologia | Papel |
| --- | --- | --- |
| Proxy reverso e TLS | Caddy | Recebe as portas TCP 80 e 443, obtém o certificado, redireciona HTTP para HTTPS e encaminha ao Nginx. |
| Servidor web | Nginx | Serve os arquivos públicos e repassa o PHP ao PHP-FPM por FastCGI. |
| Aplicação | Laravel 13 e PHP 8.4 (PHP-FPM) | Portal, painéis e API REST v1. |
| Banco de dados | MySQL 8.4 | Dados de usuários, instituições, campanhas, doações e sessões. |

O Compose de produção define o projeto `doafacil-prod` com quatro serviços. Três deles têm imagem própria, construída a partir de `docker/Dockerfile.prod` (`caddy`, `nginx` e `app`). O quarto usa a imagem oficial `mysql:8.4`. Somente o Caddy publica portas. O PHP-FPM e o MySQL ficam em redes Docker internas, e os dados persistem nos volumes `mysql-data`, `app-files` e `caddy-data`. [Compose de produção](../../compose.prod.yaml)

## Fluxo de requisição

```text
Navegador / PWA / Insomnia
   │  HTTPS · TCP 443  (HTTP · TCP 80 → redirecionamento)
   ▼
Caddy ──HTTP, rede edge──▶ Nginx ──FastCGI, rede fpm──▶ Laravel/PHP-FPM ──SQL, rede data──▶ MySQL 8.4
```

## Validações registradas na implantação

As verificações abaixo foram executadas e informadas pelo responsável pela implantação. O repositório não armazena capturas de tela nem logs desses testes.

| Verificação | Resultado |
| --- | --- |
| Build das três imagens de produção | Concluído |
| Estado dos quatro containers | Os quatro em `healthy` |
| Migrations | Executadas com sucesso |
| Página inicial | HTTP 200 |
| Tela de login | HTTP 200 |
| API REST | HTTP 200 com resposta JSON |
| Certificado HTTPS | Funcionando |
| Acesso pelo navegador | Confirmado |

### Incidente corrigido: HTTP 500 por falta da tabela `sessions`

Em produção, `SESSION_DRIVER=database` grava as sessões no MySQL. As migrations originais não criavam a tabela `sessions`, e as requisições que iniciavam sessão retornavam HTTP 500. A migration [`2026_12_16_000000_create_sessions_table.php`](../../database/migrations/2026_12_16_000000_create_sessions_table.php) criou a tabela. Depois de aplicá-la, a aplicação passou a responder HTTP 200. O ambiente local não apresentava o problema porque usava outro mecanismo de sessão, de modo que a falha só apareceu na implantação.

## Validações pendentes

Estes pontos **não** foram verificados na origem publicada e não devem ser apresentados como concluídos:

- Autenticação completa: a tela de login responde, mas o login com contas dos três perfis e o cookie de sessão (`Secure`, `HttpOnly`, `SameSite=Lax`) precisam ser conferidos na URL pública.
- Criação do administrador inicial e dos dados fictícios de demonstração. [Roteiro](../DEPLOY.md#5-administrador-e-dados-de-demonstração)
- API com dados de demonstração: o `200` com JSON foi confirmado, mas a listagem com registros, filtros, paginação e os erros `404`, `422` e `429` ainda precisam ser demonstrados na origem publicada. [API](../API.md)
- Responsividade nas larguras 375, 390, 768, 1024 e 1440 px na URL publicada. [Responsividade](../RESPONSIVIDADE.md)
- Instalação do PWA, modo independente e comportamento offline em dispositivos físicos Android e iOS. [PWA](../PWA.md)
- Fluxo de doação ponta a ponta, com doador e representante, no ambiente publicado.
- Backup e recuperação dos volumes no ambiente publicado e acesso externo às portas apenas pelo Caddy.

## Pontos de atenção operacionais

- **Endereço IP e URL.** O nome sslip.io contém o IP público. Se o IP externo da instância for efêmero, ele pode mudar após parar e iniciar a máquina, e a URL deixa de funcionar. Confirme se o IP foi reservado como estático antes de divulgar o endereço. Se mudar, atualize `APP_DOMAIN`, recrie o Caddy e corrija a URL nos documentos.
- **Créditos de avaliação.** A hospedagem depende dos créditos gratuitos. Quando acabarem ou expirarem, a instância pode ser suspensa. Mantenha a gravação e uma cópia dos dados antes do fim do período.
- **Região.** `us-central1` (Iowa) fica longe do público brasileiro e acrescenta latência. É aceitável para a demonstração acadêmica. Uma região da América do Sul seria mais adequada para uso real.
- **Recursos.** A `e2-medium` tem CPU compartilhada e 4 GB de memória. Acompanhe o consumo durante o ensaio.
- **Segredos.** `APP_KEY` e as senhas do MySQL ficam no arquivo privado `.env.production` da instância, fora do Git. Não os registre em documentos, capturas ou na gravação.
