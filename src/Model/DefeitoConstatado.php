<?php

namespace App\Model;

use App\Sanitizer\Sanitizer;

class DefeitoConstatado
{
    private ?int   $id;
    private string $codigo;
    private string $descricao;
    private bool   $ativo;
    private int    $posto;

    public function __construct(array $dados, int $posto)
    {
        $this->id        = !empty($dados['defeito_constatado']) ? (int) $dados['defeito_constatado'] : null;
        $this->codigo    = trim((string) ($dados['codigo'] ?? ''));
        $this->descricao = trim((string) ($dados['descricao'] ?? ''));
        $this->ativo     = Sanitizer::bool($dados['ativo'] ?? false);
        $this->posto     = $posto;
    }

    public function getId(): ?int          { return $this->id; }
    public function getCodigo(): string    { return $this->codigo; }
    public function getDescricao(): string { return $this->descricao; }
    public function isAtivo(): bool        { return $this->ativo; }
    public function getPosto(): int        { return $this->posto; }

    public function toArray(): array
    {
        return [
            'defeito_constatado' => $this->id,
            'codigo'             => $this->codigo,
            'descricao'          => $this->descricao,
            'ativo'              => $this->ativo,
            'posto'              => $this->posto,
        ];
    }
}
