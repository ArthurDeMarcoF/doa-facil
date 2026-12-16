# Matriz da entrega final

**DoaFácil · Práticas Extensionistas IV · Análise e Desenvolvimento de Sistemas · Unoesc**

Os requisitos estão agrupados por entrega conforme a documentação histórica, a auditoria do MVP e os quatro pontos solicitados pelo professor para a entrega final. **Validado** indica verificação executada no cenário descrito. **Implementado** indica código disponível, com o alcance dos testes registrado na evidência. **Preparado** indica configuração ou material pronto para uso. Os demais estados registram a dependência operacional.

A aplicação está publicada no Google Cloud em <https://doafacil.35-209-22-105.sslip.io>. As verificações da implantação foram informadas pelo responsável e estão resumidas em [Infraestrutura implantada](infraestrutura/infraestrutura-gcp.md). O que continua sem verificação na origem publicada aparece como **Pendente de validação**. Nada aqui declara como testado o que não foi executado.

## Entrega 1 · Proposta e arquitetura

| Requisito | Situação | Evidência |
| --- | --- | --- |
| Problema, objetivo e solução | Implementado | [Apresentação do projeto](../README.md#-sobre) e [roteiro acadêmico](apresentacao/ROTEIRO.md). |
| Diagrama UML de pacotes | Validado | [PNG original](diagramas/uml-pacotes.png) conferido com o blob histórico. [Arquitetura atual da aplicação](diagramas/ARQUITETURA_ATUAL.md#aplicação). |
| Diagrama de implantação | Validado | [PNG original](diagramas/implantacao.png) conferido com o blob histórico. [Topologia atual no Google Cloud](diagramas/ARQUITETURA_ATUAL.md#topologia-de-produção-implantada). |
| Arquitetura DevOps | Validado | [PNG original](diagramas/devops.png) conferido com o blob histórico. [Fluxo manual atual](diagramas/ARQUITETURA_ATUAL.md#fluxo-de-publicação). Não há pipeline de CI/CD configurado. |
| Escolha e documentação de infraestrutura | Validado | Compute Engine escolhido e implantado. [Infraestrutura implantada](infraestrutura/infraestrutura-gcp.md), [guia de publicação](DEPLOY.md) e [proposta histórica](infraestrutura/infraestrutura-deploy.md). |

## Entrega 2 · MVP e requisitos do sistema

A coluna de evidência remete às verificações do MVP descritas na [auditoria técnica](AUDITORIA_FINAL.md), incluindo a data e o ambiente de cada teste.

| Requisito | Situação | Evidência |
| --- | --- | --- |
| RF001 · Cadastro de doadores | Validado | [Controller de autenticação](../app/Http/Controllers/AuthController.php). Cadastro público cria perfil doador e grava hash de senha. |
| RF002 · Autenticação | Validado no ambiente local | [Rotas web](../routes/web.php). Login nos três perfis, CSRF e limite de tentativas conforme a auditoria local. Na origem publicada, só a tela de login (HTTP 200) foi confirmada. O login com contas reais está pendente. |
| RF003 · Cadastro de instituições e representantes | Validado | [Controller de instituições](../app/Http/Controllers/InstitutionController.php) e [vínculos](../app/Http/Controllers/InstitutionRepresentativeController.php). |
| RF004 · Publicação de campanhas | Validado | [Controller de campanhas](../app/Http/Controllers/CampaignController.php) e [regras de validação](../app/Http/Requests/SaveCampaignRequest.php). |
| RF005 · Consulta pública de campanhas | Validado | [Controller público](../app/Http/Controllers/PublicCampaignController.php). Busca e filtro por instituição na auditoria. |
| RF006 · Detalhe de campanha | Validado | [Controller público](../app/Http/Controllers/PublicCampaignController.php). Detalhe público e indisponibilidade após encerramento. |
| RF007 · Registro de doação | Validado | [Controller de doações](../app/Http/Controllers/DonationController.php). Registro online de itens, quantidade e unidade. |
| RF008 · Confirmação de recebimento | Validado | [Controller de doações](../app/Http/Controllers/DonationController.php). Atualização pelo representante vinculado. |
| RF009 · Acompanhamento de doação | Validado | [Histórico do doador](../resources/views/donations/mine.blade.php). Status e detalhe do próprio registro. |
| RF010 · Autorização por perfil e vínculo | Validado | [Policies](../app/Policies) e [rotas autenticadas](../routes/web.php). Cobertura conforme a auditoria. |
| RNF001 · Responsividade | Validado em ambiente de teste | [Grade, menu, formulários e tabela nas cinco larguras](RESPONSIVIDADE.md), com páginas renderizadas em memória. Conferência na URL publicada pendente. |
| RNF002 · Usabilidade | Validado | [Fluxos e feedback de validação avaliados](AUDITORIA_FINAL.md#cobertura-dos-requisitos). |
| RNF003 · Segurança | Validado | [Registros da auditoria](AUDITORIA_FINAL.md#verificações-complementares). Hash, acesso, CSRF, limites, upload e cache avaliados. |
| RNF004 · Comunicação HTTPS | Validado parcialmente | Certificado HTTPS funcionando e acesso confirmado no navegador na origem publicada. [Proxy reverso, TLS e cookies seguros](DEPLOY.md#2-dns-e-https). Falta conferir `Secure`, `HttpOnly` e `SameSite=Lax` no cookie de sessão da URL pública. |
| RNF005 · Persistência | Validado | [Compose local](../compose.yaml) e auditoria após reinício local. Backup e recuperação no ambiente publicado aguardam ensaio. As sessões em produção dependem da tabela `sessions`, criada por migration. |
| RNF006 · Compatibilidade | Pendente de validação | [PWA em dispositivos físicos](PWA.md#demonstração-e-validações). Auditoria registra Chrome e Edge em Windows. Android e iOS na URL publicada não foram testados. |
| RNF007 · Manutenibilidade | Implementado | [Arquitetura atual](diagramas/ARQUITETURA_ATUAL.md#aplicação), com rotas, controllers, policies e componentes Blade. |

## Entrega 3 · Requisitos do professor e apresentação

| Requisito | Situação | Evidência ou pendência |
| --- | --- | --- |
| Infraestrutura cloud ou self-hosted | Validado | Google Cloud, Compute Engine, instância `doafacil` (`e2-medium`, Ubuntu 24.04 LTS Minimal, `us-central1-f`). Build das três imagens, quatro contêineres `healthy` e migrations concluídos. [Infraestrutura implantada](infraestrutura/infraestrutura-gcp.md), [Compose](../compose.prod.yaml) e [guia](DEPLOY.md). |
| Aplicação publicada com URL aberta ao professor | Validado | <https://doafacil.35-209-22-105.sslip.io>. Página inicial e login com HTTP 200, certificado HTTPS funcionando e acesso pelo navegador confirmado. Confirmar o IP externo estático antes do envio e o acesso a partir de outra rede. [Pontos de atenção](infraestrutura/infraestrutura-gcp.md#pontos-de-atenção-operacionais) |
| Responsividade da aplicação | Validado | Páginas Blade renderizadas e inspecionadas em Chromium a 375, 390, 768, 1024 e 1440 px com dados fictícios. Ensaio integrado na URL publicada pendente. [Resultados](RESPONSIVIDADE.md) |
| Versão mobile PWA | Implementado | [Manifesto](../public/manifest.webmanifest), [service worker](../public/sw.js) e [guia PWA](PWA.md). Ícones, ícone de 180 px para iOS, opção de instalação e comportamento do worker conferidos em simulação e no Chrome desktop. Origem HTTPS já disponível. |
| Instalação, execução independente e modo offline em Android e iOS | Pendente de validação | Nenhum dispositivo físico foi testado. Realizar o ensaio com o HTTPS público. [Passos](PWA.md#demonstração-e-validações) |
| API REST pública com quatro endpoints | Implementado | [Rotas versionadas](../routes/api.php), [API Resources](../app/Http/Resources) e [contrato](API.md). Erros JSON `404`, `422` e `429` verificados no kernel Laravel. |
| API com dados hospedados no MySQL e retorno JSON no Insomnia | Parcialmente validado | A API respondeu `200` com JSON na origem publicada. Pendente conferir registros de demonstração, paginação, filtros, `404`, `422` e a demonstração no Insomnia. [Requisições](API.md#demonstração-no-insomnia) |
| Administrador inicial e dados fictícios hospedados | Pendente de validação | [Comando Artisan](../app/Console/Commands/CreateAdministrator.php) e [cadastro pela interface](DEPLOY.md#5-administrador-e-dados-de-demonstração). O ambiente está no ar. A criação das contas e da campanha de demonstração ainda não foi confirmada. |
| Documentação centralizada | Validado (atualizada para o Google Cloud) | [README](../README.md), [auditoria](AUDITORIA_FINAL.md), [diagramas](diagramas/ARQUITETURA_ATUAL.md) e guias de API, PWA, responsividade e deploy. |
| Roteiro de até 10 minutos | Preparado | [Roteiro com seis etapas e oito minutos de MVP](apresentacao/ROTEIRO.md). |
| Slides finais e gravação | Pendente de validação | Produzir os slides e gravar o vídeo após confirmar o login, os dados de demonstração, o fluxo no portal e a demonstração no celular e no Insomnia. |
