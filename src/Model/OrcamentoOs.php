<?php

declare(strict_types=1);

namespace App\Model;

use App\Sanitizer\Sanitizer;

class OrcamentoOs
{
    private ?int $orcamentoOs;
    private int $os;
    private int $posto;
    private ?string $obsInterno;
    private ?int $tabelaPreco;
    private array $pecas;
    private int $horas;
    private float $valorHora;
    private float $valor;
    private string $tipoDesconto;
    private float $desconto;
    private float $valorTotal;
    private ?string $nomeAprovador;
    private ?string $cpfAprovador;
    private ?string $obsAprovador;
    private ?int $usuario;

    public function __construct(array $dados, int $posto, ?int $usuario = null)
    {
        $this->orcamentoOs  = !empty($dados['orcamento_os']) ? (int) $dados['orcamento_os'] : null;
        $this->os           = (int) ($dados['os'] ?? 0);
        $this->posto        = $posto;
        $obsInt             = trim((string) ($dados['obs_interno'] ?? ''));
        $this->obsInterno   = $obsInt !== '' ? $obsInt : null;
        $this->tabelaPreco  = !empty($dados['tabela_preco']) ? (int) $dados['tabela_preco'] : null;
        $this->pecas        = $this->normalizarPecas($dados['pecas'] ?? []);
        $this->horas        = max(0, (int) ($dados['horas'] ?? 0));
        $this->valorHora    = max(0.0, (float) ($dados['valor_hora'] ?? 0));
        $this->valor        = max(0.0, (float) ($dados['valor'] ?? 0));
        $tipoDesc           = strtolower(trim((string) ($dados['tipo_desconto'] ?? 'valor')));
        $this->tipoDesconto = $tipoDesc === 'percentual' ? 'percentual' : 'valor';
        $this->desconto     = max(0.0, (float) str_replace(',', '.', (string) ($dados['desconto'] ?? 0)));
        $this->valorTotal   = max(0.0, (float) ($dados['valor_total'] ?? 0));
        $nomeAp             = trim((string) ($dados['nome_aprovador'] ?? ''));
        $this->nomeAprovador = $nomeAp !== '' ? $nomeAp : null;
        $cpfAp              = Sanitizer::onlyDigits($dados['cpf_aprovador'] ?? '');
        $this->cpfAprovador = $cpfAp !== '' ? $cpfAp : null;
        $obsAp              = trim((string) ($dados['obs_aprovador'] ?? ''));
        $this->obsAprovador = $obsAp !== '' ? $obsAp : null;
        $this->usuario      = $usuario ?? (!empty($dados['usuario']) ? (int) $dados['usuario'] : null);
    }

    public function getId(): ?int             { return $this->orcamentoOs; }
    public function getOs(): int              { return $this->os; }
    public function getPosto(): int           { return $this->posto; }
    public function getObsInterno(): ?string  { return $this->obsInterno; }
    public function getTabelaPreco(): ?int    { return $this->tabelaPreco; }
    public function getPecas(): array         { return $this->pecas; }
    public function getHoras(): int           { return $this->horas; }
    public function getValorHora(): float     { return $this->valorHora; }
    public function getValor(): float         { return $this->valor; }
    public function getTipoDesconto(): string { return $this->tipoDesconto; }
    public function getDesconto(): float      { return $this->desconto; }
    public function getValorTotal(): float    { return $this->valorTotal; }
    public function getNomeAprovador(): ?string { return $this->nomeAprovador; }
    public function getCpfAprovador(): ?string  { return $this->cpfAprovador; }
    public function getObsAprovador(): ?string  { return $this->obsAprovador; }
    public function getUsuario(): ?int        { return $this->usuario; }

    public function getPecasPgArray(): string
    {
        if (empty($this->pecas)) {
            return '{}';
        }
        return '{' . implode(',', $this->pecas) . '}';
    }

    private function normalizarPecas(mixed $pecas): array
    {
        if (is_string($pecas) && $pecas !== '') {
            $decoded = json_decode($pecas, true);
            $pecas   = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($pecas)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $pecas), fn($v) => $v > 0)));
    }
}
