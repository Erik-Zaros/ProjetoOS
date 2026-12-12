<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\Peca;
use App\Repository\PecaRepository;
use App\Response\Response;
use App\Validator\PecaValidator;

class PecaService
{
    private PecaRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new PecaRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = PecaValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $peca      = new Peca($dados, $this->posto);
        $existente = $this->repository->buscarPorCodigoEDescricao($peca->getCodigo(), $peca->getDescricao());

        if ($existente) {
            return Response::error('Peça já cadastrada com esse código e descrição!', 422);
        }

        $novoId = $this->repository->inserir($peca);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar peça!', 500);
        }

        return Response::created(['peca' => $novoId], 'Peça cadastrada com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = PecaValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $peca      = new Peca($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $peca->getId());

        if (!$existente) {
            return Response::notFound('Peça não encontrada.');
        }

        $duplicado = $this->repository->buscarPorCodigoEDescricao(
            $peca->getCodigo(),
            $peca->getDescricao(),
            $peca->getId()
        );
        if ($duplicado) {
            return Response::error('Já existe uma peça com esse código e descrição.', 422);
        }

        $resultado = $this->repository->atualizar($peca);
        if (!$resultado) {
            return Response::error('Erro ao atualizar peça.', 500);
        }

        return Response::ok(['peca' => $peca->getId()], 'Peça atualizada com sucesso!');
    }

    public function excluir(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        if ($this->repository->pecaTemEstoque($id)) {
            return Response::error('Não é possível excluir. A peça ainda está vinculada ao estoque.', 422);
        }

        $resultado = $this->repository->excluir($id);
        return $resultado
            ? Response::ok(['peca' => $id], 'Peça excluída com sucesso.')
            : Response::error('Erro ao excluir peça.', 500);
    }

    public function buscarPorCodigo(string $codigo): array
    {
        if (trim($codigo) === '') {
            return Response::error('Código inválido.', 400);
        }

        $peca = $this->repository->buscarPorCodigo($codigo);
        if (!$peca) {
            return Response::notFound('Peça não encontrada.');
        }

        return Response::ok($peca->toArray());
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
