<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\ProdutoController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ProdutoController::listar(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ProdutoController::buscar(Sanitizer::int($p['produto'] ?? 0)),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ProdutoController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ProdutoController::editar($p),
    ],
    'excluir' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ProdutoController::apagar(Sanitizer::int($p['produto'] ?? 0)),
    ],
    'autocomplete' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ProdutoController::autocomplete((string) ($p['term'] ?? $p['termo'] ?? '')),
    ],
    'lupa' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ProdutoController::lupa(
            (string) ($p['tipo'] ?? 'descricao'),
            (string) ($p['termo'] ?? ''),
            Sanitizer::bool($p['somente_ativos'] ?? $p['somenteAtivos'] ?? false)
        ),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => ProdutoController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
