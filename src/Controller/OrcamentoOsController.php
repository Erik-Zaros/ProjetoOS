<?php

declare(strict_types=1);

namespace App\Controller;

use App\Sanitizer\Sanitizer;
use App\Service\OrcamentoOsService;

class OrcamentoOsController
{
    private OrcamentoOsService $service;

    public function __construct()
    {
        $this->service = new OrcamentoOsService();
    }

    public function painel(array $dados): array
    {
        return $this->service->painel($dados);
    }

    public function listarPorOs(array $dados): array
    {
        return $this->service->listarPorOs(Sanitizer::int($dados['os'] ?? 0));
    }

    public function prepararCalculo(array $dados): array
    {
        return $this->service->prepararCalculo(
            Sanitizer::int($dados['os'] ?? 0),
            Sanitizer::nullableInt($dados['tabela_preco'] ?? null),
            Sanitizer::nullableInt($dados['orcamento_os'] ?? null)
        );
    }

    public function salvar(array $dados): array
    {
        return $this->service->salvar($dados);
    }

    public function decidir(array $dados): array
    {
        return $this->service->decidir($dados);
    }
}
