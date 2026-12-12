<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\TabelaPrecoItemController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'listarTabelas' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new TabelaPrecoItemController())->listarTabelas(),
    ],
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new TabelaPrecoItemController())->listar($p),
    ],
    'salvar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new TabelaPrecoItemController())->salvar($p),
    ],
    'importar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new TabelaPrecoItemController())->importar(),
    ],
    'baixarModelo' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => (new TabelaPrecoItemController())->baixarModelo(),
    ],
]);
