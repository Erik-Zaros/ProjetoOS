<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\OsItemService;

class OsItemController
{
    public static function listar(int $os): array
    {
        return (new OsItemService())->listarPorOs($os);
    }

    public static function listarListaBasica(int $produto): array
    {
        return (new OsItemService())->listarListaBasica($produto);
    }

    public static function remover(int $os_item, int $os): array
    {
        return (new OsItemService())->remover($os_item, $os);
    }

    public static function buscarPecas(string $termo, int $produto): array
    {
        return (new OsItemService())->buscarPecas($termo, $produto);
    }

    public static function lupaPecas(int $produto, string $tipo = 'descricao', string $termo = ''): array
    {
        return (new OsItemService())->buscarLupaPecas($produto, $tipo, $termo);
    }
}
