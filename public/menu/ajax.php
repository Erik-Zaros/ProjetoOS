<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\MenuController;
use App\Controller\Relatorio\RelatorioMenuController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'estatisticas' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => MenuController::estatisticas(Sanitizer::nullableInt($p['ano'] ?? null)),
    ],
    'modalDashboard' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => MenuController::modalDashboard(
            (string) ($p['tipo'] ?? ''),
            isset($p['filtro']) && $p['filtro'] !== '' ? (string) $p['filtro'] : null,
            Sanitizer::nullableInt($p['ano'] ?? null)
        ),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => RelatorioMenuController::gerarCSV(
            (int) Autenticador::getPosto(),
            Sanitizer::nullableInt($p['ano'] ?? null)
        ),
    ],
]);
