<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\OrcamentoOsController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'painel' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new OrcamentoOsController())->painel($p),
    ],
    'listarPorOs' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new OrcamentoOsController())->listarPorOs($p),
    ],
    'prepararCalculo' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new OrcamentoOsController())->prepararCalculo($p),
    ],
    'salvar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new OrcamentoOsController())->salvar($p),
    ],
    'decidir' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new OrcamentoOsController())->decidir($p),
    ],
], true, ['senha', 'pecas', 'hashes']);
