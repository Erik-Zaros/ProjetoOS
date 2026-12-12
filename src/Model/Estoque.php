<?php

namespace App\Model;

class Estoque
{
    private ?int    $id;
    private int     $posto;
    private ?int    $produto;
    private ?int    $peca;
    private string  $tipo;
    private int     $qtde;
    private ?int    $os;
    private ?string $motivo;

    public function __construct(array $dados, int $posto)
    {
        $this->id      = isset($dados['estoque']) ? (int) $dados['estoque'] : null;
        $this->posto   = $posto;
        $this->produto = (isset($dados['produto']) && $dados['produto'] !== '') ? (int) $dados['produto'] : null;
        $this->peca    = (isset($dados['peca'])    && $dados['peca']    !== '') ? (int) $dados['peca']    : null;
        $this->tipo    = isset($dados['tipo']) ? substr(trim($dados['tipo']), 0, 1) : '';
        $this->qtde    = isset($dados['qtde']) ? (int) $dados['qtde'] : 0;
        $this->os      = (isset($dados['os']) && $dados['os'] !== '') ? (int) $dados['os'] : null;
        $this->motivo  = (isset($dados['motivo']) && trim($dados['motivo']) !== '') ? trim($dados['motivo']) : null;
    }

    public function getId(): ?int       { return $this->id; }
    public function getPosto(): int     { return $this->posto; }
    public function getProduto(): ?int  { return $this->produto; }
    public function getPeca(): ?int     { return $this->peca; }
    public function getTipo(): string   { return $this->tipo; }
    public function getQtde(): int      { return $this->qtde; }
    public function getOs(): ?int       { return $this->os; }
    public function getMotivo(): ?string { return $this->motivo; }

    public function toArray(): array
    {
        return [
            'estoque' => $this->id,
            'posto'   => $this->posto,
            'produto' => $this->produto,
            'peca'    => $this->peca,
            'tipo'    => $this->tipo,
            'qtde'    => $this->qtde,
            'os'      => $this->os,
            'motivo'  => $this->motivo,
        ];
    }
}
