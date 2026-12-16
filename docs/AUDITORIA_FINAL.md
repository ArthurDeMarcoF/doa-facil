# Relatório de auditoria técnica do DoaFácil

A auditoria de 29/11/2026 avaliou os fluxos de cadastro, autenticação, gestão de campanhas, registro e confirmação de doações. Os testes ocorreram em Docker Compose local, com PHP 8.4.28, Laravel 13.44.1, MySQL 8.4.13 e Nginx 1.30. As verificações HTTP usaram `http://localhost:8080`. Os dados fictícios criados para esses testes foram removidos ao término.

## Cobertura dos requisitos

| Requisito | Situação | Evidência |
| --- | --- | --- |
| RF001 — Cadastro de usuários | Implementado | Cadastro público cria doador com senha em hash. A tentativa de enviar o perfil de administrador foi rejeitada. |
| RF002 — Autenticação | Implementado | Login dos três perfis, sessão autenticada, proteção CSRF e limite de tentativas verificados. O código de logout invalida a sessão e renova o token. |
| RF003 — Cadastro de instituições | Implementado | O administrador cadastrou uma instituição e vinculou um representante. O representante recebeu HTTP 403 ao acessar a edição de outra instituição. |
| RF004 — Criação de campanhas | Implementado | O representante publicou uma campanha vinculada com imagem. Datas invertidas, arquivos inválidos e instituição sem vínculo foram rejeitados. |
| RF005 — Consulta de campanhas | Implementado | A consulta pública encontrou a campanha por pesquisa e filtro de instituição. A listagem usa filtros de cidade, paginação e o escopo de vigência. |
| RF006 — Detalhamento de campanhas | Implementado | O visitante acessou os dados públicos, a imagem e o contato institucional. O documento cadastral permaneceu fora da resposta. O detalhe retornou HTTP 404 após o encerramento. |
| RF007 — Registro de doações | Implementado | O doador registrou uma contribuição física com quantidade decimal e situação pendente. Valores inválidos, campos de recebimento enviados pelo cliente e campanha encerrada foram rejeitados. |
| RF008 — Confirmação de recebimento | Implementado | O representante vinculado confirmou o recebimento. O banco registrou a situação, a data e o usuário responsável. |
| RF009 — Acompanhamento | Implementado | O doador consultou o status Recebida na listagem filtrada e abriu o detalhe do próprio registro. |
| RF010 — Controle de acesso | Implementado | O acesso de visitante ao painel encaminhou ao login. O painel administrativo e os registros fora da titularidade ou do vínculo retornaram HTTP 403 aos perfis indevidos. |
| RNF001 — Responsividade | Implementado | A grade do portal foi verificada no Chrome entre 375 e 1440 px. O menu móvel e a página autenticada de doações foram verificados em 375 px. |
| RNF002 — Usabilidade | Implementado nos fluxos avaliados | O fluxo entre campanha, cadastro, comprovante e acompanhamento funcionou. Os formulários retornaram mensagens de validação aos campos incorretos. |
| RNF003 — Segurança | Implementado nos controles avaliados | Hash de senha, CSRF, limitação de login, autorização por registro, restrições de upload e ausência de páginas autenticadas no Cache Storage foram verificados. |
| RNF004 — Proteção da comunicação | Parcialmente implementado | O aplicativo reconhece HTTPS de proxies autorizados e emite cookies seguros nessa configuração. Na implantação no Google Cloud, o certificado HTTPS funcionou e o acesso pelo navegador foi confirmado. As flags do cookie de sessão na URL pública ainda não foram conferidas. |
| RNF005 — Persistência | Implementado | A doação recebida, a imagem da campanha e a sessão permaneceram disponíveis após reiniciar os serviços. As restrições do MySQL protegeram vínculos e registros históricos. |
| RNF006 — Compatibilidade | Parcialmente implementado | O portal e a elegibilidade para instalação passaram no Chrome e no Edge para Windows. A instalação pelo sistema operacional e a cobertura em outros navegadores e dispositivos ainda precisam de verificação. |
| RNF007 — Manutenibilidade | Implementado nos aspectos avaliados | Rotas, policies, validação, migrations e componentes Blade têm responsabilidades definidas. O portal e os painéis paginam listas e carregam relações antecipadamente. |

