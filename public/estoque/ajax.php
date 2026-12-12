<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\EstoqueController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'lancar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => EstoqueController::lancar($p),
    ],
    'consultar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => EstoqueController::consultar(
            (string) ($p['tipo_item'] ?? 'ambos'),
            (string) ($p['termo'] ?? ''),
            Sanitizer::bool($p['somente_saldo'] ?? false)
        ),
    ],
    'listarMovimentos' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => EstoqueController::listarMovimentos(
            $p['produto'] ?? null,
            $p['peca'] ?? null,
            Sanitizer::int($p['limit'] ?? 20, 20)
        ),
    ],
    'saldo' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => EstoqueController::saldo(
            $p['produto'] ?? null,
            $p['peca'] ?? null
        ),
    ],
]);
