<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\ServicoRealizado;
use App\Repository\ServicoRealizadoRepository;
use App\Response\Response;
use App\Validator\ServicoRealizadoValidator;

class ServicoRealizadoService
{
    private ServicoRealizadoRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new ServicoRealizadoRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = ServicoRealizadoValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $servico   = new ServicoRealizado($dados, $this->posto);
        $existente = $this->repository->buscarPorDescricao($servico->getDescricao());

        if ($existente) {
            return Response::error('Serviço Realizado já cadastrado com essa descrição!', 422);
        }

        $novoId = $this->repository->inserir($servico);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar Serviço Realizado!', 500);
        }

        return Response::created(['servico_realizado' => $novoId], 'Serviço Realizado cadastrado com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = ServicoRealizadoValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $servico   = new ServicoRealizado($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $servico->getId());

        if (!$existente) {
            return Response::notFound('Serviço Realizado não encontrado.');
        }

        $duplicado = $this->repository->buscarPorDescricao($servico->getDescricao(), $servico->getId());
        if ($duplicado) {
            return Response::error('Já existe um serviço realizado com essa descrição.', 422);
        }

        $resultado = $this->repository->atualizar($servico);
        if (!$resultado) {
            return Response::error('Erro ao atualizar Serviço Realizado.', 500);
        }

        return Response::ok(['servico_realizado' => $servico->getId()], 'Serviço Realizado atualizado com sucesso!');
    }

    public function excluir(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        if ($this->repository->temVinculoComOs($id)) {
            return Response::error('Não é possível excluir. O Serviço Realizado já tem vínculo com ordens de serviço.', 422);
        }

        $resultado = $this->repository->excluir($id);
        return $resultado
            ? Response::ok(['servico_realizado' => $id], 'Serviço Realizado excluído com sucesso.')
            : Response::error('Erro ao excluir Serviço Realizado.', 500);
    }

    public function buscarPorId(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        $servico = $this->repository->buscarPorId($id);
        if (!$servico) {
            return Response::notFound('Serviço Realizado não encontrado.');
        }

        return Response::ok($servico->toArray());
    }

    public function listarTodos(): array
    {
        return Response::ok($this->repository->listarTodos());
    }

    public function listarAtivos(): array
    {
        return Response::ok($this->repository->listarAtivos());
    }
}
