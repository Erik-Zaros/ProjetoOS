<?php

declare(strict_types=1);

namespace App\Http;

use App\Auth\Autenticador;
use App\Response\Response;
use App\Sanitizer\Sanitizer;

class AjaxDispatcher
{
    public static function dispatch(
        array $acoesPermitidas,
        bool $autenticar = true,
        array $rawKeys = ['senha', 'pecas', 'hashes']
    ): void {
        if ($autenticar) {
            Autenticador::iniciarApi();
        } elseif (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $bodyJson = [];

        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $rawBody = file_get_contents('php://input');
            $decoded = json_decode($rawBody ?: '', true);
            if (is_array($decoded)) {
                $bodyJson = $decoded;
            }
        }

        $actionRaw = $_POST['action'] ?? $_GET['action'] ?? $bodyJson['action'] ?? '';
        $action    = Sanitizer::identifier($actionRaw);

        if ($action === '' || !isset($acoesPermitidas[$action])) {
            Response::json(Response::error('Ação inválida ou não permitida.', 400));
        }

        $config         = $acoesPermitidas[$action];
        $allowedMethods = $config['method'] ?? ['GET', 'POST'];
        if (is_string($allowedMethods)) {
            $allowedMethods = [$allowedMethods];
        }
        $allowedMethods = array_map('strtoupper', $allowedMethods);

        if (!in_array($method, $allowedMethods, true)) {
            Response::json(Response::methodNotAllowed());
        }

        $rawParams = array_merge($_GET, $_POST, $bodyJson);
        unset($rawParams['action']);
        $params = Sanitizer::array($rawParams, $rawKeys);

        $handler = $config['handler'] ?? null;
        if (!is_callable($handler)) {
            Response::json(Response::serverError('Manipulador de ação não configurado.'));
        }

        $isStream = !empty($config['stream']);

        try {
            $resultado = $handler($params);

            if ($isStream) {
                exit;
            }

            if (Response::isEnvelope($resultado)) {
                Response::json($resultado);
            }

            Response::json(Response::ok($resultado));
        } catch (\Throwable $e) {
            error_log('[AjaxDispatcher] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            if ($isStream) {
                http_response_code(500);
                header('Content-Type: text/plain; charset=UTF-8');
                echo 'Erro ao processar solicitação.';
                exit;
            }
            Response::json(Response::serverError('Erro ao processar solicitação.'));
        }
    }
}
