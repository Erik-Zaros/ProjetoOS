<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\PecaController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => PecaController::listar(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => PecaController::buscar((string) ($p['codigo'] ?? '')),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => PecaController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => PecaController::editar($p),
    ],
    'excluir' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => PecaController::apagar(Sanitizer::int($p['peca'] ?? 0)),
    ],
    'autocomplete' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => PecaController::autocomplete((string) ($p['term'] ?? $p['termo'] ?? '')),
    ],
    'lupa' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => PecaController::lupa(
            (string) ($p['tipo'] ?? 'descricao'),
            (string) ($p['termo'] ?? ''),
            Sanitizer::bool($p['somente_ativos'] ?? $p['somenteAtivos'] ?? false)
        ),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => PecaController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
