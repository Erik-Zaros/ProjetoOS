<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\TipoAtendimentoController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TipoAtendimentoController::listar(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TipoAtendimentoController::buscar(Sanitizer::int($p['tipo_atendimento'] ?? 0)),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TipoAtendimentoController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TipoAtendimentoController::editar($p),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => TipoAtendimentoController::exportarListagemCsv((int) Autenticador::getPosto()),
    ],
]);
