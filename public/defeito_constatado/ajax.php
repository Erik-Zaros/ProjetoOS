<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\DefeitoConstatadoController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => DefeitoConstatadoController::listar(),
    ],
    'listarAtivos' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => DefeitoConstatadoController::listarAtivos(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => DefeitoConstatadoController::buscar(Sanitizer::int($p['defeito_constatado'] ?? 0)),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => DefeitoConstatadoController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => DefeitoConstatadoController::editar($p),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => DefeitoConstatadoController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
