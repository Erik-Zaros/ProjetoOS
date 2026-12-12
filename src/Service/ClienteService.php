<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\Cliente;
use App\Repository\ClienteRepository;
use App\Response\Response;
use App\Validator\ClienteValidator;
use App\Validator\RelatorioClienteValidator;

class ClienteService
{
    private ClienteRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new ClienteRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $erros = ClienteValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $cliente   = new Cliente($dados, $this->posto);
        $existente = $this->repository->buscarPorCpf($cliente->getCpf());

        if ($existente) {
            $clienteAtualizar = new Cliente(array_merge($dados, ['cliente' => $existente->getId()]), $this->posto);
            $resultado        = $this->repository->atualizar($clienteAtualizar);

            if (!$resultado) {
                return Response::error('Erro ao atualizar cliente!', 500);
            }

            return Response::ok(['cliente' => $existente->getId()], 'Cliente atualizado com sucesso!');
        }

        $idNovo = $this->repository->inserir($cliente);

        if (!$idNovo) {
            return Response::error('Erro ao cadastrar cliente!', 500);
        }

        return Response::created(['cliente' => $idNovo], 'Cliente cadastrado com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $erros = ClienteValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $cliente   = new Cliente($dados, $this->posto);
        $existente = $this->repository->buscarPorId((int) $cliente->getId());

        if (!$existente) {
            return Response::notFound('Cliente não encontrado.');
        }

        $resultado = $this->repository->atualizar($cliente);

        if (!$resultado) {
            return Response::error('Erro ao atualizar cliente.', 500);
        }

        return Response::ok(['cliente' => $cliente->getId()], 'Cliente atualizado com sucesso!');
    }

    public function buscarPorCpf(string $cpf): array
    {
        $cliente = $this->repository->buscarPorCpf($cpf);
        if (!$cliente) {
            return Response::notFound('Cliente não encontrado.');
        }

        return Response::ok($cliente->toArray());
    }

    public function listarTodos(): array
    {
        return Response::ok($this->repository->listarTodos());
    }

    public function autocompleteClientes(string $termo): array
    {
        return Response::ok($this->repository->autocompleteClientes($termo));
    }

    public function relatorio(array $filtros, bool $csv = false): array
    {
        $erros = RelatorioClienteValidator::validar($filtros);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $dados = $this->repository->relatorio($filtros, !$csv);
        if (empty($dados)) {
            return Response::alert('Nenhum cliente encontrado para os filtros informados.', [], 200, []);
        }

        return Response::ok($dados);
    }
}
