<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\OsItemController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsItemController::listar(Sanitizer::int($p['os'] ?? 0)),
    ],
    'listarListaBasica' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsItemController::listarListaBasica(Sanitizer::int($p['produto'] ?? 0)),
    ],
    'buscarPecas' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsItemController::buscarPecas(
            (string) ($p['term'] ?? $p['termo'] ?? ''),
            Sanitizer::int($p['produto'] ?? 0)
        ),
    ],
    'lupaPecas' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsItemController::lupaPecas(
            Sanitizer::int($p['produto'] ?? 0),
            (string) ($p['tipo'] ?? 'descricao'),
            (string) ($p['termo'] ?? '')
        ),
    ],
    'remover' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => OsItemController::remover(
            Sanitizer::int($p['os_item'] ?? 0),
            Sanitizer::int($p['os'] ?? 0)
        ),
    ],
]);
