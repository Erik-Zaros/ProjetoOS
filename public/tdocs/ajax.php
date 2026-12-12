<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\TdocsController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => function (array $p) {
            if (isset($p['referencia_id']) && !isset($p['contexto']) && !isset($p['hash_temp']) && !isset($p['limite'])) {
                if (isset($p['contexto_anexo'])) {
                    return TdocsController::listarPaginado(
                        (string) $p['contexto_anexo'],
                        (string) ($p['referencia_id'] ?? ''),
                        null,
                        100,
                        0
                    );
                }
            }

            $contexto     = (string) ($p['contexto'] ?? $p['contexto_anexo'] ?? '');
            $referenciaId = isset($p['referencia_id']) && trim((string) $p['referencia_id']) !== '' ? (string) $p['referencia_id'] : null;
            $hashTemp     = isset($p['hash_temp']) && trim((string) $p['hash_temp']) !== '' ? (string) $p['hash_temp'] : null;
            $limite       = max(1, min(500, Sanitizer::int($p['limite'] ?? 100)));
            $offset       = max(0, Sanitizer::int($p['offset'] ?? 0));
            $configToken  = isset($p['config_token']) ? (string) $p['config_token'] : null;

            return TdocsController::listarPaginado($contexto, $referenciaId, $hashTemp, $limite, $offset, $configToken);
        },
    ],
    'upload' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::upload(
            $_FILES['arquivo'] ?? [],
            Sanitizer::int($p['tipo_anexo'] ?? 0),
            (string) ($p['contexto'] ?? $p['contexto_anexo'] ?? ''),
            isset($p['referencia_id']) && trim((string) $p['referencia_id']) !== '' ? (string) $p['referencia_id'] : null,
            isset($p['hash_temp']) && trim((string) $p['hash_temp']) !== '' ? (string) $p['hash_temp'] : null,
            isset($p['config_token']) ? (string) $p['config_token'] : null
        ),
    ],
    'uploadTemp' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::uploadTemp(
            $_FILES['arquivo'] ?? [],
            Sanitizer::int($p['tipo_anexo'] ?? 0),
            Sanitizer::int($p['contexto_anexo'] ?? 0)
        ),
    ],
    'uploadDireto' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::uploadDireto(
            $_FILES['arquivo'] ?? [],
            Sanitizer::int($p['tipo_anexo'] ?? 0),
            Sanitizer::int($p['contexto_anexo'] ?? 0),
            (string) ($p['referencia_id'] ?? '')
        ),
    ],
    'vincularPorHashTemp' => [
        'method'  => 'POST',
        'handler' => function (array $p) {
            $contexto   = (string) ($p['contexto'] ?? $p['contexto_anexo'] ?? '');
            $token      = isset($p['config_token']) ? (string) $p['config_token'] : null;
            $hashUnico  = isset($p['hash_temp']) ? trim((string) $p['hash_temp']) : '';
            $hashes     = $p['hashes'] ?? [];

            if ($hashUnico !== '') {
                return TdocsController::vincularPorHashTemp(
                    $hashUnico,
                    (string) ($p['referencia_id'] ?? ''),
                    $contexto,
                    $token
                );
            }

            if (is_string($hashes)) {
                $decoded = json_decode($hashes, true);
                $hashes  = is_array($decoded) ? $decoded : [];
            }

            return TdocsController::vincularPorHashTemp(
                is_array($hashes) ? $hashes : [],
                (string) ($p['referencia_id'] ?? ''),
                $contexto,
                $token
            );
        },
    ],
    'remover' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::remover(
            (string) ($p['tdocs'] ?? ''),
            isset($p['config_token']) ? (string) $p['config_token'] : null
        ),
    ],
    'gerarQrUpload' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => TdocsController::gerarQrUpload((string) ($p['config_token'] ?? '')),
    ],
    'statusQrUpload' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => TdocsController::statusQrUpload((string) ($p['qr_token'] ?? '')),
    ],
    'visualizar' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => TdocsController::visualizar(
            (string) ($p['tdocs'] ?? ''),
            (string) ($p['modo'] ?? 'preview')
        ),
    ],
    'download' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => TdocsController::download(
            (string) ($p['tdocs'] ?? ''),
            Sanitizer::bool($p['inline'] ?? false)
        ),
    ],
]);
