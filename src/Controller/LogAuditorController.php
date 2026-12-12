<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\LogAuditorService;

final class LogAuditorController
{
    public static function buscarPorRegistro(string $tabela, string $idRegistro): array
    {
        return (new LogAuditorService())->buscarPorRegistro($tabela, $idRegistro);
    }
}
