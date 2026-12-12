<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\TipoAnexo;
use App\Repository\TipoAnexoRepository;
use App\Response\Response;

final class TipoAnexoService
{
    private TipoAnexoRepository $repository;

    public function __construct()
    {
        $this->repository = new TipoAnexoRepository();
    }

    public function listarPorContexto(string|int $contexto): array
    {
        $contextoId = $this->repository->resolverContextoId($contexto);
        if ($contextoId <= 0) {
            return Response::ok([]);
        }

        $lista = array_map(
            fn(TipoAnexo $t) => $t->toArray(),
            $this->repository->listarPorContexto($contextoId)
        );

        return Response::ok($lista);
    }
}
