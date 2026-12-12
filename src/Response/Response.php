<?php

declare(strict_types=1);

namespace App\Response;

class Response
{
    public static function ok(mixed $data = null, string $message = 'Operação realizada com sucesso.', int $code = 200): array
    {
        return self::build(true, 'success', $code, $message, $data, null);
    }

    public static function created(mixed $data = null, string $message = 'Registro cadastrado com sucesso.'): array
    {
        return self::build(true, 'success', 201, $message, $data, null);
    }

    public static function alert(string $message, array $errors = [], int $code = 422, mixed $data = null): array
    {
        return self::build(false, 'alert', $code, $message, $data, empty($errors) ? null : $errors);
    }

    public static function validationError(array $errors, string $message = 'Preencha todos os campos obrigatórios.'): array
    {
        return self::build(false, 'alert', 422, $message, null, $errors);
    }

    public static function error(string $message, int $code = 400, array $errors = []): array
    {
        return self::build(false, 'error', $code, $message, null, empty($errors) ? null : $errors);
    }

    public static function notFound(string $message = 'Registro não encontrado.'): array
    {
        return self::build(false, 'error', 404, $message, null, null);
    }

    public static function unauthorized(string $message = 'Sessão expirada ou não autenticada.'): array
    {
        return self::build(false, 'error', 401, $message, null, null);
    }

    public static function forbidden(string $message = 'Sem permissão para esta operação.'): array
    {
        return self::build(false, 'error', 403, $message, null, null);
    }

    public static function methodNotAllowed(string $message = 'Método HTTP não permitido.'): array
    {
        return self::build(false, 'error', 405, $message, null, null);
    }

    public static function serverError(string $message = 'Erro interno do servidor.'): array
    {
        return self::build(false, 'error', 500, $message, null, null);
    }

    public static function isEnvelope(mixed $payload): bool
    {
        return is_array($payload)
            && array_key_exists('success', $payload)
            && array_key_exists('status', $payload)
            && array_key_exists('code', $payload)
            && array_key_exists('message', $payload)
            && array_key_exists('data', $payload);
    }

    public static function json(array $payload, ?int $httpCode = null): never
    {
        if (!self::isEnvelope($payload)) {
            $payload = self::ok($payload);
        }

        $statusCode = $httpCode ?? (int) ($payload['code'] ?? 200);
        if ($statusCode < 100 || $statusCode > 599) {
            $statusCode = 200;
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function build(
        bool $success,
        string $status,
        int $code,
        string $message,
        mixed $data,
        ?array $errors
    ): array {
        return [
            'success' => $success,
            'status'  => $status,
            'code'    => $code,
            'message' => $message,
            'data'    => $data,
            'errors'  => $errors,
        ];
    }
}
