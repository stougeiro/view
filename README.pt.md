[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# View

Uma camada de view leve e agnóstica de engine para PHP. Ela resolve
identificadores de view (notação de pontos e aliases) em caminhos de arquivo,
mescla dados globais e locais e renderiza templates através de uma engine
substituível — tudo atrás das interfaces de `stougeiro/view-contract`. Sem
helpers globais, sem estado oculto, sem cache: injeção de dependência pura.

## ✨ Recursos

- **Orientada a contratos**  
  Implementa `ViewManagerInterface` e `AliasManagerInterface` de
  `stougeiro/view-contract`, renderizando através de qualquer implementação de
  `ViewEngineInterface` — mantendo sua aplicação desacoplada da implementação de
  renderização.

- **Engines substituíveis**  
  `PhpEngine` é o padrão sem dependências. Substitua por qualquer implementação
  de `ViewEngineInterface` — o manager não se importa com como as views são
  compiladas ou renderizadas.

- **Notação de pontos e aliases**  
  `pages.about` resolve dentro da raiz de storage, enquanto `admin:sidebar`
  resolve dentro de um diretório de alias registrado — ambos produzindo um
  caminho de arquivo completo.

- **Dados compartilhados**  
  `share()` acumula dados globais para toda renderização; dados locais passados
  para `render()` sempre vencem em conflitos de chave.

- **Sem helpers globais**  
  Tudo é ligado por construtores, tornando o pacote trivial de testar e
  impossível de acoplar acidentalmente.

- **A proposta, não um placeholder**  
  `PhpEngine` é uma engine completa para o caso simples: templates em PHP puro,
  sem compilador, sem warm-up, sem cache. Sem decorações, sem recursos de
  conforto. Uma base de performance respeitável entregue com máxima simplicidade.

Curioso para comparar com Twig, Blade, Plates e similares? Veja a
[comparação](COMPARISON.md).

---

## 📦 Instalação

Instale via Composer:

```bash
composer require stougeiro/view
```

## 🚀 Exemplo de uso

### Uso básico

```php
use STDW\View\Engine\PhpEngine;
use STDW\View\ViewConfig;
use STDW\View\ViewManager;

$config = new ViewConfig([
    'storage' => __DIR__ . '/views',
    'extension'    => '.php',          // opcional (padrão)
    'aliases'      => [                // opcional
        'admin' => __DIR__ . '/views/admin',
    ],
]);

$view = new ViewManager($config, new PhpEngine());

// Dados compartilhados com toda renderização
$view->share(['site' => 'My App', 'locale' => 'pt_BR']);

// Notação de pontos → {storage}/pages/about.php
echo $view->render('pages.about', ['title' => 'About']);

// Alias → {alias}/sidebar.php
echo $view->render('admin:sidebar');

// Aliases também podem ser registrados em runtime
$view->alias('blog', __DIR__ . '/blog/views');
echo $view->render('blog:post', ['slug' => 'hello-world']);
```

### Templates

Templates são arquivos PHP puros. Os dados chegam como variáveis:

```php
<!-- {storage}/pages/about.php -->
<h1><?= $this->echo($title) ?></h1>
<p>Locale: <?= $locale ?></p>
```

As diretivas são PHP nativo — `if`, `foreach`, `echo`, tudo. Nada de `{{ }}`
para aprender. Templates também recebem `$this`, um `TemplateContext` com seis
métodos para herança de layout e saída segura:

| Método | Papel |
|---|---|
| `echo($value)` | Escapa o valor (`ENT_QUOTES \| ENT_SUBSTITUTE`, UTF-8) e retorna saída segura para HTML. |
| `extends('view.name')` | Declara o layout pai. A primeira chamada vence. |
| `include('admin:sidebar')` | Renderiza outra view por identificador e ecoa o resultado. |
| `block('name')` | Abre um bloco. Blocos não podem ser aninhados. |
| `endblock()` | Fecha o bloco. A primeira definição vence. |
| `yield('name', $default)` | Produz um bloco, ou `$default` quando ninguém o definiu. |

`echo` nativo imprime conteúdo cru; `$this->echo($value)` é o escape padrão.
Prefira `<?= $this->echo($var) ?>` para qualquer coisa que possa carregar dados
de usuário e mantenha `echo` cru apenas para markup em que você confia
explicitamente.

```php
<!-- {storage}/layouts/main.php -->
<html>
<head>
    <title><?= $this->yield('title', 'Untitled') ?></title>
</head>
<body>
    <?= $this->yield('content') ?>
    <?php $this->include('admin:sidebar') ?>
</body>
</html>
```

```php
<!-- {storage}/pages/home.php -->
<?php $this->extends('layouts.main') ?>

<?php $this->block('title') ?>Home<?php $this->endblock() ?>

<?php $this->block('content') ?>
    <p>Hello <?= $this->echo($name) ?></p>
<?php $this->endblock() ?>
```

`extends` encadeia por qualquer número de níveis e ciclos são detectados. Uma
view sem `extends` ainda renderiza como template independente.

Esses seis métodos são tudo o que um template pode chamar — `$this` é uma
fachada. A maquinaria de renderização por trás dele (`takeParent`, `enterPass`,
controle de blocos) vive no `STDW\View\Spec\RenderContext` interno e é
inacessível a partir de um template; chamar um método interno gera um `Error` do
PHP.

Há um único ponto de entrada para variáveis: `render($view, $data)` mais
`share()`. Toda passagem de layout e todo `include()` recebe exatamente esses
dados — `include()` não aceita variáveis extras. Uma consequência: uma variável
reatribuída localmente em um template (ex.: `$title = strtoupper($title)`) não é
visível para o template incluído. Blocos capturam *saída*; um bloco definido em
um template sem `extends` só aparece através de `yield()` no mesmo arquivo.

### Tratamento de erros

Toda falha é uma exceção nomeada em `STDW\View\Exception`, estendendo os tipos
SPL que você já captura:

| Exceção | Estende | Lançada quando |
|---|---|---|
| `ViewConfigException` | `InvalidArgumentException` | A configuração ou um registro de `alias()` é inválido (storage e extension devem ser strings não vazias, nome de alias seguindo `[A-Za-z0-9]`). |
| `ViewIdentifierException` | `InvalidArgumentException` | O identificador de view está vazio, malformado, contém caracteres de controle, tem mais de um `:` ou referencia um alias desconhecido. |
| `ViewNotFoundException` | `RuntimeException` | O arquivo de template resolvido não existe no disco. |
| `ViewRenderException` | `RuntimeException` | A herança de template ou uso de blocos é inválido (`extends`/`include` cíclico, bloco aninhado/órfão/não fechado, `extends()` dentro de um `include()`). |

```php
use STDW\View\Exception\ViewIdentifierException;

try {
    echo $view->render('admin:sidebar');
} catch (ViewIdentifierException $e) {
    echo $e->getMessage(); // "alias 'admin' is not registered."
}
```

---

## 🔒 Limites de segurança

- **Templates são código.** Quem pode criar ou editar um template executa PHP.
  Trate a autoria de templates como confiável; nunca permita que usuários finais
  criem arquivos de template.
- **Aliases declaram diretórios confiáveis.** `alias($name, $path)` aponta para
  uma raiz que você controla — o caminho é uma decisão do desenvolvedor, nunca
  entrada de usuário.
- **Identificadores são entrada não confiável.** `..`, caminhos absolutos,
  barras invertidas, traversal percent-encoded e stream wrappers (`php://`,
  `phar://`) não conseguem escapar da raiz de storage ou da raiz do alias:
  segmentos `..` são removidos, o identificador é sempre prefixado e verificado
  com `is_file`, e bytes de controle são rejeitados com
  `ViewIdentifierException`.
- **A fachada é a única superfície do template.** Templates veem exatamente seis
  métodos (`extends`, `include`, `block`, `endblock`, `yield`, `echo`) — a
  maquinaria interna de renderização é inacessível e a chave interna de dados
  `__context` não pode ser falsificada a partir de `$data`.
- **Saída crua é livre, saída escapada é opt-in.** `yield()`, `include()`, `echo`
  nativo e blocos capturados fluem crus. `$this->echo($value)` escapa para HTML —
  seguro para atributos (`ENT_QUOTES`), UTF-8, double-encoding ligado — mas não é
  ciente de contexto: escapar para JavaScript inline ou query strings de URL
  continua sendo uma decisão manual. Escape dados de usuário com
  `$this->echo`; reserve saída crua para markup escrito no template.

---

## ⏳ Runtimes de longa duração

Sob PHP-FPM cada requisição começa em um processo limpo, então uma única
instância funciona. Em runtimes de longa duração — Swoole, RoadRunner, FrankenPHP
— o processo é reutilizado, então trate as partes mutáveis como por requisição:

- **Crie um `ViewManager` por requisição** (ou reinicie). `share()` e um
  `alias()` em runtime mutam a instância; reutilizá-la entre requisições vazaria
  dados compartilhados e aliases entre elas.
- **`PhpEngine` e `ViewConfig` são seguros para compartilhar.** Eles não mantêm
  estado por requisição — `ViewConfig` é imutável após a construção.
- **Habilite o opcode cache para o SAPI CLI** (`opcache.enable_cli=1`). Esses
  runtimes usam o SAPI CLI, onde o OPcache fica desligado por padrão; sem ele,
  toda renderização reparseia o template.
- **Mantenha templates síncronos.** A renderização roda dentro de output buffers
  e retorna uma string — passe tudo por `render($view, $data)` em vez de
  suspender uma corrotina (ex.: uma chamada de I/O) de dentro de um template.

---

## 🧠 Por quê?

Porque uma camada de view deve fazer duas coisas bem — resolver um identificador
de view em um arquivo e renderizá-lo com dados — sem virar um framework.
`PhpEngine` é a proposta em si, não um degrau para uma engine mais sofisticada:
templates são PHP puro, então não há nada para compilar ou aquecer. Os seis
métodos de `$this` são toda a superfície do template, incluindo o escape.

O design traça uma linha dura: sem cache de compilação, sem funções globais, sem
descoberta de configuração, sem recursos de conforto. Apenas `include` sob
controle — uma forma básica e performática de cobrir uma engine de template
simples e suficiente.

Essa fronteira é intencional. Se você crescer além dela — templates compilados,
componentes, cache — você troca a engine atrás de `ViewEngineInterface` e deixa o
manager e suas views intactos.

O objetivo é oferecer uma camada de view que:
- depende apenas de `stougeiro/view-contract`,
- é trivialmente testável via injeção de dependência no construtor,
- permanece previsível e fácil de depurar,
- e pode evoluir (cache, componentes, compilação) trocando a engine em vez de
  reescrever o manager.

---

## 🤝 Contribuições

Contribuições são bem-vindas.
Fique à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
