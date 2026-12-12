<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\CepController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'buscar' => [
        'method'  => ['GET', 'POST'],
        'handler' => fn(array $p) => CepController::buscar((string) ($p['cep'] ?? '')),
    ],
]);
