<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\OsController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => OsController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => OsController::editar($p),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsController::buscar(Sanitizer::int($p['os'] ?? 0)),
    ],
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsController::listar(),
    ],
    'filtrar' => [
        'method'  => ['GET', 'POST'],
        'handler' => fn(array $p) => OsController::filtrar($p),
    ],
    'painelTecnico' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsController::painelTecnico($p),
    ],
    'consertar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => OsController::consertar(Sanitizer::int($p['os'] ?? 0)),
    ],
    'finalizar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => OsController::finalizar(Sanitizer::int($p['os'] ?? 0)),
    ],
    'cancelar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => OsController::cancelar(Sanitizer::int($p['os'] ?? 0)),
    ],
    'osPress' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsController::osPress(Sanitizer::int($p['os'] ?? 0)),
    ],
    'listarStatus' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => OsController::listarStatus(),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => OsController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
], true, ['senha', 'pecas', 'hashes', 'diagnosticos']);
