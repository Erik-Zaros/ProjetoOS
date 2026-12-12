<?php

declare(strict_types=1);

namespace App\Model;

class TabelaPrecoItem
{
    private ?int $id;
    private int $tabela_preco;
    private int $posto;
    private ?int $produto;
    private ?int $peca;
    private float $valor;

    public function __construct(array $dados = [], int $posto = 0)
    {
        $this->id           = isset($dados['tabela_preco_item']) && $dados['tabela_preco_item'] !== '' ? (int) $dados['tabela_preco_item'] : null;
        $this->tabela_preco = (int) ($dados['tabela_preco'] ?? 0);
        $this->posto        = $posto > 0 ? $posto : (int) ($dados['posto'] ?? 0);
        $this->produto      = isset($dados['produto']) && $dados['produto'] !== '' && (int) $dados['produto'] > 0 ? (int) $dados['produto'] : null;
        $this->peca         = isset($dados['peca']) && $dados['peca'] !== '' && (int) $dados['peca'] > 0 ? (int) $dados['peca'] : null;
        $this->valor        = (float) str_replace(',', '.', (string) ($dados['valor'] ?? 0));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTabelaPreco(): int
    {
        return $this->tabela_preco;
    }

    public function getPosto(): int
    {
        return $this->posto;
    }

    public function getProduto(): ?int
    {
        return $this->produto;
    }

    public function getPeca(): ?int
    {
        return $this->peca;
    }

    public function getValor(): float
    {
        return $this->valor;
    }

    public function toArray(): array
    {
        return [
            'tabela_preco_item' => $this->id,
            'tabela_preco'      => $this->tabela_preco,
            'posto'             => $this->posto,
            'produto'           => $this->produto,
            'peca'              => $this->peca,
            'valor'             => $this->valor,
        ];
    }
}
