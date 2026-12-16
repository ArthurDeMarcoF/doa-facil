# Matriz da entrega final

**DoaFácil · Práticas Extensionistas IV · Análise e Desenvolvimento de Sistemas · Unoesc**

Os requisitos estão agrupados por entrega conforme a documentação histórica, a auditoria do MVP e os quatro pontos solicitados pelo professor para a entrega final. **Validado** indica verificação executada no cenário descrito. **Implementado** indica código disponível, com o alcance dos testes registrado na evidência. **Preparado** indica configuração ou material pronto para uso. Os demais estados registram a dependência operacional.

## Entrega 1 · Proposta e arquitetura

| Requisito | Situação | Evidência |
| --- | --- | --- |
| Problema, objetivo e solução | Implementado | [Apresentação do projeto](../README.md#-sobre) e [roteiro acadêmico](apresentacao/ROTEIRO.md). |
| Diagrama UML de pacotes | Validado | [PNG original](diagramas/uml-pacotes.png) conferido com o blob histórico. [Arquitetura atual da aplicação](diagramas/ARQUITETURA_ATUAL.md#aplicação). |
| Diagrama de implantação | Validado | [PNG original](diagramas/implantacao.png) conferido com o blob histórico. [Topologia atual](diagramas/ARQUITETURA_ATUAL.md#topologia-de-produção-preparada). |
| Arquitetura DevOps | Validado | [PNG original](diagramas/devops.png) conferido com o blob histórico. [Fluxo manual atual](diagramas/ARQUITETURA_ATUAL.md#fluxo-de-publicação). |
| Escolha e documentação de infraestrutura | Preparado | [Documento histórico](infraestrutura/infraestrutura-deploy.md) e [guia de publicação](DEPLOY.md). |

## Entrega 2 · MVP e requisitos do sistema

A coluna de evidência remete às verificações do MVP descritas na [auditoria técnica](AUDITORIA_FINAL.md), incluindo a data e o ambiente de cada teste.

| Requisito | Situação | Evidência |
| --- | --- | --- |
| RF001 · Cadastro de doadores | Validado | [Controller de autenticação](../app/Http/Controllers/AuthController.php). Cadastro público cria perfil doador e grava hash de senha. |
| RF002 · Autenticação | Validado | [Rotas web](../routes/web.php). Login nos três perfis, CSRF e limite de tentativas. |
| RF003 · Cadastro de instituições e representantes | Validado | [Controller de instituições](../app/Http/Controllers/InstitutionController.php) e [vínculos](../app/Http/Controllers/InstitutionRepresentativeController.php). |
| RF004 · Publicação de campanhas | Validado | [Controller de campanhas](../app/Http/Controllers/CampaignController.php) e [regras de validação](../app/Http/Requests/SaveCampaignRequest.php). |
| RF005 · Consulta pública de campanhas | Validado | [Controller público](../app/Http/Controllers/PublicCampaignController.php). Busca e filtro por instituição na auditoria. |
| RF006 · Detalhe de campanha | Validado | [Controller público](../app/Http/Controllers/PublicCampaignController.php). Detalhe público e indisponibilidade após encerramento. |
| RF007 · Registro de doação | Validado | [Controller de doações](../app/Http/Controllers/DonationController.php). Registro online de itens, quantidade e unidade. |
| RF008 · Confirmação de recebimento | Validado | [Controller de doações](../app/Http/Controllers/DonationController.php). Atualização pelo representante vinculado. |
| RF009 · Acompanhamento de doação | Validado | [Histórico do doador](../resources/views/donations/mine.blade.php). Status e detalhe do próprio registro. |
| RF010 · Autorização por perfil e vínculo | Validado | [Policies](../app/Policies) e [rotas autenticadas](../routes/web.php). Cobertura conforme a auditoria. |
| RNF001 · Responsividade | Validado | [Grade, menu, formulários e tabela nas cinco larguras](RESPONSIVIDADE.md). |
| RNF002 · Usabilidade | Validado | [Fluxos e feedback de validação avaliados](AUDITORIA_FINAL.md#cobertura-dos-requisitos). |
| RNF003 · Segurança | Validado | [Registros da auditoria](AUDITORIA_FINAL.md#verificações-complementares). Hash, acesso, CSRF, limites, upload e cache avaliados. |
| RNF004 · Comunicação HTTPS | Pendente de implantação | [Proxy reverso, TLS e cookies seguros](DEPLOY.md#2-dns-e-https). Certificado e navegação no domínio dependem da VPS. |
| RNF005 · Persistência | Validado | [Compose local](../compose.yaml) e auditoria após reinício local. Backup e recuperação em VPS aguardam ensaio. |
| RNF006 · Compatibilidade | Pendente de validação | [PWA em dispositivos físicos](PWA.md#demonstração-e-validações). Auditoria registra Chrome e Edge em Windows. |
| RNF007 · Manutenibilidade | Implementado | [Arquitetura atual](diagramas/ARQUITETURA_ATUAL.md#aplicação), com rotas, controllers, policies e componentes Blade. |

## Entrega 3 · Requisitos do professor e apresentação

| Requisito | Situação | Evidência ou pendência |
| --- | --- | --- |
| Infraestrutura cloud ou self-hosted preparada | Preparado | [Compose independente](../compose.prod.yaml), [imagem de produção](../docker/Dockerfile.prod), [Caddy](../docker/caddy/Caddyfile) e [guia de publicação](DEPLOY.md). Compose conferido com valores de validação. |
| Aplicação publicada com URL aberta ao professor | Pendente de implantação | Definir VPS, domínio e DNS, autorizar a publicação e verificar certificado, serviços e URL externa. [Procedimento](DEPLOY.md) |
| Responsividade da aplicação | Validado | Páginas Blade renderizadas e inspecionadas em Chromium a 375, 390, 768, 1024 e 1440 px com dados fictícios. Ensaio integrado na URL publicada pendente. [Resultados](RESPONSIVIDADE.md) |
| Versão mobile PWA | Implementado | [Manifesto](../public/manifest.webmanifest), [service worker](../public/sw.js) e [guia PWA](PWA.md). Ícones e comportamento do worker conferidos em simulação. |
| Instalação, execução independente e modo offline em Android e iOS | Pendente de validação | Realizar o ensaio em dispositivos físicos com o HTTPS público. [Passos](PWA.md#demonstração-e-validações) |
| API REST pública com quatro endpoints | Implementado | [Rotas versionadas](../routes/api.php), [API Resources](../app/Http/Resources) e [contrato](API.md). Erros JSON `404`, `422` e `429` verificados no kernel Laravel. |
| API com dados hospedados no MySQL e retorno JSON no Insomnia | Pendente de validação | Conferir `200` com registros reais de demonstração, paginação, filtros e visibilidade na origem publicada. [Requisições](API.md#demonstração-no-insomnia) |
| Administrador inicial e dados fictícios hospedados | Preparado | [Comando Artisan](../app/Console/Commands/CreateAdministrator.php) e [cadastro pela interface](DEPLOY.md#5-administrador-e-dados-de-demonstração). A criação das contas e da campanha depende do deploy. |
| Documentação centralizada | Validado | [README](../README.md), [auditoria](AUDITORIA_FINAL.md), [diagramas](diagramas/ARQUITETURA_ATUAL.md) e guias de API, PWA, responsividade e deploy. |
| Roteiro de até 10 minutos | Preparado | [Roteiro com seis etapas e oito minutos de MVP](apresentacao/ROTEIRO.md). |
| Slides finais e gravação | Pendente de validação | Produzir os slides e gravar o vídeo após confirmar a URL pública, o fluxo no portal e a demonstração no celular e no Insomnia. |
