<?php
declare(strict_types=1);

// Percurso NFC - Activity Provider
// Router principal: recebe o pedido e chama o serviço certo

require __DIR__ . '/../src/Http.php';
require __DIR__ . '/../src/Repositorio.php';
require __DIR__ . '/../src/Servicos.php';

// autoload para as classes em src/Registo/ e src/Validacao/
spl_autoload_register(function (string $classe): void {
    $mapa = [
        'PercursoNfc\\Registo\\'   => __DIR__ . '/../src/Registo/',
        'PercursoNfc\\Validacao\\' => __DIR__ . '/../src/Validacao/',
    ];
    foreach ($mapa as $prefixo => $pasta) {
        if (str_starts_with($classe, $prefixo)) {
            require $pasta . substr($classe, strlen($prefixo)) . '.php';
            return;
        }
    }
});

use PercursoNfc\Http;
use PercursoNfc\Servicos;

// CORS para a Inven!RA poder chamar de outro domínio
Http::cors();
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$caminho = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$metodo  = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$servicos = new Servicos(Http::urlBase());

// rota dinâmica para o check-in: /t/{activityID}/{ponto}
if (preg_match('#^/t/([^/]+)/([^/]+)$#', $caminho, $m)) {
    if ($metodo !== 'GET') {
        header('Allow: GET');
        Http::erro(405, 'Este serviço só aceita GET.');
    }
    $servicos->checkIn(rawurldecode($m[1]), rawurldecode($m[2]), $_GET);
}

// rotas fixas
$rotas = [
    '/'               => ['GET'  => fn() => $servicos->inicio()],
    '/config'         => ['GET'  => fn() => $servicos->paginaConfiguracao()],
    '/params'         => ['GET'  => fn() => $servicos->listaParametros()],
    '/deploy'         => ['GET'  => fn() => $servicos->deploy($_GET['activityID'] ?? null)],
    '/analytics-list' => ['GET'  => fn() => $servicos->listaAnalytics()],
    '/analytics'      => ['POST' => fn() => $servicos->analytics(Http::corpoJson())],
    '/analise'        => ['GET'  => fn() => $servicos->analiseQualitativa($_GET['APAnID'] ?? null)],
    '/percurso'       => [
        'POST' => fn() => $servicos->entrarNoPercurso(Http::corpoJson()),
        'GET'  => fn() => $servicos->percursoEmConstrucao($_GET['activityID'] ?? null),
    ],
    '/etiquetas'      => ['GET'  => fn() => $servicos->etiquetas($_GET['activityID'] ?? null)],
];

if (!isset($rotas[$caminho])) {
    Http::erro(404, 'Serviço inexistente: ' . $caminho);
}

if (!isset($rotas[$caminho][$metodo])) {
    $aceites = implode(', ', array_keys($rotas[$caminho]));
    header('Allow: ' . $aceites);
    Http::erro(405, "Este serviço só aceita {$aceites}.");
}

$rotas[$caminho][$metodo]();
