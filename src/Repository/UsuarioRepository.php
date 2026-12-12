<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Usuario;
use App\Model\LogAuditor;

class UsuarioRepository extends BaseRepository
{
    public function inserir(Usuario $usuario): ?int
    {
        $senhaHash  = password_hash((string) $usuario->getSenha(), PASSWORD_DEFAULT);
        $ativo      = $usuario->isAtivo() ? 't' : 'f';
        $tecnico    = $usuario->isTecnico() ? 't' : 'f';
        $master     = $usuario->isMaster() ? 't' : 'f';
        $financeiro = $usuario->isFinanceiro() ? 't' : 'f';
        $gerente    = $usuario->isGerente() ? 't' : 'f';
        $modulos    = json_encode($usuario->getModulos(), JSON_UNESCAPED_UNICODE);

        $sql = "
            INSERT INTO tbl_usuario (login, nome, senha, ativo, tecnico, master, financeiro, gerente, modulos, posto)
            VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9::jsonb, $10)
            RETURNING usuario
        ";

        $novoId = $this->fetchValue($sql, [
            $usuario->getLogin(),
            $usuario->getNome(),
            $senhaHash,
            $ativo,
            $tecnico,
            $master,
            $financeiro,
            $gerente,
            $modulos,
            $this->posto,
        ], 'usuario');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_usuario',
            (string) $novoId,
            'insert',
            null,
            [
                'login'      => $usuario->getLogin(),
                'nome'       => $usuario->getNome(),
                'ativo'      => $ativo,
                'tecnico'    => $tecnico,
                'master'     => $master,
                'financeiro' => $financeiro,
                'gerente'    => $gerente,
                'modulos'    => $usuario->getModulos(),
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(Usuario $usuario): bool
    {
        $usuarioId  = $usuario->getId();
        $ativo      = $usuario->isAtivo() ? 't' : 'f';
        $tecnico    = $usuario->isTecnico() ? 't' : 'f';
        $master     = $usuario->isMaster() ? 't' : 'f';
        $financeiro = $usuario->isFinanceiro() ? 't' : 'f';
        $gerente    = $usuario->isGerente() ? 't' : 'f';
        $modulos    = json_encode($usuario->getModulos(), JSON_UNESCAPED_UNICODE);

        $antes = $this->fetchOne(
            "SELECT login, nome, ativo, tecnico, master, financeiro, gerente, modulos FROM tbl_usuario WHERE usuario = $1 AND posto = $2",
            [$usuarioId, $this->posto]
        );

        if ($usuario->getSenha() !== null) {
            $senhaHash = password_hash($usuario->getSenha(), PASSWORD_DEFAULT);
            $sql       = "
                UPDATE tbl_usuario
                   SET login = $1, nome = $2, ativo = $3, tecnico = $4, master = $5,
                       financeiro = $6, gerente = $7, modulos = $8::jsonb, senha = $9
                 WHERE usuario = $10 AND posto = $11
            ";
            $params = [
                $usuario->getLogin(),
                $usuario->getNome(),
                $ativo,
                $tecnico,
                $master,
                $financeiro,
                $gerente,
                $modulos,
                $senhaHash,
                $usuarioId,
                $this->posto,
            ];
        } else {
            $sql = "
                UPDATE tbl_usuario
                   SET login = $1, nome = $2, ativo = $3, tecnico = $4, master = $5,
                       financeiro = $6, gerente = $7, modulos = $8::jsonb
                 WHERE usuario = $9 AND posto = $10
            ";
            $params = [
                $usuario->getLogin(),
                $usuario->getNome(),
                $ativo,
                $tecnico,
                $master,
                $financeiro,
                $gerente,
                $modulos,
                $usuarioId,
                $this->posto,
            ];
        }

        $res = $this->execute($sql, $params);

        if ($res) {
            LogAuditor::registrar(
                'tbl_usuario',
                (string) $usuarioId,
                'update',
                $antes,
                [
                    'login'      => $usuario->getLogin(),
                    'nome'       => $usuario->getNome(),
                    'ativo'      => $ativo,
                    'tecnico'    => $tecnico,
                    'master'     => $master,
                    'financeiro' => $financeiro,
                    'gerente'    => $gerente,
                    'modulos'    => $usuario->getModulos(),
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function excluir(int $id): bool
    {
        $antes = $this->fetchOne(
            "SELECT login, nome, ativo, tecnico, master, financeiro, gerente FROM tbl_usuario WHERE usuario = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "DELETE FROM tbl_usuario WHERE usuario = $1 AND posto = $2";
        $res = $this->execute($sql, [$id, $this->posto]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_usuario',
                (string) $id,
                'delete',
                $antes,
                null,
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function contarMastersAtivos(?int $excetoId = null): int
    {
        $params = [$this->posto];
        $sql    = "SELECT COUNT(*) FROM tbl_usuario WHERE posto = $1 AND master IS TRUE AND ativo IS TRUE";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND usuario <> $2';
        }

        $val = $this->fetchValue($sql, $params, 0);
        return $val !== null ? (int) $val : 0;
    }

    public function buscarPorId(int $id): ?Usuario
    {
        $sql = "
            SELECT usuario, login, nome, ativo, tecnico, master, financeiro, gerente, modulos
            FROM tbl_usuario
            WHERE usuario = $1 AND posto = $2
        ";

        $row = $this->fetchOne($sql, [$id, $this->posto]);
        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorLogin(string $login, ?int $excetoId = null): ?Usuario
    {
        $params = [$login, $this->posto];
        $sql    = "
            SELECT usuario, login, nome, ativo, tecnico, master, financeiro, gerente, modulos
            FROM tbl_usuario
            WHERE login = $1 AND posto = $2
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND usuario <> $3';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT usuario, login, nome, ativo, tecnico, master, financeiro, gerente, modulos
            FROM tbl_usuario
            WHERE posto = $1
            ORDER BY usuario ASC
        ";

        $rows     = $this->fetchAll($sql, [$this->posto]);
        $usuarios = [];

        foreach ($rows as $row) {
            $usuarios[] = $this->tratar($row)->toArray();
        }

        return $usuarios;
    }

    private function tratar(array $row): Usuario
    {
        return new Usuario([
            'usuario'    => $row['usuario']    ?? null,
            'login'      => $row['login']      ?? '',
            'nome'       => $row['nome']       ?? '',
            'ativo'      => ($row['ativo']      === 't') ? 'on' : null,
            'tecnico'    => ($row['tecnico']    === 't') ? 'on' : null,
            'master'     => ($row['master']     === 't') ? 'on' : null,
            'financeiro' => ($row['financeiro'] === 't') ? 'on' : null,
            'gerente'    => ($row['gerente']    === 't') ? 'on' : null,
            'modulos'    => $row['modulos']    ?? [],
        ], $this->posto);
    }
}
