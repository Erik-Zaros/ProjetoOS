<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DiagnosticoService;
use App\Sanitizer\Sanitizer;

class DiagnosticoController
{
    private DiagnosticoService $service;

    public function __construct()
    {
        $this->service = new DiagnosticoService();
    }

    public function listar(array $dados): array
    {
        return $this->service->listarPorOs(Sanitizer::int($dados['os'] ?? 0));
    }

    public function listarDefeitos(): array
    {
        return $this->service->listarDefeitosDisponiveis();
    }

    public function adicionar(array $dados): array
    {
        return $this->service->adicionar(
            Sanitizer::int($dados['os'] ?? 0),
            Sanitizer::int($dados['defeito_constatado'] ?? 0)
        );
    }

    public function remover(array $dados): array
    {
        return $this->service->remover(
            Sanitizer::int($dados['diagnostico'] ?? 0),
            Sanitizer::int($dados['os'] ?? 0)
        );
    }
}
