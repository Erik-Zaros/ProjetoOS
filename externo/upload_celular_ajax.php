<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controller\TdocsController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'info' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TdocsController::infoQrPublica((string) ($p['t'] ?? '')),
    ],
    'verificarHumano' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::verificarHumanoQr((string) ($p['t'] ?? ''), $p),
    ],
    'upload' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::uploadViaQr(
            (string) ($p['t'] ?? ''),
            $_FILES['arquivo'] ?? [],
            Sanitizer::int($p['tipo_anexo'] ?? 0),
            [
                'upload_csrf' => (string) ($p['upload_csrf'] ?? ''),
                'website_url' => (string) ($p['website_url'] ?? ''),
            ]
        ),
    ],
], false);
