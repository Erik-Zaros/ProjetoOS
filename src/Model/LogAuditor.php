<?php

declare(strict_types=1);

namespace App\Model;

use App\Repository\LogAuditorRepository;

final class LogAuditor
{
    private ?int $logAuditor;
    private string $tabela;
    private string $idRegistro;
    private string $acao;
    private ?array $antes;
    private ?array $depois;
    private ?int $usuario;
    private int $posto;
    private ?string $dataLog;
    private ?string $usuarioNome;

    public function __construct(array $dados, int $posto)
    {
        $this->logAuditor  = isset($dados['log_auditor']) && $dados['log_auditor'] !== '' ? (int) $dados['log_auditor'] : null;
        $this->tabela      = trim((string) ($dados['tabela'] ?? ''));
        $this->idRegistro  = trim((string) ($dados['id_registro'] ?? ''));
        $this->acao        = trim((string) ($dados['acao'] ?? ''));
        $this->antes       = isset($dados['antes']) && is_string($dados['antes'])
            ? json_decode($dados['antes'], true)
            : (is_array($dados['antes'] ?? null) ? $dados['antes'] : null);
        $this->depois      = isset($dados['depois']) && is_string($dados['depois'])
            ? json_decode($dados['depois'], true)
            : (is_array($dados['depois'] ?? null) ? $dados['depois'] : null);
        $this->usuario     = isset($dados['usuario']) && $dados['usuario'] !== '' ? (int) $dados['usuario'] : null;
        $this->posto       = $posto;
        $this->dataLog     = isset($dados['data_log']) ? (string) $dados['data_log'] : null;
        $this->usuarioNome = isset($dados['usuario_nome']) ? (string) $dados['usuario_nome'] : null;
    }

    public static function registrar(
        string $tabela,
        string $idRegistro,
        string $acao,
        ?array $antes = null,
        ?array $depois = null,
        ?int $usuarioId = null,
        int $postoId = 0
    ): void {
        $repo = new LogAuditorRepository($postoId, $usuarioId);
        $repo->registrar($tabela, $idRegistro, $acao, $antes, $depois);
    }

    public function getLogAuditor(): ?int
    {
        return $this->logAuditor;
    }

    public function getTabela(): string
    {
        return $this->tabela;
    }

    public function getIdRegistro(): string
    {
        return $this->idRegistro;
    }

    public function getAcao(): string
    {
        return $this->acao;
    }

    public function getAntes(): ?array
    {
        return $this->antes;
    }

    public function getDepois(): ?array
    {
        return $this->depois;
    }

    public function getUsuario(): ?int
    {
        return $this->usuario;
    }

    public function getPosto(): int
    {
        return $this->posto;
    }

    public function getDataLog(): ?string
    {
        return $this->dataLog;
    }

    public function getUsuarioNome(): ?string
    {
        return $this->usuarioNome;
    }

    public function toArray(): array
    {
        return [
            'log_auditor'  => $this->logAuditor,
            'tabela'       => $this->tabela,
            'id_registro'  => $this->idRegistro,
            'acao'         => $this->acao,
            'antes'        => $this->antes !== null ? json_encode($this->antes, JSON_UNESCAPED_UNICODE) : null,
            'depois'       => $this->depois !== null ? json_encode($this->depois, JSON_UNESCAPED_UNICODE) : null,
            'usuario'      => $this->usuario,
            'posto'        => $this->posto,
            'data_log'     => $this->dataLog,
            'usuario_nome' => $this->usuarioNome,
        ];
    }
}