## Testes executados

| Cenário prioritário | Resultado observado |
| --- | --- |
| 1. Administrador cadastra instituição | A gravação redirecionou para a edição, que respondeu HTTP 200. |
| 2. Administrador vincula representante | O representante apareceu na edição da instituição. A chave composta rejeitou um vínculo duplicado no banco. |
| 3. Representante publica campanha | O cadastro com PNG foi aceito. A tentativa em instituição sem vínculo retornou HTTP 403. |
| 4. Visitante consulta campanha | A pesquisa encontrou a campanha e os detalhes e a imagem responderam HTTP 200. |
| 5. Doador cria conta | O cadastro público criou um doador e retornou à campanha escolhida na sessão. |
| 6. Doador registra contribuição | A entrada `1,250 kg` resultou em `1.250 kg` no banco, com situação pendente. O comprovante foi exibido com `Cache-Control: no-store`. |
| 7. Representante confirma recebimento | A confirmação foi salva com data e identificação do representante. |
| 8. Doador visualiza a atualização | A contribuição apareceu no filtro Recebidas, e o detalhe próprio respondeu HTTP 200. |
| 9. Usuário tenta acesso sem autorização | Outro doador recebeu HTTP 403 no detalhe e na gestão de campanhas. O representante recebeu HTTP 403 na edição da instituição sem vínculo. |
| 10. Doador tenta contribuir em campanha encerrada | O envio e o detalhe público retornaram HTTP 404. O recebimento já registrado foi preservado. |

### Verificações complementares

- **Validação HTTP** · Login sem CSRF retornou 419. A sexta tentativa inválida no mesmo e-mail e IP retornou 429. O backend rejeitou data final anterior à inicial, arquivo inválido com extensão PHP, imagem acima de 2 MB ou de 4096 px por lado, quantidade zero, unidade fora da lista e preenchimento indevido de `received_by`.
- **Banco e ambiente** · `docker compose config --quiet` e `nginx -t` passaram. As sete migrations aparecem como executadas. O MySQL rejeitou, em transação revertida, vínculo duplicado e exclusão de campanha e doador referenciados por doação. Após o reinício, o MySQL conservou a doação e o volume do Laravel conservou a imagem e a sessão.
- **PWA e navegador** · Chrome 158.0.8127.37 nas larguras 1440, 1024, 700 e 375 px apresentou quatro, três, duas e uma coluna, respectivamente. Edge 158.0.4370.45 apresentou quatro colunas em 1440 px e uma em 390 px. Ambos renderizaram o menu móvel, leram o manifesto e os ícones nas dimensões 192×192 e 512×512 e reportaram uma lista vazia de erros de elegibilidade à instalação.
- **Offline e cache** · Com login ativo no Chrome e o Nginx parado, o histórico autenticado e o detalhe de campanha exibiram o aviso offline. O Cache Storage continha apenas `/offline`, o manifesto, os dois ícones, o CSS e o JavaScript. A rota `/offline` respondeu sem cookie de sessão. O Nginx foi reativado ao término.
- **Preparação HTTPS** · Requisições simuladas no kernel do Laravel confirmaram o reconhecimento do esquema e IP encaminhados pelo proxy cadastrado, a rejeição desses cabeçalhos de um endereço fora da lista e o descarte do host encaminhado. O cookie de sessão apresentou `Secure`, `HttpOnly` e `SameSite=Lax` com a configuração de produção testada.
- **Dependências** · `composer audit --locked --no-interaction` retornou sem avisos de vulnerabilidade para as dependências do lockfile no momento da auditoria.

### Páginas de erro em 02/12/2026

