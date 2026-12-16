# API REST do DoaFácil

A versão 1 oferece consultas públicas via JSON, sem sessão, token ou chave de API. O portal e a API consultam o mesmo banco MySQL. Use `http://localhost:8080` no ambiente local ou a origem HTTPS publicada no Google Cloud, `https://doafacil.35-209-22-105.sslip.io`.

## Endpoints

| Método e rota | Resultado |
| --- | --- |
| `GET /api/v1/campanhas` | Lista paginada de campanhas abertas e vigentes de instituições ativas. |
| `GET /api/v1/campanhas/{id}` | Detalhe de uma campanha que atende à mesma regra da listagem. |
| `GET /api/v1/instituicoes` | Lista paginada de instituições ativas, inclusive as que ainda estão sem campanha vigente. |
| `GET /api/v1/instituicoes/{id}` | Detalhe de uma instituição ativa, com a quantidade de campanhas públicas vigentes. |

O identificador é numérico e vem do campo `id` da listagem correspondente. A vigência inclui o dia de início e o dia de encerramento, quando informado, no fuso configurado pela aplicação. Campanhas com situação encerrada ou cancelada, início futuro, data final passada ou instituição inativa ficam indisponíveis.

## Parâmetros das listagens

| Parâmetro | Campanhas | Instituições | Regra |
| --- | --- | --- | --- |
| `search` | Trecho do título ou dos itens necessários | Trecho do nome | Texto opcional de até 160 caracteres. |
| `city` | Cidade da instituição | Cidade da instituição | Nome completo da cidade, até 255 caracteres, conforme a comparação do MySQL. |
| `institution_id` | Identificador da instituição | — | Inteiro positivo. ID sem campanhas públicas resulta em lista vazia. |
| `page` | Página | Página | Inteiro de 1 a 100000. Padrão 1. |
| `per_page` | Registros por página | Registros por página | Inteiro de 1 a 50. Padrão 12. |

Os filtros podem ser combinados. A ordenação das campanhas usa a data inicial e, em caso de empate, ID decrescentes. As instituições são ordenadas por nome e ID crescentes. Os links de paginação mantêm os filtros validados.

## Exemplos de respostas

Uma listagem retorna `data`, `links` e `meta`. Exemplo de consulta válida sem resultados.

```json
{
  "data": [],
  "links": {
    "first": "http://localhost:8080/api/v1/campanhas?page=1",
    "last": "http://localhost:8080/api/v1/campanhas?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": null,
    "last_page": 1,
    "links": [
      {"url": null, "label": "&laquo; Previous", "page": null, "active": false},
      {"url": "http://localhost:8080/api/v1/campanhas?page=1", "label": "1", "page": 1, "active": true},
      {"url": null, "label": "Next &raquo;", "page": null, "active": false}
    ],
    "path": "http://localhost:8080/api/v1/campanhas",
    "per_page": 12,
    "to": null,
    "total": 0
  }
}
```

O detalhe de campanha retorna um objeto em `data`. IDs e valores abaixo são ilustrativos.

```json
{
  "data": {
    "id": 3,
    "title": "Campanha Acadêmica de Alimentos",
    "description": "Arrecadação fictícia para a demonstração do portal.",
    "needs": "Arroz, feijão e leite em pó.",
    "start_date": "2026-12-16",
    "end_date": null,
    "institution": {
      "id": 1,
      "name": "Instituição DoaFácil Demonstração",
      "city": "Joaçaba",
      "state": "SC"
    }
  }
}
```

As instituições retornam `id`, `name`, `city` e `state`. O detalhe inclui `public_campaigns_count`.

```json
{
  "data": {
    "id": 1,
    "name": "Instituição DoaFácil Demonstração",
    "city": "Joaçaba",
    "state": "SC",
    "public_campaigns_count": 1
  }
}
```

Os API Resources usam uma lista explícita de campos. Dados de usuários, doações, contatos, documentos, endereços e caminhos de arquivos ficam fora das respostas.

## Códigos HTTP

| Código | Quando ocorre | Corpo |
| --- | --- | --- |
| `200` | Consulta válida, inclusive listagem vazia | `data` e, nas listas, `links` e `meta` |
| `404` | Rota, ID ou recurso público indisponível | `{"message":"Recurso não encontrado."}` |
| `422` | Parâmetro conhecido com formato ou valor inválido | `message` e `errors` por campo |
| `429` | Mais de 60 consultas por minuto por IP, somadas entre os quatro endpoints | `{"message":"Too Many Requests"}` e cabeçalho `Retry-After` |

Por exemplo, `GET /api/v1/campanhas?per_page=51` retorna `422`.

```json
{
  "message": "The per page field must be between 1 and 50.",
  "errors": {
    "per_page": ["The per page field must be between 1 and 50."]
  }
}
```

O Laravel entrega os erros da API em JSON mesmo quando a requisição omite `Accept` ou solicita HTML. O cliente pode usar `Retry-After` para saber em quantos segundos deve repetir a chamada.

## Demonstração no Insomnia

1. Crie uma coleção **DoaFácil** e uma variável de ambiente `base_url` com a origem sem barra final. Exemplo local `http://localhost:8080`. Use `Ctrl+Espaço` para inserir a variável na URL pelo preenchimento automático. [Variáveis de ambiente no Insomnia](https://developer.konghq.com/insomnia/environments/)
2. Crie as requisições `GET` da tabela e selecione **No Auth**. Na aba **Params**, informe os filtros abaixo. O Insomnia codifica o valor `Joaçaba` na URL.

| Requisição | Parâmetros em **Params** |
| --- | --- |
| `{{ _.base_url }}/api/v1/instituicoes` | `city=Joaçaba` e `per_page=2` |
| `{{ _.base_url }}/api/v1/instituicoes/{id}` | Substitua `{id}` na URL pelo `id` retornado na lista. |
| `{{ _.base_url }}/api/v1/campanhas` | `search=arroz`, `city=Joaçaba`, `institution_id` com o ID obtido antes e `per_page=2` |
| `{{ _.base_url }}/api/v1/campanhas/{id}` | Substitua `{id}` pelo ID da campanha retornada. |

3. Exiba o status `200` e o corpo JSON. Mostre `data`, `meta.total` e os links de paginação. Compare título e instituição com o portal.
4. Envie `per_page=51` para reproduzir o `422` e troque o ID do detalhe por `0` para conferir o `404`. Remova `Accept` ou envie `Accept: text/html` para demonstrar o formato JSON dos erros.

Use `https://doafacil.35-209-22-105.sslip.io` como `base_url` na gravação. Carregue previamente dados de demonstração e confira a vigência da campanha. [Guia de publicação e dados fictícios](DEPLOY.md#5-administrador-e-dados-de-demonstração)

## Situação na origem publicada

| Verificação | Situação |
| --- | --- |
| `GET /api/v1/...` em `https://doafacil.35-209-22-105.sslip.io` | `200` com resposta JSON, informado na implantação. |
| Listagens com registros de demonstração, `search`, `city`, `institution_id`, `page` e `per_page` | Pendente. Depende da criação da instituição e da campanha fictícias. |
| Detalhes por ID | Pendente. |
| Erros `404`, `422` e `429` na URL pública | Pendente. Verificados apenas no kernel do Laravel, em ambiente de teste. |
| Demonstração no Insomnia | Pendente. |

A API usa o mesmo MySQL do portal. Sem campanhas vigentes de instituições ativas, as listagens retornam `data` vazio com `200`.
