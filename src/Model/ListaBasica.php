<?php

namespace App\Model;

class ListaBasica
{
    private ?int $id;
    private int  $produto;
    private int  $peca;
    private int  $posto;

    public function __construct(array $dados, int $posto)
    {
        $this->id      = isset($dados['lista_basica']) ? (int) $dados['lista_basica'] : null;
        $this->produto = (int) ($dados['produto'] ?? 0);
        $this->peca    = (int) ($dados['peca']    ?? 0);
        $this->posto   = $posto;
    }

    public function getId(): ?int     { return $this->id; }
    public function getProduto(): int { return $this->produto; }
    public function getPeca(): int    { return $this->peca; }
    public function getPosto(): int   { return $this->posto; }

    public function toArray(): array
    {
        return [
            'lista_basica' => $this->id,
            'produto'      => $this->produto,
            'peca'         => $this->peca,
            'posto'        => $this->posto,
        ];
    }
}
