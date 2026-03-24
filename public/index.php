<?php

declare(strict_types=1);

/**
 * Entry point da API Petshop
 * PHP 8.x Puro + PostgreSQL
 */

// Carrega variáveis de ambiente
$envPath = dirname(__DIR__) . '/.env';
if (file_exists($envPath)) {
    require_once dirname(__DIR__) . '/config/env.php';
    loadEnv($envPath);
}

// Autoload (Composer ou manual)
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        $baseDir = dirname(__DIR__) . '/src/';
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    });
}

use App\Router;
use App\Controllers\RacaController;
use App\Controllers\ClienteController;
use App\Controllers\AnimalEstimacaoController;
use App\Controllers\ServicoController;
use App\Controllers\AgendamentoController;

// CORS (permite requisições do frontend durante desenvolvimento)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$router = new Router();

// Rotas versionadas com prefixo /v1
$router->resource('/v1/racas', new RacaController());
$router->resource('/v1/clientes', new ClienteController());
$router->resource('/v1/animais', new AnimalEstimacaoController());
$router->resource('/v1/servicos', new ServicoController());
$router->resource('/v1/agendamentos', new AgendamentoController());

$router->dispatch();
