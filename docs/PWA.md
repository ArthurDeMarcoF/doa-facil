# PWA do DoaFácil

O portal usa recursos nativos do navegador. O manifesto define nome, tema, escopo `/`, início em `/`, modo `standalone` e ícones PNG de 192×192 e 512×512. Os layouts público e autenticado anunciam o manifesto e o ícone para a tela inicial da Apple. O JavaScript registra `/sw.js` na raiz. [Manifesto](../public/manifest.webmanifest) · [Registro](../public/js/app.js)

## Instalação

Use a origem HTTPS publicada. Em uma máquina de desenvolvimento, `http://localhost:8080` também habilita os recursos de contexto seguro. Um celular em outro dispositivo deve usar o endereço HTTPS da aplicação. A opção de instalação depende do navegador e do sistema. [Critérios de instalação de PWAs](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Making_PWAs_installable)

- **Android com Chrome.** Abra o portal, toque no menu e use **Adicionar à tela inicial** e **Instalar** ou a opção de instalação disponível. Confirme e abra **DoaFácil** pelo ícone. [Ajuda do Chrome](https://support.google.com/chrome/answer/9658361?hl=pt-BR&co=GENIE.Platform%3DAndroid)
- **iOS com Safari.** Abra o portal, use **Compartilhar** e **Adicionar à Tela de Início**. Ative **Abrir como App da Web** quando disponível, confirme e abra o ícone. [Manual do iPhone](https://support.apple.com/en-az/guide/iphone/iphea86e5236/26/ios/26)

Verifique a abertura na página inicial em janela própria. No DevTools, `matchMedia('(display-mode: standalone)').matches` indica quando a janela usa esse modo nos navegadores que o reportam.

## Offline, privacidade e atualização

O service worker mantém uma lista fixa com `/offline`, CSS, JavaScript, manifesto e ícones. O precache omite as credenciais e recusa redirecionamentos. A página offline é renderizada sem sessão. [Service worker](../public/sw.js) · [Rota offline](../routes/web.php)

Navegações consultam a rede primeiro. Quando a conexão falha, o usuário recebe o aviso offline. As respostas de campanhas, autenticação, painéis e doações ficam fora do Cache Storage. As rotas `/api/` e os envios de formulários seguem pela rede. O registro de doações exige conexão.

Após alterar recursos do precache, incremente a versão em `sw.js` junto da atualização dos arquivos. O Nginx serve esse script com `Cache-Control: no-cache`. Ao instalar a versão nova, o worker solicita os recursos novamente, assume as páginas e elimina caches anteriores com o prefixo do DoaFácil.

## Demonstração e validações

1. Com conexão ativa, instale e abra pelo ícone. Em um navegador desktop, confira **Application → Manifest** e **Service Workers** no DevTools.
2. Após a ativação, inspecione **Cache Storage**. Navegue até uma campanha e depois até **Minhas doações** com conta fictícia. A lista de entradas do cache deve continuar restrita aos seis recursos previstos.
3. Desconecte a rede pelo modo avião ou selecione **Offline** no DevTools e tente abrir outra página. Confira o aviso. Restabeleça a conexão e abra o portal.
4. Depois de uma atualização publicada, carregue o portal com rede. Verifique que a versão ativa mudou e que o cache anterior foi removido.

| Verificação | Evidência |
| --- | --- |
| Estrutura do manifesto e ícones | JSON lido corretamente e dimensões reais dos dois PNGs conferidas nesta entrega. |
| Instalação e ativação do worker, cache e fallback | Eventos exercitados em Node.js com rede e Cache Storage simulados. Foram verificados o precache, a remoção da versão antiga, o aviso offline e a exclusão de API e POST. |
| Elegibilidade e modo offline em navegador | Chrome e Edge foram verificados na auditoria anterior. A versão atual ainda requer ensaio em navegador com a origem servida. [Auditoria](AUDITORIA_FINAL.md) |
| Instalação e execução em dispositivos físicos | Android e iOS pendentes de ensaio na origem HTTPS, incluindo abertura pelo ícone, modo independente, offline e atualização. |
