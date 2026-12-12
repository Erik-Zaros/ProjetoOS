<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UsuarioService;

class UsuarioController
{
    public static function cadastrar(array $dados): array
    {
        return (new UsuarioService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new UsuarioService())->atualizar($dados);
    }

    public static function excluir(int $usuarioId): array
    {
        return (new UsuarioService())->excluir($usuarioId);
    }

    public static function buscar(int $usuarioId): array
    {
        return (new UsuarioService())->buscarPorId($usuarioId);
    }

    public static function listar(): array
    {
        return (new UsuarioService())->listarTodos();
    }

    public static function listarModulosPosto(): array
    {
        return (new UsuarioService())->listarModulosPosto();
    }
}
