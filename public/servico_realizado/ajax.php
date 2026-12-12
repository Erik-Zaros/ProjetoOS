<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\ServicoRealizadoController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ServicoRealizadoController::listar(),
    ],
    'listarAtivos' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ServicoRealizadoController::listarAtivos(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ServicoRealizadoController::buscar(Sanitizer::int($p['servico'] ?? $p['servico_realizado'] ?? 0)),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ServicoRealizadoController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ServicoRealizadoController::editar($p),
    ],
    'excluir' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ServicoRealizadoController::apagar(Sanitizer::int($p['servico_realizado'] ?? 0)),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => ServicoRealizadoController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
