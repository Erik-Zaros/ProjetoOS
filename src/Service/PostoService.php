<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\Posto;
use App\Repository\PostoRepository;
use App\Response\Response;

class PostoService
{
    private PostoRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new PostoRepository($this->posto, $this->usuario);
    }

    public function buscarAtual(): ?Posto
    {
        if ($this->posto <= 0) {
            return null;
        }

        return $this->repository->buscarPorId($this->posto);
    }

    public function buscarNome(): ?string
    {
        if ($this->posto <= 0) {
            return null;
        }

        return $this->repository->buscarNome($this->posto);
    }

    public function usaModulo(string $modulo): bool
    {
        if ($this->posto <= 0) {
            return false;
        }

        return $this->repository->usaModulo($this->posto, $modulo);
    }

    public function listarTodos(): array
    {
        return $this->repository->listarTodos();
    }

    public function buscarValorHora(): array
    {
        if ($this->posto <= 0) {
            return Response::error('Posto inválido.', 400);
        }

        $valorHora = $this->repository->buscarValorHora($this->posto);
        return Response::ok([
            'posto'      => $this->posto,
            'valor_hora' => $valorHora,
        ]);
    }

    public function atualizarValorHora(array $dados): array
    {
        $permissoes = Autenticador::getPermissoes();
        if (empty($permissoes['master']) && empty($permissoes['financeiro'])) {
            return Response::forbidden('Apenas perfis Master ou Financeiro podem alterar o valor hora.');
        }

        $valorStr = str_replace(',', '.', trim((string) ($dados['valor_hora'] ?? '')));
        if ($valorStr === '' || !is_numeric($valorStr) || (float) $valorStr < 0) {
            return Response::validationError(['valor_hora' => 'Informe um valor numérico válido maior ou igual a zero.']);
        }

        $valor = round((float) $valorStr, 2);
        $ok    = $this->repository->atualizarValorHora($this->posto, $valor);

        return $ok
            ? Response::ok(['posto' => $this->posto, 'valor_hora' => $valor], 'Valor da hora atualizado com sucesso!')
            : Response::error('Erro ao atualizar valor da hora.', 500);
    }
}
