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

## Demonstração com o sistema online

1. Abra a página inicial no Chrome ou Edge a partir da origem usada na apresentação. Abra o DevTools, ative a barra de dispositivos e selecione **Responsive**.
2. Aplique 375, 390, 768, 1024 e 1440 px. Na página inicial e na listagem, confira a grade, os botões de filtro e a abertura do menu quando recolhido.
3. Abra uma campanha e compare o detalhe, incluindo os contatos da instituição, em 390 e 1440 px. Percorra login, cadastro e o formulário de doação a 375 ou 390 px.
4. Com um doador fictício autenticado, abra o painel e **Minhas doações**. Em larguras estreitas, navegue pelo menu e role a tabela lateralmente para acessar situação e data.
5. Registre e acompanhe uma contribuição fictícia no ambiente publicado. A verificação visual desta entrega usou páginas renderizadas em memória. O ensaio com banco ativo e dispositivo físico fica pendente.
