<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;
use App\Service\OrcamentoExternoService;

AjaxDispatcher::dispatch([
    'consultar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => (new OrcamentoExternoService())->verificarDisponibilidade(Sanitizer::int($p['os'] ?? 0)),
    ],
    'autenticarCpf' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new OrcamentoExternoService())->autenticarCpf($p),
    ],
    'decidir' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => (new OrcamentoExternoService())->decidir($p),
    ],
], false);
