<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Repository\OsItemRepository;
use App\Repository\OsRepository;
use App\Response\Response;

class OsItemService
{
    private OsItemRepository $repository;
    private OsRepository $osRepository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto        = (int) Autenticador::getPosto();
        $this->usuario      = (int) Autenticador::getUsuario();
        $this->repository   = new OsItemRepository($this->posto, $this->usuario);
        $this->osRepository = new OsRepository($this->posto, $this->usuario);
    }

    public function listarPorOs(int $os): array
    {
        if ($os <= 0) {
            return Response::ok([]);
        }

        return Response::ok($this->repository->listarPorOs($os));
    }

    public function listarListaBasica(int $produto): array
    {
        if ($produto <= 0) {
            return Response::ok([]);
        }

        return Response::ok($this->repository->listarListaBasica($produto));
    }

    public function remover(int $osItem, int $os): array
    {
        if ($osItem <= 0 || $os <= 0) {
            return Response::error('ID de item ou OS inválido.', 400);
        }

        $osRow = $this->osRepository->buscarPorId($os);
        if (!$osRow) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $osRow['status_codigo'] ?? '';
        if (in_array($statusCodigo, ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'], true)) {
            return Response::error('Não é possível remover peças de OS finalizada ou cancelada.', 422);
        }

        $item = $this->repository->buscarPorId($osItem, $os);
        if (!$item) {
            return Response::notFound('Item não encontrado.');
        }

        if ($item['usou_estoque'] === 't' || $item['usou_estoque'] === true) {
            return Response::error('Esta peça já teve baixa de estoque efetuada e não pode ser removida.', 422);
        }

        $removido = $this->repository->remover($osItem, $os);
        if ($removido) {
            $this->osRepository->atualizarStatusBanco($os);
            return Response::ok(['os_item' => $osItem], 'Item removido com sucesso!');
        }

        return Response::notFound('Item não encontrado ou sem permissão para remover.');
    }

    public function buscarPecas(string $termo, int $produto): array
    {
        return Response::ok($this->repository->buscarPecas($termo, $produto));
    }

    public function buscarLupaPecas(int $produto, string $tipo = 'descricao', string $termo = ''): array
    {
        if ($produto <= 0) {
            return Response::error('Selecione um produto antes de pesquisar peças.', 422);
        }

        $tipoValido = $tipo === 'codigo' ? 'codigo' : 'descricao';
        return Response::ok($this->repository->buscarLupaPecasProduto($produto, $tipoValido, $termo));
    }
}
