<?php

namespace App\Model;

class Peca
{
    private ?int   $id;
    private string $codigo;
    private string $descricao;
    private bool   $ativo;
    private int    $posto;

    public function __construct(array $dados, int $posto)
    {
        $this->id        = isset($dados['peca']) ? (int) $dados['peca'] : null;
        $this->codigo    = trim($dados['codigo']    ?? '');
        $this->descricao = trim($dados['descricao'] ?? '');
        $this->ativo     = in_array($dados['ativo'] ?? null, ['t', 'on', true, 'true', 1, '1'], true);
        $this->posto     = $posto;
    }

    public function getId(): ?int           { return $this->id; }
    public function getCodigo(): string     { return $this->codigo; }
    public function getDescricao(): string  { return $this->descricao; }
    public function isAtivo(): bool         { return $this->ativo; }
    public function getPosto(): int         { return $this->posto; }

    public function toArray(): array
    {
        return [
            'peca'      => $this->id,
            'codigo'    => $this->codigo,
            'descricao' => $this->descricao,
            'ativo'     => $this->ativo,
            'posto'     => $this->posto,
        ];
    }
}
