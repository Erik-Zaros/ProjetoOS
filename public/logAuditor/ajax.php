<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\LogAuditorController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'buscarPorRegistro' => [
        'method'  => ['GET', 'POST'],
        'handler' => fn(array $p) => LogAuditorController::buscarPorRegistro(
            (string) ($p['tabela'] ?? ''),
            (string) ($p['id'] ?? $p['id_registro'] ?? '')
        ),
    ],
]);
