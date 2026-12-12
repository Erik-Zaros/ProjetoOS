<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\Produto;
use App\Repository\ProdutoRepository;
use App\Response\Response;
use App\Validator\ProdutoValidator;

class ProdutoService
{
    private ProdutoRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new ProdutoRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = ProdutoValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $produto   = new Produto($dados, $this->posto);
        $existente = $this->repository->buscarPorCodigoEDescricao($produto->getCodigo(), $produto->getDescricao());

        if ($existente) {
            return Response::error('Produto já cadastrado com esse código e descrição!', 422);
        }

        $novoId = $this->repository->inserir($produto);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar produto!', 500);
        }

        return Response::created(['produto' => $novoId], 'Produto cadastrado com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = ProdutoValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $produto   = new Produto($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $produto->getId());

        if (!$existente) {
            return Response::notFound('Produto não encontrado.');
        }

        $duplicado = $this->repository->buscarPorCodigoEDescricao(
            $produto->getCodigo(),
            $produto->getDescricao(),
            $produto->getId()
        );
        if ($duplicado) {
            return Response::error('Já existe um produto com esse código e descrição.', 422);
        }

        $resultado = $this->repository->atualizar($produto);
        if (!$resultado) {
            return Response::error('Erro ao atualizar produto.', 500);
        }

        return Response::ok(['produto' => $produto->getId()], 'Produto atualizado com sucesso!');
    }

    public function excluir(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        if ($this->repository->produtoTemEstoque($id)) {
            return Response::error('Não é possível excluir. O produto ainda está vinculado ao estoque.', 422);
        }

        $resultado = $this->repository->excluir($id);
        return $resultado
            ? Response::ok(['produto' => $id], 'Produto excluído com sucesso.')
            : Response::error('Erro ao excluir produto.', 500);
    }

    public function buscarPorId(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        $produto = $this->repository->buscarPorId($id);
        if (!$produto) {
            return Response::notFound('Produto não encontrado.');
        }

        return Response::ok($produto->toArray());
    }

    public function listarTodos(): array
    {
        return Response::ok($this->repository->listarTodos());
    }

    public function autocomplete(string $termo): array
    {
        return Response::ok($this->repository->autocomplete($termo));
    }

    public function buscarLupa(string $tipo = 'descricao', string $termo = '', bool $somenteAtivos = false): array
    {
        $tipoValido = $tipo === 'codigo' ? 'codigo' : 'descricao';
        return Response::ok($this->repository->buscarLupa($tipoValido, $termo, $somenteAtivos));
    }
}
