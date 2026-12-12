<?php

namespace App\Model;

use App\Sanitizer\Sanitizer;

class Usuario
{
    private ?int    $id;
    private string  $login;
    private string  $nome;
    private ?string $senha;
    private bool    $ativo;
    private bool    $tecnico;
    private bool    $master;
    private bool    $financeiro;
    private bool    $gerente;
    private array   $modulos;
    private int     $posto;

    public function __construct(array $dados, int $posto)
    {
        $this->id    = !empty($dados['usuario']) ? (int) $dados['usuario'] : null;
        $this->login = trim((string) ($dados['login'] ?? ''));
        $this->nome  = trim((string) ($dados['nome'] ?? ''));
        $this->senha = !empty($dados['senha']) ? (string) $dados['senha'] : null;
        $this->ativo = Sanitizer::bool($dados['ativo'] ?? false);
        $this->posto = $posto;

        $perfil = trim((string) ($dados['perfil'] ?? ''));
        if (!in_array($perfil, ['master', 'gerente', 'financeiro', 'tecnico'], true)) {
            if (Sanitizer::bool($dados['master'] ?? false)) {
                $perfil = 'master';
            } elseif (Sanitizer::bool($dados['gerente'] ?? false)) {
                $perfil = 'gerente';
            } elseif (Sanitizer::bool($dados['financeiro'] ?? false)) {
                $perfil = 'financeiro';
            } elseif (Sanitizer::bool($dados['tecnico'] ?? false)) {
                $perfil = 'tecnico';
            }
        }

        $this->master     = $perfil === 'master';
        $this->gerente    = $perfil === 'gerente';
        $this->financeiro = $perfil === 'financeiro';
        $this->tecnico    = $perfil === 'tecnico';
        $this->modulos    = $this->normalizarModulos($dados['modulos'] ?? []);
    }

    public function getId(): ?int        { return $this->id; }
    public function getLogin(): string   { return $this->login; }
    public function getNome(): string    { return $this->nome; }
    public function getSenha(): ?string  { return $this->senha; }
    public function isAtivo(): bool      { return $this->ativo; }
    public function isTecnico(): bool    { return $this->tecnico; }
    public function isMaster(): bool     { return $this->master; }
    public function isFinanceiro(): bool { return $this->financeiro; }
    public function isGerente(): bool    { return $this->gerente; }
    public function getModulos(): array  { return $this->modulos; }
    public function getPosto(): int      { return $this->posto; }

    public function getPerfil(): string
    {
        if ($this->master) {
            return 'master';
        }
        if ($this->gerente) {
            return 'gerente';
        }
        if ($this->financeiro) {
            return 'financeiro';
        }
        if ($this->tecnico) {
            return 'tecnico';
        }

        return '';
    }

    public function getPermissoesArray(): array
    {
        return [
            'master'     => $this->master,
            'gerente'    => $this->gerente,
            'financeiro' => $this->financeiro,
            'tecnico'    => $this->tecnico,
        ];
    }

    public function toArray(): array
    {
        return [
            'usuario'    => $this->id,
            'login'      => $this->login,
            'nome'       => $this->nome,
            'ativo'      => $this->ativo,
            'tecnico'    => $this->tecnico,
            'master'     => $this->master,
            'financeiro' => $this->financeiro,
            'gerente'    => $this->gerente,
            'perfil'     => $this->getPerfil(),
            'modulos'    => $this->modulos,
            'posto'      => $this->posto,
        ];
    }

    private function normalizarModulos(mixed $modulos): array
    {
        if (is_string($modulos) && $modulos !== '') {
            $decoded = json_decode($modulos, true);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($modulos) ? $modulos : [];
    }
}
