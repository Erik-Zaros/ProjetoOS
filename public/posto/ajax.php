<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\PostoController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'buscarValorHora' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => PostoController::buscarValorHora(),
    ],
    'atualizarValorHora' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => PostoController::atualizarValorHora($p),
    ],
]);
