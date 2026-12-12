<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\TabelaPreco;
use App\Repository\TabelaPrecoRepository;
use App\Response\Response;
use App\Validator\TabelaPrecoValidator;

class TabelaPrecoService
{
    private TabelaPrecoRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new TabelaPrecoRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = TabelaPrecoValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $tabela    = new TabelaPreco($dados, $this->posto);
        $existente = $this->repository->buscarPorCodigo($tabela->getCodigo());

        if ($existente) {
            return Response::error('Tabela de preço já cadastrada com esse código!', 422, ['codigo' => 'Código já cadastrado.']);
        }

        $novoId = $this->repository->inserir($tabela);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar tabela de preço!', 500);
        }

        return Response::created(['tabela_preco' => $novoId], 'Tabela de preço cadastrada com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = TabelaPrecoValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $tabela    = new TabelaPreco($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $tabela->getId());

        if (!$existente) {
            return Response::notFound('Tabela de preço não encontrada.');
        }

        $duplicado = $this->repository->buscarPorCodigo($tabela->getCodigo(), $tabela->getId());
        if ($duplicado) {
            return Response::error('Já existe uma tabela de preço com esse código.', 422, ['codigo' => 'Código duplicado.']);
        }

        $resultado = $this->repository->atualizar($tabela);
        if (!$resultado) {
            return Response::error('Erro ao atualizar tabela de preço.', 500);
        }

        return Response::ok(['tabela_preco' => $tabela->getId()], 'Tabela de preço atualizada com sucesso!');
    }

    public function buscarPorId(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        $tabela = $this->repository->buscarPorId($id);
        if (!$tabela) {
            return Response::notFound('Tabela de preço não encontrada.');
        }

        return Response::ok($tabela->toArray());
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
