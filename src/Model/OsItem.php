<?php

namespace App\Model;

class OsItem
{
    private ?int $id;
    private int  $os;
    private int  $peca;
    private int  $quantidade;
    private ?int $servicoRealizado;
    private int  $posto;

    public function __construct(array $dados, int $posto)
    {
        $this->id               = isset($dados['os_item']) ? (int) $dados['os_item'] : null;
        $this->os               = (int) ($dados['os']         ?? 0);
        $this->peca             = (int) ($dados['peca']       ?? 0);
        $this->quantidade       = (int) ($dados['quantidade'] ?? 1);
        $this->servicoRealizado = isset($dados['servico_realizado']) ? (int) $dados['servico_realizado'] : null;
        $this->posto            = $posto;
    }

    public function getId(): ?int               { return $this->id; }
    public function getOs(): int                { return $this->os; }
    public function getPeca(): int              { return $this->peca; }
    public function getQuantidade(): int        { return $this->quantidade; }
    public function getServicoRealizado(): ?int { return $this->servicoRealizado; }
    public function getPosto(): int             { return $this->posto; }

    public function toArray(): array
    {
        return [
            'os_item'           => $this->id,
            'os'                => $this->os,
            'peca'              => $this->peca,
            'quantidade'        => $this->quantidade,
            'servico_realizado' => $this->servicoRealizado,
            'posto'             => $this->posto,
        ];
    }
}
