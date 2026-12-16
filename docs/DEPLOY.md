# Publicação do DoaFácil

O Compose de produção empacota PHP 8.4 com Laravel 13, Nginx e Caddy em imagens com código e configuração. O Caddy recebe HTTP/HTTPS, obtém e renova o certificado e encaminha as requisições ao Nginx. PHP-FPM e MySQL 8.4 ficam em redes internas. As portas públicas do Compose são TCP 80 e 443. [Compose de produção](../compose.prod.yaml) · [Arquitetura](diagramas/ARQUITETURA_ATUAL.md)

## Ambiente publicado

O DoaFácil está publicado no **Google Cloud Platform** (Compute Engine) em <https://doafacil.35-209-22-105.sslip.io>. As validações da implantação e as pendências estão registradas em [Infraestrutura implantada](infraestrutura/infraestrutura-gcp.md).

| Item | Valor |
| --- | --- |
| Instância | `doafacil` · região `us-central1` (Iowa) · zona `us-central1-f` |
| Máquina | `e2-medium` · 2 vCPUs compartilhadas · 4 GB de memória |
| Sistema | Ubuntu 24.04 LTS Minimal · disco permanente padrão de 30 GB |
| Contêineres | Docker Engine 29.10.2 · Docker Compose 5.8.1 · projeto `doafacil-prod` |
| Pilha | Caddy (HTTPS e proxy), Nginx, Laravel 13 com PHP 8.4 e MySQL 8.4 |
| DNS | sslip.io (`doafacil.35-209-22-105.sslip.io` resolve para `35.209.22.105`) |
| Custeio | Créditos de avaliação gratuita do Google Cloud |

