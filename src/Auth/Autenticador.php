<?php

namespace App\Auth;

use App\Response\Response;
use App\Service\PermissaoCacheService;

class Autenticador
{
    private static $usuario;
    private static $posto;

    public static function iniciar()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['usuario'], $_SESSION['posto'])) {
            header('Location: ../login.php');
            exit;
        }

        self::$usuario = $_SESSION['usuario'];
        self::$posto   = $_SESSION['posto'];
    }

    public static function iniciarApi(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['usuario'], $_SESSION['posto'])) {
            Response::json(Response::unauthorized());
        }

        self::$usuario = $_SESSION['usuario'];
        self::$posto   = $_SESSION['posto'];
    }

    public static function getUsuario()
    {
        return self::$usuario;
    }

    public static function getPosto()
    {
        return self::$posto;
    }

    public static function getPermissoes(): array
    {
        $usuarioId = (int) (self::$usuario ?: ($_SESSION['usuario'] ?? 0));
        if ($usuarioId <= 0) {
            return [
                'master'     => false,
                'gerente'    => false,
                'financeiro' => false,
                'tecnico'    => false,
            ];
        }

        return PermissaoCacheService::lerPermissoesUsuario($usuarioId);
    }

    public static function getPostoNome(): string
    {
        return (string) ($_SESSION['posto_nome'] ?? '');
    }
}
