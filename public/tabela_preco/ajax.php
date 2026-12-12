<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\TabelaPrecoController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TabelaPrecoController::listar(),
    ],
    'listarAtivos' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TabelaPrecoController::listarAtivos(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TabelaPrecoController::buscar(Sanitizer::int($p['tabela_preco'] ?? 0)),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TabelaPrecoController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TabelaPrecoController::editar($p),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => TabelaPrecoController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
