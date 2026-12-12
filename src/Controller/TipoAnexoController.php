<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TipoAnexoService;

final class TipoAnexoController
{
    public static function listar(string|int $contexto): array
    {
        return (new TipoAnexoService())->listarPorContexto($contexto);
    }
}
