<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\ClienteController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'pesquisar' => [
        'method'  => ['GET', 'POST'],
        'handler' => fn(array $p) => ClienteController::relatorio($p),
    ],
    'csv' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => ClienteController::exportarCsv($p, (int) Autenticador::getPosto()),
    ],
]);