- `php artisan view:cache` e `php artisan view:clear` passaram no contêiner da aplicação.
- No navegador Orca, `/pagina-inexistente` retornou HTTP 404. Com uma sessão de doador, `/usuarios` retornou HTTP 403. As duas páginas exibiram a mensagem correspondente e o link **Voltar ao início**. A ativação do link pelo teclado na página 404 abriu o portal.
- Uma verificação isolada do Laravel renderizou as páginas 419, 429, 500 e 503 com o MySQL inacessível e sem sessão vinculada à requisição. As respostas 429 e 503 preservaram o cabeçalho `Retry-After`, quando enviado pela exceção.
- As seis páginas reutilizam os estilos da tela offline e os componentes Blade de ícone e botão em um layout próprio. O layout dispensa navegação autenticada, mensagens da sessão e consultas ao banco.

## Achados e correções

| Problema encontrado | Correção realizada |
| --- | --- |
| O aviso offline atendia apenas à página inicial e reutilizava um layout ligado à sessão. | O service worker usa uma página offline sem sessão para qualquer navegação GET na mesma origem. O precache solicita somente os recursos previstos, com credenciais omitidas. |
| O detalhe público de campanha podia conter o comprovante pessoal do doador com um cabeçalho HTTP que permitia armazenamento privado. | Páginas públicas dinâmicas receberam `Cache-Control: private, no-store`, inclusive quando exibem o comprovante após uma contribuição. |
| O formulário oferecia unidades fixas, mas o backend aceitava texto livre. | O backend agora valida a mesma lista de unidades apresentada no formulário. |
| A verificação de disponibilidade da doação se repetia antes da gravação e deixava a inativação da instituição concorrente ao registro. | A policy rejeita campanha indisponível. A gravação revalida a elegibilidade em transação, bloqueando a campanha e protegendo a linha da instituição com um bloqueio compartilhado até o commit. |
| A confirmação e o cancelamento repetiam regras de autorização. O detalhe carregava dados pessoais antes da policy. | O fluxo reaproveita as policies, autoriza o detalhe antes de carregar os dados pessoais e elimina a consulta de elegibilidade repetida na view e a carga de recebedor que a listagem do doador dispensava. |
| A alteração de situação do usuário podia interpretar um valor inválido como desativação. Imagens pequenas em bytes ainda podiam declarar dimensões muito grandes. | A situação passa por validação booleana. O upload combina limite de bytes, extensão, tipo de imagem e dimensões, com armazenamento fora da raiz pública. |
| O ambiente local não explicitava o tratamento de cookies seguros e proxies para TLS terminado externamente. | O cookie de sessão assume `Secure` quando `APP_URL` é HTTPS, salvo ajuste explícito. O Laravel aceita cabeçalhos encaminhados apenas dos IPs cadastrados em `APP_TRUSTED_PROXIES`. |
| Alterações simultâneas de permissões exigiam coordenação para preservar o acesso administrativo. | O código atual bloqueia em transação as contas do administrador solicitante e do usuário alterado, revalida a permissão e impede que o administrador desative a própria conta ou remova o próprio perfil. |

## Limites operacionais e validações pendentes

- A instalação pelo menu do navegador, a abertura em modo independente e a cobertura em iOS, Android e outros navegadores ainda precisam de validação manual.
- A aplicação cobre o registro online de contribuições físicas e a confirmação da entrega pela instituição. Pagamentos, Pix e sincronização de doações offline estão fora do escopo atual. A navegação sem conexão apresenta um aviso.
- A proteção contra alterações simultâneas de permissões foi identificada na revisão de código. O cenário concorrente ainda precisa de um teste específico.
- Testes de carga, recuperação de backup e acessibilidade com tecnologias assistivas ficam pendentes. A implantação HTTPS com domínio e certificado válidos foi realizada no Google Cloud. Veja a seção sobre a implantação abaixo.

## Roteiro de testes manuais

