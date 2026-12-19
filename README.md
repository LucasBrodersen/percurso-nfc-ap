# Percurso NFC — Activity Provider (Inven!RA)

Activity Provider para a cadeira de **Arquitetura e Padrões de Software**, mestrado MEIW 2026/27.

A ideia: o aluno percorre pontos físicos num campus (ou jardim, museu, etc.) e em cada ponto lê uma etiqueta NFC ou QR code. O professor vê o progresso na Inven!RA.

Nesta versão já estão os 5 serviços base da Inven!RA, o Provide activity (entrada do aluno), a página de etiquetas para o professor e o check-in nos pontos. A parte NFC/QR usa o padrão **Abstract Factory** (semanas 2–3, tópico 4). Os analytics por agora ainda são dados de exemplo.

## Serviços

| Serviço | Método | Caminho | O que faz |
|---------|--------|---------|-----------|
| config_url | GET | /config | HTML de configuração |
| json_params_url | GET | /params | Parâmetros em JSON |
| user_url | GET | /deploy?activityID=... | Deploy, devolve URL do percurso |
| analytics_list_url | GET | /analytics-list | Lista de analytics |
| analytics_url | POST | /analytics | Recebe `{"activityID":"..."}`, devolve analytics |
| Provide activity | POST | /percurso | Recebe `activityID`, `Inven!RAstdID` e `json_params`; guarda params |
| Etiquetas | GET | /etiquetas?activityID=... | Conteúdo de cada etiqueta NFC / QR |
| Check-in | GET | /t/{activityID}/{ponto} | URL aberto ao ler a etiqueta; valida e regista |

Mais: `GET /` devolve o JSON de registo (os 5 URLs) e `GET /analise?APAnID=...` mostra analíticas qualitativas.

### Parâmetros

- `codigo_percurso` — identificador do percurso
- `pontos` — JSON com os pontos (id, nome, pergunta, resposta, obrigatorio)
- `ordem_sequencial` — se têm de ser visitados por ordem
- `tempo_limite_min` — tempo máximo (minutos)
- `tecnologia` — `nfc` ou `qr`
- `instrucoes` — texto livre para os alunos

### Analytics

Quantitativas: `pontos_visitados`, `percurso_completo`, `respostas_certas`, `ordem_respeitada`, `tempo_total_min`

Qualitativas (devolvem URL): `sequencia_pontos`, `pontos_obrigatorios_em_falta`

## Abstract Factory

O problema: NFC e QR registam a passagem de formas diferentes, mas cada tecnologia precisa de dois objetos que combinam entre si — um **codificador** (gera o conteúdo do ponto) e um **validador** (confirma a leitura no check-in). Não faz sentido usar um codificador QR com um validador NFC.

A solução: a interface `FabricaRegisto` define `criarCodificador()` e `criarValidador()`. Há uma fábrica concreta por tecnologia (`FabricaNfc`, `FabricaQr`). O `FabricasRegisto::para($params)` é o único sítio que sabe qual é qual — escolhe pelo parâmetro `tecnologia`.

Para adicionar outra tecnologia (ex: beacons BLE) basta criar mais uma fábrica e os dois produtos.

```
src/Registo/
  FabricaRegisto.php      interface (fábrica abstrata)
  CodificadorPonto.php    interface (produto A)
  ValidadorLeitura.php    interface (produto B)
  FabricaNfc.php          fábrica NFC  -> CodificadorNfc + ValidadorNfc
  FabricaQr.php           fábrica QR   -> CodificadorQr  + ValidadorQr
  FabricasRegisto.php     escolhe a fábrica a partir do parâmetro "tecnologia"
  IdEtiqueta.php          hash da etiqueta NFC
  TokenQr.php             assinatura HMAC do token QR
```

O segredo para as assinaturas vem de `AP_SEGREDO` (env var). Em dev usa um valor fixo.

## Padrão de estrutura: Decorator

O check-in original só fazia a validação base (NFC ou QR). Mas o formador pode configurar regras extra — visitar os pontos por ordem, ter um tempo limite, etc. Cada regra é um **Decorator** que embrulha o validador base e acrescenta a sua verificação antes de delegar.

A interface é a mesma `ValidadorLeitura` da Abstract Factory: `validar($activityId, $pontoId, $query)` → `['valida' => bool, 'motivo' => string]`. Os decorators recebem o validador interior no construtor e só chamam `parent::validar()` se a sua condição passar.

O `MontadorValidador` lê os params da atividade e monta a cadeia — se `ordem_sequencial` estiver ativo, embrulha com `ValidadorOrdem`; se `tempo_limite_min > 0`, embrulha com `ValidadorTempoLimite`. Os decorators precisam de saber quem é o aluno, o que vem do cookie `percurso_std` (definido no Provide activity).

```
src/Validacao/
  ValidadorDecorator.php     classe abstrata, delega ao interior
  ValidadorOrdem.php         verifica se o ponto é o próximo da sequência
  ValidadorTempoLimite.php   verifica se o aluno ainda está dentro do tempo
  MontadorValidador.php      monta a cadeia a partir dos params
```

Para adicionar outra regra (ex: limite de tentativas por ponto) basta criar mais um decorator e adicioná-lo ao montador.

## Como correr

```bash
php -S localhost:8000 public/index.php
```

Testar:
```
curl localhost:8000/config
curl localhost:8000/params
curl "localhost:8000/deploy?activityID=teste123"
curl localhost:8000/analytics-list
curl -X POST localhost:8000/analytics -H "Content-Type: application/json" -d '{"activityID":"teste123"}'

# simular entrada de um aluno (QR)
curl -X POST localhost:8000/percurso -H "Content-Type: application/json" \
  -d '{"activityID":"teste123","Inven!RAstdID":"1001","json_params":{"tecnologia":"qr","pontos":"[{\"id\":\"P1\",\"nome\":\"Portão\",\"pergunta\":\"Ano?\"}]"}}'

# ver etiquetas e depois abrir um dos URLs /t/... para check-in
curl "localhost:8000/etiquetas?activityID=teste123"
```

Erros: 405 método errado, 400 falta activityID ou JSON inválido, 404 rota inexistente, 403 leitura recusada.

## Deploy (Render)

Dockerfile com PHP 8.3 + Apache. No Render: New > Web Service > Docker. A porta vem da variável `PORT`.

## Estrutura

```
public/index.php        router
src/Servicos.php        lógica dos serviços
src/Registo/            Abstract Factory (NFC/QR)
src/Validacao/          Decorator (ordem, tempo limite)
src/Http.php            respostas HTTP e CORS
src/Repositorio.php     persistência em JSON
data/exemplo.json       dados de teste (3 alunos)
Dockerfile              para o Render
```

## TODO

- Calcular analytics a partir das leituras reais em vez do exemplo.json
- Página do aluno com resposta às perguntas
- Validação melhor do JSON dos pontos
