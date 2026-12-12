<?php

declare(strict_types=1);

namespace App\Model;

final class TipoAnexo
{
    private ?int $tipoAnexo;
    private string $codigo;
    private string $descricao;
    private int $contextoAnexo;
    private bool $ativo;

    public function __construct(array $dados)
    {
        $this->tipoAnexo     = isset($dados['tipo_anexo']) && $dados['tipo_anexo'] !== '' ? (int) $dados['tipo_anexo'] : null;
        $this->codigo        = trim((string) ($dados['codigo'] ?? ''));
        $this->descricao     = trim((string) ($dados['descricao'] ?? ''));
        $this->contextoAnexo = isset($dados['contexto_anexo']) ? (int) $dados['contexto_anexo'] : 0;
        $this->ativo         = filter_var($dados['ativo'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    public function getTipoAnexo(): ?int
    {
        return $this->tipoAnexo;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function getContextoAnexo(): int
    {
        return $this->contextoAnexo;
    }

    public function isAtivo(): bool
    {
        return $this->ativo;
    }

    public function toArray(): array
    {
        return [
            'tipo_anexo'     => $this->tipoAnexo,
            'codigo'         => $this->codigo,
            'descricao'      => $this->descricao,
            'contexto_anexo' => $this->contextoAnexo,
            'ativo'          => $this->ativo,
        ];
    }
}