1. Prepare o ambiente local, aplique as migrations e carregue o seeder de demonstração. Use as contas descritas no guia local. [README](../README.md)
2. Entre como administrador. Crie uma instituição em **Instituições** e vincule a conta de representante. Entre como representante, publique uma campanha da instituição com data atual e PNG válido e consulte a campanha em uma janela anônima.
3. Na janela anônima, selecione **Registrar doação** e crie uma conta de doador. Ao retornar à campanha, registre uma contribuição. Confirme a situação Pendente antes de registrar o recebimento no painel do representante. Em **Minhas doações**, confira a situação Recebida e o detalhe.
4. Em outra conta de doador, abra o endereço do detalhe da contribuição. Confira a recusa. Encerre a campanha no painel do representante e confirme que desapareceu da consulta pública.
5. Em um navegador compatível, abra o portal em `localhost` ou HTTPS e use a opção de instalação do navegador. Reabra o app, consulte a campanha e o histórico, desative a rede e tente navegar. Confira o aviso offline e inspecione a lista de recursos no Cache Storage. [Instalação de apps web no Chrome](https://support.google.com/chrome/answer/9658361?hl=pt-BR)

## Adequações da entrega final em 16/12/2026

- As quatro rotas REST foram verificadas com `artisan route:list`. O kernel do Laravel retornou erros JSON `404`, `422` e `429`, incluindo `Retry-After`, com `Accept: text/html` e cache em memória para o limite. A serialização foi exercitada com modelos fictícios. O formato das listas vazias e a geração de SQL foram conferidos com consultas simuladas.
- Páginas Blade com dados de demonstração em memória foram verificadas em Chromium a 375, 390, 768, 1024 e 1440 px. A quebra de títulos longos corrigiu a rolagem horizontal da página de detalhe. [Responsividade](RESPONSIVIDADE.md)
- Manifesto, dimensões dos ícones e eventos do service worker foram verificados. O teste de eventos usou rede e cache simulados. O ensaio da versão atual em navegador e celulares ainda depende de uma origem servida. [PWA](PWA.md)
- A configuração de produção foi verificada com `docker compose config --quiet`, usando valores de validação. Requisições simuladas no kernel confirmaram o proxy restrito e as flags do cookie de sessão. A implantação, o build das imagens e a emissão de TLS foram concluídos depois, conforme a seção seguinte. O ensaio da API com dados do MySQL continua pendente. [Deploy](DEPLOY.md)

A matriz reúne as evidências do MVP e indica o que falta para a demonstração acadêmica. [Entrega final](ENTREGA_FINAL.md)

## Implantação no Google Cloud (dezembro de 2026)

O ambiente de produção foi publicado no Compute Engine (instância `doafacil`, `us-central1-f`, `e2-medium`, Ubuntu 24.04 LTS Minimal) com Docker Engine 29.10.2 e Docker Compose 5.8.1, em <https://doafacil.35-209-22-105.sslip.io>. As verificações abaixo foram executadas e informadas pelo responsável pela implantação. Este repositório não guarda capturas ou logs delas. [Infraestrutura implantada](infraestrutura/infraestrutura-gcp.md)

| Verificação | Resultado |
| --- | --- |
| Build das três imagens de produção (`caddy`, `nginx`, `app`) | Concluído |
| Estado dos quatro contêineres (inclui o MySQL 8.4 oficial) | `healthy` |
| Migrations | Executadas com sucesso |
| Página inicial | HTTP 200 |
| Tela de login | HTTP 200 |
| API REST | HTTP 200 com JSON |
| Certificado HTTPS | Funcionando |
| Acesso pelo navegador | Confirmado |

### Achado da implantação

| Problema encontrado | Correção realizada |
| --- | --- |
| Em produção, com `SESSION_DRIVER=database`, a aplicação retornava HTTP 500 porque as migrations não criavam a tabela `sessions`. O ambiente local usa sessões em arquivo e não revelou a falha. | A migration `2026_12_16_000000_create_sessions_table` criou a tabela. Depois dela, a página inicial, o login e a API responderam HTTP 200. |

### Pendências na origem publicada

Os itens abaixo não foram verificados e permanecem como validações pendentes:

- Login com contas dos três perfis e verificação das flags do cookie de sessão. Só a tela de login foi conferida.
- Criação do administrador, da instituição e da campanha de demonstração.
- API com registros de demonstração, filtros, paginação e erros `404`, `422` e `429`.
- Responsividade nas cinco larguras na URL pública.
- Instalação do PWA, modo independente e modo offline em Android e iOS.
- Fluxo de doação completo, backup e recuperação no ambiente publicado.
