<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\MenuService;

class MenuController
{
    public static function estatisticas(?int $ano = null): array
    {
        return (new MenuService())->estatisticas($ano);
    }

    public static function estatisticasPorPosto(int $posto, ?int $ano = null): array
    {
        return (new MenuService())->estatisticasDados($posto, $ano);
    }

    public static function modalDashboard(string $tipo, ?string $filtro = null, ?int $ano = null): array
    {
        return (new MenuService())->modalDashboard($tipo, $filtro, $ano);
    }
}