Resultado da implantação inicial, informado pelo responsável: build das três imagens de produção, quatro contêineres `healthy`, migrations aplicadas, página inicial, login e API REST com HTTP 200 (a API com JSON), certificado HTTPS funcionando e acesso confirmado no navegador. Ainda **não** foram verificados na origem publicada o login com contas dos três perfis, os dados de demonstração, a API com registros, a responsividade e o PWA em dispositivos físicos. [Pendências](infraestrutura/infraestrutura-gcp.md#validações-pendentes)

Os passos abaixo valem para qualquer VM Linux com Docker, inclusive a instância do Compute Engine, e servem para repetir ou atualizar a publicação. Os valores entre `<…>` são placeholders. Não registre segredos neste repositório.

## 1. Acesso e infraestrutura

Use uma VM ou VPS Ubuntu LTS com Docker Engine, Compose V2, acesso de saída a GitHub, Docker Hub, repositórios do Ubuntu e autoridades ACME. Reserve espaço para imagens, banco, uploads e cópias de segurança. Para a demonstração inicial, 2 vCPUs, 4 GB de RAM e 25 GB livres são um ponto de partida. Acompanhe o consumo durante o build e o ensaio.

| Placeholder | Valor a obter |
| --- | --- |
| `<IP_OU_HOST_SSH>` | IP ou nome alcançável da VPS para administração |
| `<PORTA_SSH>` e `<USUARIO_SSH>` | Porta e conta autorizada com chave SSH e `sudo` |
| `<DIRETORIO_APP>` | Caminho absoluto escolhido na VPS para o checkout, gravável pela conta SSH |
| `<REF_PUBLICADA>` | Tag ou commit revisado e disponível no GitHub |
| `<DOMINIO_PUBLICO>` | Domínio ou subdomínio que apontará para a VPS, sem protocolo ou barra |
| `<DIRETORIO_BACKUP>` | Caminho absoluto privado fora do checkout, com espaço para o dump e os arquivos |

No firewall do provedor (no Google Cloud, as regras de firewall da rede VPC aplicadas à instância), libere a porta SSH definida para a origem administrativa e TCP 80/443 para o público. Confirme que as duas portas web estão livres na VPS. No terminal local, conecte-se usando os valores reais.

```sh
ssh -p '<PORTA_SSH>' '<USUARIO_SSH>@<IP_OU_HOST_SSH>'
```

Na VPS, prepare o Ubuntu. Se o Docker Engine e o plugin Compose já estiverem disponíveis, confira as versões e prossiga para o DNS. O exemplo usa o repositório oficial do Docker para Ubuntu. [Instalação do Docker no Ubuntu](https://docs.docker.com/engine/install/ubuntu/)

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl git openssl

sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
. /etc/os-release
sudo tee /etc/apt/sources.list.d/docker.sources >/dev/null <<EOF
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: ${UBUNTU_CODENAME:-$VERSION_CODENAME}
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
EOF

sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
sudo docker version
sudo docker compose version
sudo ss -ltn
```

## 2. DNS e HTTPS

No painel DNS, adicione um registro `A` para `<DOMINIO_PUBLICO>` com o IPv4 público da VPS. Na implantação atual, o sslip.io dispensa esse registro: o nome `doafacil.35-209-22-105.sslip.io` resolve automaticamente para `35.209.22.105`. Por isso o IP externo da instância precisa ser estático. Se ele mudar, o nome muda junto e `APP_DOMAIN` deve ser atualizado. Use `AAAA` somente se houver IPv6 funcional até as portas 80 e 443. Aguarde a propagação e confira no terminal local com `nslookup '<DOMINIO_PUBLICO>'`.

Com o DNS resolvendo e as portas acessíveis, o Caddy usa HTTPS automático por ACME e redireciona HTTP. O volume `caddy-data` preserva os certificados entre atualizações. O Laravel confia apenas em `172.30.240.2`, o endereço do Caddy na rede Docker deste Compose. O Caddy define o encaminhamento de IP e protocolo e remove `X-Forwarded-Port` recebido do cliente. Em caso de conflito da rede `172.30.240.0/29` na VPS, ajuste a sub-rede, a faixa dinâmica, o IP fixo do Caddy e `APP_TRUSTED_PROXIES` em conjunto antes da primeira subida. [HTTPS automático](https://caddyserver.com/docs/automatic-https) · [Cabeçalhos do proxy Caddy](https://caddyserver.com/docs/caddyfile/directives/reverse_proxy)

## 3. Código e segredos na VPS

```bash
APP_DIR='<DIRETORIO_APP>'
RELEASE='<REF_PUBLICADA>'
git clone https://github.com/ArthurDeMarcoF/doa-facil.git "$APP_DIR"
cd "$APP_DIR"
git switch --detach "$RELEASE"
git rev-parse HEAD
```

Em uma primeira instalação com volumes vazios, gere uma chave AES-256 de 32 bytes no formato `base64:…` do Laravel, mais duas senhas independentes para o MySQL. O bloco preenche o arquivo privado sem imprimir os valores. Se `.env.production` já existir, preserve as credenciais e a chave cadastradas.

```bash
(
  set -euo pipefail
  cd "$APP_DIR"
  umask 077
  set -o noclobber
  # Falha se o arquivo já existir.
  doafacil_key="$(openssl rand -base64 32)"
  doafacil_db_password="$(openssl rand -hex 32)"
  doafacil_root_password="$(openssl rand -hex 32)"
  sed \
    -e "s|^APP_KEY=$|APP_KEY=base64:$doafacil_key|" \
    -e "s|^DB_PASSWORD=$|DB_PASSWORD=$doafacil_db_password|" \
    -e "s|^MYSQL_ROOT_PASSWORD=$|MYSQL_ROOT_PASSWORD=$doafacil_root_password|" \
    .env.production.example > .env.production
)
chmod 600 .env.production
doafacil_domain='<DOMINIO_PUBLICO>'
sed -i "s|^APP_DOMAIN=.*$|APP_DOMAIN=$doafacil_domain|" .env.production
chmod 600 .env.production
```

Guarde `.env.production` em um cofre autorizado para recuperação. `APP_URL` é derivada de `APP_DOMAIN`. O Compose define `APP_ENV=production`, `APP_DEBUG=false`, cookies `Secure`, `HttpOnly` e `SameSite=Lax`, e sessões criptografadas no banco. As senhas de inicialização do MySQL só são aplicadas quando o volume de banco está vazio.

## 4. Build, banco e abertura do acesso público

Use a função abaixo na sessão SSH a partir de `<DIRETORIO_APP>`. Ela seleciona o projeto e arquivo de produção. Repita a definição em novas sessões SSH.

```bash
cd '<DIRETORIO_APP>'
dc() { sudo docker compose --project-name doafacil-prod --env-file .env.production -f compose.prod.yaml "$@"; }

(
  set -euo pipefail
  dc config --quiet
  dc build --pull
  dc up -d --wait mysql app
  dc exec app php artisan migrate --force
  dc exec app php artisan migrate:status
)
```

A tabela `sessions` é criada por uma migration própria. Sem ela, as requisições que iniciam sessão retornam HTTP 500 com `SESSION_DRIVER=database`. Confirme com `migrate:status` que todas as migrations constam como executadas. O build usa as versões de `composer.lock`, sem dependências de desenvolvimento, com autoload otimizado. O código é empacotado nas imagens e o PHP roda como `www-data`. Os volumes `mysql-data` e `app-files` guardam o banco e os arquivos enviados.

## 5. Administrador e dados de demonstração

Na sessão SSH, crie uma conta inicial com o nome e o e-mail do operador autorizado. Use uma senha exclusiva de 20 a 72 caracteres ASCII gerada em um gerenciador de senhas. O comando solicita e confirma a senha sem eco no terminal e grava seu hash. Se o e-mail já estiver em uso, a criação falha e a conta existente é preservada.

```bash
dc exec app php artisan app:create-admin && dc up -d --wait
```

Prepare os dados pela interface, após verificar o HTTPS. Use contas de apresentação com senhas exclusivas, armazenadas fora do repositório e do vídeo. O seeder com as credenciais do README é exclusivo do ambiente local.

1. Entre como administrador e cadastre a instituição ativa **Instituição DoaFácil Demonstração**, cidade **Joaçaba**, UF **SC**, descrição indicando que os dados são fictícios, telefone `(00) 0000-0000` e e-mail `instituicao@doafacil.demo.test`. Deixe documento e endereço em branco.
2. Na edição da instituição, use **Cadastrar e vincular novo representante** para criar uma conta de apresentação com e-mail fictício, como `representante@doafacil.demo.test`. Entre com essa conta e publique **Campanha Acadêmica de Alimentos**, com os itens **arroz, feijão e leite em pó**, situação aberta, início já atingido e fim posterior à apresentação ou em branco.
3. Consulte a campanha em uma janela anônima para obter o endereço e confirme que a instituição aparece na API. Cadastre um doador fictício em `/cadastro`, registre uma doação de **2 kg de arroz** e confira o comprovante e o estado **Pendente** em **Minhas doações**.
4. Se a apresentação incluir o recebimento, abra **Doações** com a conta de representante, confirme a entrega fictícia e mostre a situação **Recebida** na conta de doador. Consulte as listas da API com os filtros do roteiro e registre os IDs gerados. [Guia da API](API.md#demonstração-no-insomnia)

## 6. Verificação do ambiente

```bash
dc ps
dc exec nginx nginx -t
dc logs --tail=60 caddy nginx app mysql
dc exec app php artisan route:list --path=api
```

De fora da VPS, execute em um terminal com cURL. Em PowerShell, use `curl.exe` se `curl` for um alias.

```sh
curl -I 'http://<DOMINIO_PUBLICO>/'
curl -fsS 'https://<DOMINIO_PUBLICO>/up'
curl -fsS 'https://<DOMINIO_PUBLICO>/manifest.webmanifest'
curl -fsS 'https://<DOMINIO_PUBLICO>/api/v1/campanhas?per_page=2'
```

Confirme o redirecionamento para HTTPS, o certificado confiável, a ausência de conteúdo misto e a presença de `Secure`, `HttpOnly` e `SameSite=Lax` no cookie de sessão. Em `dc ps`, confirme que somente o Caddy tem portas publicadas. Valide o fluxo de login e doação. No Insomnia, confira dados do MySQL e as respostas `200`, `404`, `422` e `429`. Faça o ensaio de instalação e modo offline no navegador e nos dispositivos disponíveis. [PWA](PWA.md) · [Responsividade](RESPONSIVIDADE.md)

Os healthchecks cobrem aceitação de conexões pelo FPM, consulta autenticada ao MySQL, execução de `/up` pelo Nginx e disponibilidade do processo Caddy. A verificação externa em HTTPS confirma a emissão do certificado. O Laravel escreve em `stderr` e o Docker mantém até cinco arquivos de 10 MB por contêiner.

## 7. Atualização e manutenção

Planeje uma janela de manutenção. Na versão que está em execução, registre `git rev-parse HEAD`, faça o backup do passo 8 e deixe a entrada web parada. Na pasta do projeto, selecione a nova versão e aplique a atualização.

```bash
(
  set -euo pipefail
  git status --short
  git fetch --tags origin
  git switch --detach '<REF_PUBLICADA>'
  dc config --quiet
  dc build --pull
  dc up -d --wait app
  dc exec app php artisan migrate --force
  dc up -d --wait
  dc ps
)
```

Execute a verificação externa novamente. O nome do projeto, os volumes e a `APP_KEY` devem permanecer os mesmos. Preserve os volumes ao recriar serviços. Use migrations incrementais e confira sua compatibilidade com a versão anterior antes de planejar reversão. Se a reversão do código for compatível com o esquema, volte à referência anterior e reconstrua as imagens. Se também precisar reverter dados ou esquema, restaure a cópia do passo 8 em destino vazio.

## 8. Backup e recuperação

Na VPS, faça o dump do banco e a cópia de `storage/app` na mesma janela. Pare Caddy e Nginx para interromper novas gravações pela interface e aguarde o encerramento do Nginx antes de copiar. Evite gravações administrativas durante o backup.

```bash
cd '<DIRETORIO_APP>'
BACKUP_DIR='<DIRETORIO_BACKUP>'
(
  set -euo pipefail
  dc stop caddy nginx
  umask 077
  mkdir -p "$BACKUP_DIR"
  cd "$BACKUP_DIR"
  snapshot_name="$(date -u +%Y%m%dT%H%M%SZ)"
  mkdir "$snapshot_name"
  cd "$snapshot_name"
  printf 'Diretório do backup: %s\n' "$PWD"
  # O Compose precisa ser chamado a partir do checkout.
  (cd '<DIRETORIO_APP>' && dc exec -T mysql sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF --skip-add-drop-table -uroot "$MYSQL_DATABASE"') \
    | gzip > database.sql.gz
  (cd '<DIRETORIO_APP>' && dc exec -T app tar -C /var/www/html/storage/app -czf - .) > uploads.tar.gz
  gzip -t database.sql.gz
  tar -tzf uploads.tar.gz >/dev/null
  sha256sum database.sql.gz uploads.tar.gz > SHA256SUMS
)
```

Se a cópia estiver íntegra e for apenas uma janela de backup, retome com `dc up -d --wait`. Em uma atualização, prossiga para o passo 7 antes de retomar. Copie o conjunto para armazenamento privado e criptografado fora da VPS, com acesso restrito. Guarde a referência Git e a configuração secreta no cofre. O Caddy pode emitir novo certificado se o volume de TLS for perdido.

Para recuperar, prepare uma instalação de destino **com banco e volume de uploads vazios**, configure a chave original e use a referência Git correspondente ao backup. Antes de migrar ou subir Caddy e Nginx, copie os arquivos do backup para a VPS e execute.

```bash
cd '<DIRETORIO_APP>'
SNAPSHOT='<DIRETORIO_ABSOLUTO_DO_SNAPSHOT>'
(
  set -euo pipefail
  (cd "$SNAPSHOT" && sha256sum -c SHA256SUMS)
  dc up -d --wait mysql app
  db_tables="$(dc exec -T mysql sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -N -uroot "$MYSQL_DATABASE" -e "SHOW TABLES"')"
  if [ -n "$db_tables" ]; then
    echo 'Use um banco vazio para a recuperação.' >&2
    exit 1
  fi
  gzip -dc "$SNAPSHOT/database.sql.gz" \
    | dc exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot "$MYSQL_DATABASE"'
  dc exec -T app tar --no-same-owner -C /var/www/html/storage/app -xzf - < "$SNAPSHOT/uploads.tar.gz"
  dc exec app php artisan migrate:status
  dc up -d --wait
)
```

Antes de reabrir a aplicação, confira o sucesso da importação e da extração. Após a recuperação, confirme o login, a consulta da campanha, o acesso às imagens e os registros de doação. Execute migrations incrementais em uma atualização posterior, após verificar os dados na versão restaurada.

## 9. Solução de problemas

| Sintoma | Causa e ação |
| --- | --- |
| HTTP 500 na página inicial ou no login logo após a primeira subida | Faltava a tabela `sessions` no banco de produção. A migration `2026_12_16_000000_create_sessions_table` a cria. Execute `dc exec app php artisan migrate --force` e confirme com `migrate:status`. Os logs de `app` e `nginx` estão em `dc logs --tail=60 app nginx`. |
| Certificado não é emitido | Confirme que o nome resolve para o IP da instância e que as portas TCP 80 e 443 estão liberadas no firewall da rede e abertas na VM. Consulte `dc logs caddy`. |
| URL deixou de abrir depois de reiniciar a instância | Se o IP externo não for estático, ele pode ter mudado e o nome sslip.io acompanha o IP. Reserve o IP ou atualize `APP_DOMAIN` e recrie o Caddy. |
