# Responsividade do DoaFácil

O frontend usa Blade para os layouts e componentes, CSS com Grid, Flexbox, unidades relativas e media queries, e JavaScript puro para os menus e filtros personalizados. As páginas declaram o viewport para usar a largura do dispositivo. As tabelas largas rolam dentro do próprio componente.

## Verificação desta entrega

As páginas inicial, listagem, detalhe de campanha, login, cadastro, formulário de doação, histórico com tabela e painel do doador foram renderizadas em Blade com dados fictícios em memória. O Chromium headless conferiu as larguras abaixo. No painel, as contagens foram renderizadas sem consultar o banco.

| Largura | Grade de campanhas | Menus do portal e do painel | Campos de quantidade e unidade |
| --- | --- | --- | --- |
| 375 px | 1 coluna | Recolhidos e abertos pelo controle | Empilhados |
| 390 px | 1 coluna | Recolhidos e abertos pelo controle | Empilhados |
| 768 px | 2 colunas | Recolhidos e abertos pelo controle | Empilhados |
| 1024 px | 3 colunas | Visíveis | Lado a lado |
| 1440 px | 4 colunas | Visíveis | Lado a lado |

Um título ou nome de instituição muito longo e sem espaços no detalhe de campanha fazia a página rolar horizontalmente nas cinco larguras. Os cabeçalhos agora permitem quebrar essas palavras. A repetição da checagem confirmou que os nove cenários renderizados cabem no viewport e que a tabela de doações mantém a rolagem no próprio componente quando necessário. [CSS dos cabeçalhos e grades](../public/css/app.css)

## Revisão final

Uma segunda revisão renderizou em memória, com dados fictícios, a página inicial, a listagem de campanhas, o login, o cadastro, a página offline e **Minhas doações** (painel autenticado). O Chrome headless mediu a rolagem horizontal e os elementos fora da tela nas cinco larguras (375, 390, 768, 1024 e 1440 px). As 30 combinações ficaram sem rolagem horizontal. Os dados incluíam um título de 70 caracteres sem espaços. Além disso, esta revisão corrigiu:

| Problema | Correção |
| --- | --- |
| No painel, com o menu aberto em 375 px e um nome de usuário longo, a página alargava para 386 px e ganhava rolagem horizontal. | A grade usa `minmax(0, 1fr)`. |
| O menu do painel abria acima da barra superior e empurrava o botão **Menu**. | No celular, o menu abre como gaveta sob a barra. O painel da conta abre para baixo. |
| No iPhone, campos com 15 px fazem o Safari ampliar a página ao receber foco. | Campos com 16 px até 768 px. |
| Modais e telas cheias usavam `100vh`, que ignora a barra dinâmica dos navegadores móveis. | Uso de `dvh` com valor alternativo e margens de área segura (`safe-area`) para telas com entalhe. |

As tabelas largas continuam rolando dentro do próprio componente em telas estreitas.

Limites desta revisão: o detalhe de campanha, o formulário de doação, os modais de usuário e as telas de gestão não foram renderizados nessa segunda rodada, porque dependem de dados reais. O Chrome desktop foi o único navegador usado. Safari, Firefox e dispositivos físicos não foram testados.

## Validação pendente na origem publicada

A aplicação está publicada em <https://doafacil.35-209-22-105.sslip.io>, mas a responsividade **ainda não foi conferida nessa URL**. Faltam as cinco larguras com dados de demonstração reais e a navegação com os três perfis autenticados em um celular físico.

## Demonstração com o sistema online

1. Abra a página inicial no Chrome ou Edge a partir da origem publicada, `https://doafacil.35-209-22-105.sslip.io`. Abra o DevTools, ative a barra de dispositivos e selecione **Responsive**.
2. Aplique 375, 390, 768, 1024 e 1440 px. Na página inicial e na listagem, confira a grade, os botões de filtro e a abertura do menu quando recolhido.
3. Abra uma campanha e compare o detalhe, incluindo os contatos da instituição, em 390 e 1440 px. Percorra login, cadastro e o formulário de doação a 375 ou 390 px.
4. Com um doador fictício autenticado, abra o painel e **Minhas doações**. Em larguras estreitas, navegue pelo menu e role a tabela lateralmente para acessar situação e data.
5. Registre e acompanhe uma contribuição fictícia no ambiente publicado. A verificação visual desta entrega usou páginas renderizadas em memória. O ensaio na URL publicada, com banco ativo e dispositivo físico, fica pendente.
