<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\DiagnosticoController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new DiagnosticoController())->listar($p),
    ],
    'listarDefeitos' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new DiagnosticoController())->listarDefeitos(),
    ],
    'adicionar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new DiagnosticoController())->adicionar($p),
    ],
    'remover' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new DiagnosticoController())->remover($p),
    ],
]);
