<?php

namespace App\Model;

class ServicoRealizado
{
    private ?int   $id;
    private string $descricao;
    private bool   $ativo;
    private bool   $usaEstoque;
    private int    $posto;

    public function __construct(array $dados, int $posto)
    {
        $this->id         = isset($dados['servico_realizado']) ? (int) $dados['servico_realizado'] : null;
        $this->descricao  = trim($dados['descricao'] ?? '');
        $this->ativo      = in_array($dados['ativo'] ?? null, ['t', 'on', true, 'true', 1, '1'], true);
        $this->usaEstoque = in_array($dados['usa_estoque'] ?? null, ['t', 'on', true, 'true', 1, '1'], true);
        $this->posto      = $posto;
    }

    public function getId(): ?int           { return $this->id; }
    public function getDescricao(): string  { return $this->descricao; }
    public function isAtivo(): bool         { return $this->ativo; }
    public function usaEstoque(): bool      { return $this->usaEstoque; }
    public function getPosto(): int         { return $this->posto; }

    public function toArray(): array
    {
        return [
            'servico_realizado' => $this->id,
            'descricao'         => $this->descricao,
            'ativo'             => $this->ativo,
            'usa_estoque'       => $this->usaEstoque,
            'posto'             => $this->posto,
        ];
    }
}
