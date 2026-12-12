<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\TipoAnexoController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => function (array $p) {
            $contexto = $p['contexto'] ?? $p['contexto_anexo'] ?? 0;
            return TipoAnexoController::listar(is_scalar($contexto) ? (string) $contexto : 0);
        },
    ],
]);
