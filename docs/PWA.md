# PWA do DoaFácil

O portal usa recursos nativos do navegador e está publicado em HTTPS em <https://doafacil.35-209-22-105.sslip.io>. O manifesto define nome, tema, escopo `/`, início em `/`, modo `standalone`, um atalho para as campanhas e ícones PNG de 192×192 e 512×512 declarados como `any` e `maskable`. Um ícone de 180×180 (`apple-touch-icon.png`) atende ao iOS. Os layouts público, autenticado, de erro e a página offline incluem o parcial `partials/pwa-head`, que anuncia o manifesto, o ícone da Apple e as meta tags de modo aplicativo. O JavaScript registra `/sw.js` na raiz. [Manifesto](../public/manifest.webmanifest) · [Registro](../public/js/app.js)

## Instalação

Use a origem HTTPS publicada, `https://doafacil.35-209-22-105.sslip.io`. Em uma máquina de desenvolvimento, `http://localhost:8080` também habilita os recursos de contexto seguro. Um celular deve usar o endereço HTTPS. A opção de instalação depende do navegador e do sistema. [Critérios de instalação de PWAs](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Making_PWAs_installable)

- **Android com Chrome.** Abra o portal, toque no menu e use **Adicionar à tela inicial** e **Instalar** ou a opção de instalação disponível. Confirme e abra **DoaFácil** pelo ícone. [Ajuda do Chrome](https://support.google.com/chrome/answer/9658361?hl=pt-BR&co=GENIE.Platform%3DAndroid)
- **iOS com Safari.** Abra o portal, use **Compartilhar** e **Adicionar à Tela de Início**. Ative **Abrir como App da Web** quando disponível, confirme e abra o ícone. [Manual do iPhone](https://support.apple.com/en-az/guide/iphone/iphea86e5236/26/ios/26)

### Opção de instalação na interface

O botão discreto **Instalar aplicativo** fica no rodapé do portal e no menu lateral do painel. Ele permanece oculto até que a instalação seja possível:

- **Android e navegadores Chromium:** aparece depois que o navegador sinaliza elegibilidade (`beforeinstallprompt`) e abre o prompt nativo ao ser acionado.
- **iPhone e iPad:** o Safari não oferece esse evento. Em HTTPS, o botão abre uma janela com os passos de **Compartilhar** e **Adicionar à Tela de Início**. Em outros navegadores do iOS, a janela orienta abrir o endereço no Safari.
- **Modo independente (`standalone`):** o botão não é exibido quando o app já roda instalado, e some depois do evento `appinstalled`.

Verifique a abertura na página inicial em janela própria. No DevTools, `matchMedia('(display-mode: standalone)').matches` indica quando a janela usa esse modo nos navegadores que o reportam.

## Offline, privacidade e atualização

O service worker mantém uma lista fixa com `/offline`, CSS, JavaScript, manifesto e ícones. O precache omite as credenciais e recusa redirecionamentos. Quando a rede responde, os cinco recursos estáticos da lista são regravados no cache, e as páginas nunca são. A página offline é renderizada sem sessão e oferece **Tentar novamente**. Ela recarrega sozinha quando a conexão volta. [Service worker](../public/sw.js) · [Rota offline](../routes/web.php)

Navegações consultam a rede primeiro. Quando a conexão falha, o usuário recebe o aviso offline. As respostas de campanhas, autenticação, painéis e doações ficam fora do Cache Storage. As rotas `/api/` e os envios de formulários seguem pela rede. O registro de doações exige conexão.

Após alterar recursos do precache, incremente a versão em `sw.js` (atualmente `v6`) junto da atualização dos arquivos. O Nginx serve esse script com `Cache-Control: no-cache`. Ao instalar a versão nova, o worker solicita os recursos novamente, assume as páginas e elimina caches anteriores com o prefixo do DoaFácil.

## Demonstração e validações

1. Com conexão ativa, instale e abra pelo ícone. Em um navegador desktop, confira **Application → Manifest** e **Service Workers** no DevTools.
2. Após a ativação, inspecione **Cache Storage**. Navegue até uma campanha e depois até **Minhas doações** com conta fictícia. A lista de entradas do cache deve continuar restrita aos seis recursos previstos.
3. Desconecte a rede pelo modo avião ou selecione **Offline** no DevTools e tente abrir outra página. Confira o aviso. Restabeleça a conexão e abra o portal.
4. Depois de uma atualização publicada, carregue o portal com rede. Verifique que a versão ativa mudou e que o cache anterior foi removido.

| Verificação | Evidência |
| --- | --- |
| Estrutura do manifesto e ícones | JSON lido corretamente e dimensões reais dos PNGs conferidas. O ícone de 180×180 foi gerado a partir do de 512×512, sem transparência. |
| Instalação e ativação do worker, cache e fallback | Eventos exercitados em Node.js com rede e Cache Storage simulados. Verificados o precache dos seis recursos, a regravação dos recursos estáticos com rede, a ausência de páginas autenticadas no cache, a exclusão de API e POST e o aviso offline. |
| Opção de instalação | No Chrome desktop, o botão ficou oculto e, com o user agent de iPhone, apareceu e abriu a janela com as instruções. O prompt nativo do Android e o ocultamento em modo independente não foram exercitados em dispositivo. |
| Elegibilidade e modo offline em navegador | Chrome e Edge foram verificados na auditoria anterior. A versão atual não foi reexaminada no navegador contra a URL publicada. [Auditoria](AUDITORIA_FINAL.md) |
| HTTPS publicado | Certificado funcionando e acesso confirmado no navegador, informado na implantação. [Infraestrutura](infraestrutura/infraestrutura-gcp.md) |

## Validações pendentes

Estas verificações **não foram realizadas** e dependem de dispositivos físicos na URL publicada:

- Instalação pelo Chrome no Android, abertura pelo ícone e janela independente.
- Adição à Tela de Início no Safari do iPhone, com ícone e modo independente.
- Comportamento offline em cada dispositivo e retorno à rede.
- Aparência do ícone `maskable` no Android.
- Atualização do service worker depois de uma nova publicação.
