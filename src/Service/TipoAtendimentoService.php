<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\TipoAtendimento;
use App\Repository\TipoAtendimentoRepository;
use App\Response\Response;
use App\Validator\TipoAtendimentoValidator;

class TipoAtendimentoService
{
    private TipoAtendimentoRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new TipoAtendimentoRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = TipoAtendimentoValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $tipo      = new TipoAtendimento($dados, $this->posto);
        $existente = $this->repository->buscarPorCodigo($tipo->getCodigo());

        if ($existente) {
            return Response::error('Tipo de Atendimento já cadastrado com esse código!', 422);
        }

        $novoId = $this->repository->inserir($tipo);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar Tipo de Atendimento.', 500);
        }

        return Response::created(['tipo_atendimento' => $novoId], 'Tipo de Atendimento cadastrado com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = TipoAtendimentoValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $tipo      = new TipoAtendimento($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $tipo->getId());

        if (!$existente) {
            return Response::notFound('Tipo de Atendimento não encontrado.');
        }

        $duplicado = $this->repository->buscarPorCodigo($tipo->getCodigo(), $tipo->getId());
        if ($duplicado) {
            return Response::error('Já existe um tipo de atendimento com esse código.', 422);
        }

        $resultado = $this->repository->atualizar($tipo);
        if (!$resultado) {
            return Response::error('Erro ao atualizar Tipo de Atendimento.', 500);
        }

        return Response::ok(['tipo_atendimento' => $tipo->getId()], 'Tipo de Atendimento atualizado com sucesso!');
    }

    public function buscarPorId(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        $tipo = $this->repository->buscarPorId($id);
        if (!$tipo) {
            return Response::notFound('Tipo de Atendimento não encontrado.');
        }

        return Response::ok($tipo->toArray());
    }

    public function listarTodos(): array
    {
        return Response::ok($this->repository->listarTodos());
    }
}
