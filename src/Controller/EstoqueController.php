<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\EstoqueService;

class EstoqueController
{
    public static function lancar(array $dados): array
    {
        return (new EstoqueService())->lancar($dados);
    }

    public static function saldo($produto = null, $peca = null): array
    {
        return (new EstoqueService())->saldo($produto, $peca);
    }

    public static function listarMovimentos($produto = null, $peca = null, int $limit = 20): array
    {
        return (new EstoqueService())->listarMovimentos($produto, $peca, $limit);
    }

    public static function consultar(string $tipo = 'ambos', string $termo = '', bool $somenteSaldo = false): array
    {
        return (new EstoqueService())->consultar($tipo, $termo, $somenteSaldo);
    }
}
