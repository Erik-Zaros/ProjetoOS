<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\DefeitoConstatado;
use App\Repository\DefeitoConstatadoRepository;
use App\Response\Response;
use App\Validator\DefeitoConstatadoValidator;

class DefeitoConstatadoService
{
    private DefeitoConstatadoRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new DefeitoConstatadoRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = DefeitoConstatadoValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $defeito   = new DefeitoConstatado($dados, $this->posto);
        $existente = $this->repository->buscarPorCodigo($defeito->getCodigo());

        if ($existente) {
            return Response::error('Defeito constatado já cadastrado com esse código!', 422, ['codigo' => 'Código já cadastrado.']);
        }

        $novoId = $this->repository->inserir($defeito);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar defeito constatado!', 500);
        }

        return Response::created(['defeito_constatado' => $novoId], 'Defeito constatado cadastrado com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = DefeitoConstatadoValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $defeito   = new DefeitoConstatado($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $defeito->getId());

        if (!$existente) {
            return Response::notFound('Defeito constatado não encontrado.');
        }

        $duplicado = $this->repository->buscarPorCodigo($defeito->getCodigo(), $defeito->getId());
        if ($duplicado) {
            return Response::error('Já existe um defeito constatado com esse código.', 422, ['codigo' => 'Código duplicado.']);
        }

        $resultado = $this->repository->atualizar($defeito);
        if (!$resultado) {
            return Response::error('Erro ao atualizar defeito constatado.', 500);
        }

        return Response::ok(['defeito_constatado' => $defeito->getId()], 'Defeito constatado atualizado com sucesso!');
    }

    public function buscarPorId(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        $defeito = $this->repository->buscarPorId($id);
        if (!$defeito) {
            return Response::notFound('Defeito constatado não encontrado.');
        }

        return Response::ok($defeito->toArray());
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
