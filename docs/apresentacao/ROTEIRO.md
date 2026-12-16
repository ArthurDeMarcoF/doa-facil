# Roteiro de apresentação do DoaFácil

Práticas Extensionistas IV, Análise e Desenvolvimento de Sistemas, Unoesc. Tempo total de **10 minutos**. A aplicação está publicada no Google Cloud em `https://doafacil.35-209-22-105.sslip.io`. Antes de gravar, confirme a origem HTTPS, a vigência da campanha fictícia, as contas de demonstração e os IDs retornados pela API. Deixe o navegador, a captura do celular e a coleção do Insomnia prontos. Mantenha senhas, chave da aplicação e configuração privada fora da gravação. [Checklist da entrega](../ENTREGA_FINAL.md)

| Tempo | Estrutura solicitada | O que apresentar |
| --- | --- | --- |
| 0:00–0:15 | 1. Slide inicial, projeto e acadêmico | DoaFácil, Arthur De Marco Faggion, curso, disciplina e Unoesc. |
| 0:15–0:45 | 2. Problema a resolver | Instituições divulgam necessidades em canais dispersos. Doadores têm dificuldade para encontrar campanhas e acompanhar a entrega. |
| 0:45–1:15 | 3. Proposta de solução computacional | Portal que centraliza campanhas, permite registrar contribuições de itens físicos e informa a situação da entrega. |
| 1:15–1:30 | 4. Link do GitHub | Abra o repositório principal e indique o README e a pasta `docs/`. [GitHub do DoaFácil](https://github.com/ArthurDeMarcoF/doa-facil) |
| 1:30–9:30 | 5. Demonstração do MVP | Siga a sequência abaixo por oito minutos. |
| 9:30–10:00 | 6. Agradecimentos e encerramento | Agradeça ao professor e à turma. Deixe visíveis o GitHub e, após a publicação, o endereço público confirmado. |

## Demonstração do MVP

| Tempo | Ação em tela |
| --- | --- |
| 1:30–2:35 | Mostre a URL `https://doafacil.35-209-22-105.sslip.io` no navegador, com o cadeado HTTPS. No diagrama de implantação atual, aponte o Google Cloud, a instância `doafacil` do Compute Engine (`e2-medium`, Ubuntu 24.04, `us-central1-f`), o Docker Compose, o Caddy para TLS, o Nginx, o Laravel/PHP-FPM e o MySQL. Mostre `docker compose ps` com os quatro contêineres `healthy` ou `/up` a partir da origem pública. Cite que a hospedagem usa créditos de avaliação gratuita. [Infraestrutura](../infraestrutura/infraestrutura-gcp.md) · [Diagrama](../diagramas/ARQUITETURA_ATUAL.md#topologia-de-produção-implantada) · [Deploy](../DEPLOY.md) |
| 2:35–3:40 | Compare a página inicial e o detalhe em 390 e 1440 px no DevTools. Abra o menu móvel e mostre os filtros. Explique a composição com Blade, CSS Grid, Flexbox, media queries e JavaScript puro. [Responsividade](../RESPONSIVIDADE.md) |
| 3:40–5:00 | Em um celular compatível, abra a URL HTTPS e instale o PWA pelo botão **Instalar aplicativo** do rodapé ou pelo menu do navegador (no iPhone, **Compartilhar → Adicionar à Tela de Início**). Reabra pelo ícone, mostre a janela independente e a ausência do botão de instalação. Se já ensaiado nesse aparelho, ative o modo avião para exibir o aviso offline e reative a rede. [PWA](../PWA.md) |
| 5:00–7:00 | No Insomnia, apresente as rotas públicas `GET` sob `/api/v1`. Abra a lista de instituições e a de campanhas. Mostre `search`, `city`, `institution_id`, `page` e `per_page` na aba de parâmetros. Execute a consulta, indique o `200` e o JSON com `data`, `links` e `meta`, abra um detalhe pelo ID retornado e mostre o `422` com `per_page=51`. [API](../API.md) |
| 7:00–9:30 | Abra a campanha pública, mostre os itens solicitados e entre com o doador fictício. Registre 2 kg de arroz, abra o comprovante e acompanhe a situação em **Minhas doações**. Se o fluxo tiver sido ensaiado, alterne para o representante, confirme o recebimento e volte à conta de doador para mostrar o novo status. |

A gravação final deve usar a origem publicada e resultados obtidos na execução. O vídeo e os slides dependem do ensaio.

## Estado das verificações antes de gravar

**Verificado na implantação** (informado pelo responsável): página inicial, login (tela) e API com HTTP 200, certificado HTTPS e quatro contêineres `healthy`.

**Ainda não verificado.** Ensaie e confirme antes de apresentar qualquer um destes itens como funcionando:

1. Administrador, instituição, campanha e contas de demonstração criados na URL publicada. [Passo a passo](../DEPLOY.md#5-administrador-e-dados-de-demonstração)
2. Login com as contas dos três perfis e fluxo completo de doação.
3. API com registros de demonstração, filtros, paginação e erros `404` e `422` (a listagem vazia retorna `200`). [API](../API.md#situação-na-origem-publicada)
4. Cinco larguras (375, 390, 768, 1024 e 1440 px) na URL publicada. [Responsividade](../RESPONSIVIDADE.md#validação-pendente-na-origem-publicada)
5. Instalação, modo independente e modo offline em celular físico. [PWA](../PWA.md#validações-pendentes)
6. IP externo da instância estático (o nome sslip.io contém o IP), pelo menos até a data da apresentação.

Se algum item não for ensaiado, apresente-o como pendente. Não cite resultados que não foram observados.
