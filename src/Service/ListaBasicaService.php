<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\ListaBasica;
use App\Repository\ListaBasicaRepository;
use App\Response\Response;

class ListaBasicaService
{
    private ListaBasicaRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new ListaBasicaRepository($this->posto, $this->usuario);
    }

    public function adicionarPeca(int $produtoId, int $pecaId): array
    {
        if ($produtoId <= 0 || $pecaId <= 0) {
            return Response::error('Selecione um produto e uma peça válidos.', 422);
        }

        if ($this->repository->existeVinculo($produtoId, $pecaId)) {
            return Response::alert('Esta peça já está amarrada ao produto.', [], 422);
        }

        $listaBasica = new ListaBasica([
            'produto' => $produtoId,
            'peca'    => $pecaId,
        ], $this->posto);

        $resultado = $this->repository->inserir($listaBasica);

        return $resultado
            ? Response::created(['produto' => $produtoId, 'peca' => $pecaId], 'Peça amarrada ao produto com sucesso!')
            : Response::error('Falha ao amarrar peça ao produto.', 500);
    }

    public function removerPeca(int $listaBasicaId): array
    {
        if ($listaBasicaId <= 0) {
            return Response::error('Registro inválido.', 400);
        }

        $resultado = $this->repository->remover($listaBasicaId);

        return $resultado
            ? Response::ok(['lista_basica' => $listaBasicaId], 'Amarração removida com sucesso!')
            : Response::notFound('Amarração não encontrada.');
    }

    public function buscarPecasPorProduto(int $produtoId): array
    {
        if ($produtoId <= 0) {
            return Response::ok([]);
        }

        return Response::ok($this->repository->buscarPecasPorProduto($produtoId));
    }

    public function buscarProdutos(string $termo, string $tipo = 'descricao'): array
    {
        return Response::ok($this->repository->buscarProdutos($termo, $tipo));
    }

    public function buscarPecas(string $termo, string $tipo = 'descricao'): array
    {
        return Response::ok($this->repository->buscarPecas($termo, $tipo));
    }
}
