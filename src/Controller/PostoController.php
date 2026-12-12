<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PostoService;

class PostoController
{
    public static function buscar(): ?array
    {
        $service = new PostoService();
        $posto   = $service->buscarAtual();

        return $posto?->toArray();
    }

    public static function buscarNome(): ?string
    {
        return (new PostoService())->buscarNome();
    }

    public static function usaModulo(string $modulo): bool
    {
        return (new PostoService())->usaModulo($modulo);
    }

    public static function listar(): array
    {
        return (new PostoService())->listarTodos();
    }

    public static function buscarValorHora(): array
    {
        return (new PostoService())->buscarValorHora();
    }

    public static function atualizarValorHora(array $dados): array
    {
        return (new PostoService())->atualizarValorHora($dados);
    }
}
