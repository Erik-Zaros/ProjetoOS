<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\ClienteController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ClienteController::listar(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ClienteController::buscar((string) ($p['cpf'] ?? '')),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ClienteController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ClienteController::editar($p),
    ],
    'autocomplete' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ClienteController::autocomplete((string) ($p['term'] ?? $p['termo'] ?? '')),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => ClienteController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
